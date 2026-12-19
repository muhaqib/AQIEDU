<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Services\AttemptService;
use App\Services\LearningFeedback;
use ArPHP\I18N\Arabic;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StudentController extends Controller
{
    public function __construct(private AttemptService $service, private LearningFeedback $learning) {}

    public function entry(Request $request, Exam $exam)
    {
        if ($request->session()->has('exam.'.$exam->id)) {
            return redirect()->route('student.work', $exam->token);
        }

        return response()->view('student-entry', ['exam' => $exam->load('classes', 'teacher')])->header('Cache-Control', 'no-store');
    }

    public function prepare(Request $request, Exam $exam)
    {
        $key = 'exam.'.$exam->id;
        if ($request->session()->has($key)) {
            return redirect()->route('student.work', $exam->token);
        }
        if ($exam->isGame()) {
            $data = $request->validate([
                'name' => 'required|string|max:120',
                'class_name' => 'required|string|max:80',
                'origin' => 'required|string|max:160',
            ]);
            $attempt = $this->service->start($exam, $data, null);
            $request->session()->put($key, $attempt->id);

            return redirect()->route('student.work', $exam->token);
        }

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'class_id' => ['required', 'integer', Rule::exists('exam_classes', 'id')->where('exam_id', $exam->id)],
            'number' => ($exam->require_number ? 'required' : 'nullable').'|integer|min:1|max:999',
            'exam_password' => 'required|string|max:72',
        ]);
        $rateKey = 'exam-password:'.$exam->id.':'.$request->ip();
        abort_if(RateLimiter::tooManyAttempts($rateKey, 10), 429, 'Terlalu banyak percobaan password. Coba kembali dalam satu menit.');
        $data['password'] = $data['exam_password'];
        try {
            $this->service->prepare($exam, $data);
        } catch (ValidationException $exception) {
            if (($exception->errors()['exam_password'][0] ?? null) === 'Password ujian salah.') {
                RateLimiter::hit($rateKey, 60);
            }
            throw $exception;
        }
        unset($data['exam_password']);
        $request->session()->put('exam_preparation.'.$exam->id, Crypt::encrypt($data));

        return redirect()->route('student.instructions', $exam->token);
    }

    public function instructions(Request $request, Exam $exam)
    {
        if ($request->session()->has('exam.'.$exam->id)) {
            return redirect()->route('student.work', $exam->token);
        }
        if (! $request->session()->has('exam_preparation.'.$exam->id)) {
            return redirect()->route('student.entry', $exam->token);
        }

        return response()->view('student-instructions', compact('exam'))->header('Cache-Control', 'no-store');
    }

    public function begin(Request $request, Exam $exam)
    {
        $key = 'exam.'.$exam->id;
        if ($request->session()->has($key)) {
            return redirect()->route('student.work', $exam->token);
        }

        $pending = $request->session()->pull('exam_preparation.'.$exam->id);
        if (! $pending) {
            return redirect()->route('student.entry', $exam->token);
        }

        try {
            $attempt = $this->service->start($exam, Crypt::decrypt($pending), null);
        } catch (ValidationException $exception) {
            return redirect()->route('student.entry', $exam->token)->withErrors($exception->errors());
        }

        $request->session()->put($key, $attempt->id);

        return redirect()->route('student.work', $exam->token);
    }

    private function attempt(Request $request, Exam $exam): ExamAttempt
    {
        $attempt = $exam->attempts()->findOrFail($request->session()->get('exam.'.$exam->id));
        if ($exam->isGame() && $request->isMethod('post')) {
            abort_unless((string) $request->input('attempt') === (string) $attempt->id, 409, 'Sesi peserta sudah berganti.');
        }

        return $attempt;
    }

    public function work(Request $request, Exam $exam)
    {
        if (! $request->session()->has('exam.'.$exam->id)) {
            return redirect()->route('student.entry', $exam->token);
        }
        $attempt = $this->service->close($this->attempt($request, $exam));
        $feedback = $this->learning->forAttempt($exam, $attempt);
        if ($attempt->status !== 'working') {
            if ($exam->isGame()) {
                return response()->view('game-result', compact('attempt', 'exam'))->header('Cache-Control', 'no-store');
            }

            $pendingReview = $exam->isLearning() && ! $this->learning->explanationsVisible($exam);

            return response()->view('student-result', compact('attempt', 'exam', 'feedback', 'pendingReview'))->header('Cache-Control', 'no-store');
        }

        $questions = array_map(fn ($question) => array_diff_key($question, array_flip(['key', 'explanation', 'reference_material'])), $attempt->snapshot);
        $answers = $attempt->answers->pluck('value', 'question_id')->all();

        return response()->view('student-work', compact('exam', 'attempt', 'questions', 'answers', 'feedback'))->header('Cache-Control', 'no-store');
    }

    public function save(Request $request, Exam $exam)
    {
        $data = $request->validate(['question' => 'required|integer|min:1', 'value' => 'present']);
        $attempt = $this->service->save($this->attempt($request, $exam), (int) $data['question'], $data['value'], $exam->isLearning());

        $result = ['answered' => (int) $attempt->answered, 'closed' => $attempt->status !== 'working'];
        if ($exam->isLearning() && ! $result['closed']) {
            $attempt->load('answers');
            $result += [
                'points' => (int) $attempt->points,
                'correct' => $attempt->answers->whereStrict('correct', true)->count(),
                'feedback' => $this->learning->forAttempt($exam, $attempt, (int) $data['question'])[(int) $data['question']] ?? null,
            ];
        }

        return response()->json($result)->header('Cache-Control', 'no-store');
    }

    public function review(Request $request, Exam $exam)
    {
        $attempt = $this->attempt($request, $exam);
        abort_unless($exam->isLearning() && $attempt->status !== 'working', 404);

        return response()->json(['released' => $this->learning->explanationsVisible($exam)])
            ->header('Cache-Control', 'no-store');
    }

    public function resultPdf(Request $request, Exam $exam, int $attemptId)
    {
        abort_unless($exam->isGame(), 404);
        $attempt = $this->attempt($request, $exam);
        abort_unless($attempt->id === $attemptId && $attempt->status !== 'working', 404);

        $logo = 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('images/game-print-logos.png')));
        $reference = 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('images/game-print-wreath.png')));
        $shaper = new Arabic;
        $arabicText = fn (string $text): string => preg_match('/\p{Arabic}/u', $text)
            ? $shaper->utf8Glyphs($text, 200, false)
            : $text;
        $options = new Options;
        $options->setTempDir(storage_path('framework/cache'));
        $options->setFontCache(storage_path('framework/cache'));
        $options->setFontDir(storage_path('framework/cache'));
        $options->setChroot(resource_path('fonts'));
        $pdf = new Dompdf($options);
        $pdf->setPaper('A4', 'portrait');
        $pdf->loadHtml(view('game-result-pdf', compact('exam', 'attempt', 'logo', 'reference', 'arabicText'))->render(), 'UTF-8');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="hasil-kuis-'.$attempt->id.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function nextPlayer(Request $request, Exam $exam)
    {
        abort_unless($exam->isGame(), 404);
        $attempt = $this->service->close($this->attempt($request, $exam));
        abort_if($attempt->status === 'working', 409);
        $request->session()->forget(['exam.'.$exam->id, 'exam_preparation.'.$exam->id]);

        return redirect()->route('student.entry', $exam->token);
    }

    public function submit(Request $request, Exam $exam)
    {
        $this->service->close($this->attempt($request, $exam), true);

        return response()->json(['url' => route('student.work', $exam->token)]);
    }
}
