<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Services\AttemptService;
use App\Services\QuestionSpreadsheet;
use App\Services\QuestionWriter;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TeacherController extends Controller
{
    public function __construct(private AttemptService $service, private QuestionWriter $questions) {}

    private function authorizeExam(Exam $exam): void
    {
        abort_unless((int) $exam->user_id === auth()->id(), 404);
    }

    public function dashboard(Request $request)
    {
        $owned = Exam::where('user_id', $request->user()->id);
        $exams = (clone $owned)->latest()->withCount(['questions', 'attempts', 'questions as game_questions_count' => fn ($query) => $query->where('active', true)->where('type', '!=', 'essay')])->paginate(12);
        $total = (clone $owned)->count();
        $active = (clone $owned)->where('active', true)->where('starts_at', '<=', now())->where('ends_at', '>', now())->count();
        $participants = ExamAttempt::whereIn('exam_id', $owned->select('id'))->count();

        return view('dashboard', compact('exams', 'total', 'active', 'participants'));
    }

    public function editProfile(Request $request)
    {
        return view('teacher-profile', ['teacher' => $request->user()]);
    }

    public function updateProfile(Request $request)
    {
        $teacher = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:254', Rule::unique('users')->ignore($teacher)],
        ]);

        $teacher->fill($data);
        if ($teacher->isDirty('email')) {
            $teacher->email_verified_at = null;
        }
        $teacher->save();

        return redirect()->route('profile.edit')->with('notice', 'Profil berhasil diperbarui.');
    }

    public function create()
    {
        return view('exam-edit', ['exam' => new Exam]);
    }

    public function store(Request $request)
    {
        $exam = new Exam(['user_id' => $request->user()->id, 'token' => Str::random(48)]);

        return $this->persistExam($request, $exam);
    }

    public function show(Request $request, Exam $exam)
    {
        $this->authorizeExam($exam);
        $exam->load('classes', 'questions.options');
        $editing = $exam->questions->firstWhere('id', (int) $request->query('soal'));

        return view('exam-edit', compact('exam', 'editing'));
    }

    public function update(Request $request, Exam $exam)
    {
        $this->authorizeExam($exam);

        return $this->persistExam($request, $exam);
    }

    private function persistExam(Request $request, Exam $exam)
    {
        $game = ($request->input('mode') ?? $exam->mode) === 'game';
        $data = $request->validate([
            'title' => 'required|string|max:160', 'subject' => 'required|string|max:120',
            'classes' => ($game ? 'nullable' : 'required').'|string|max:1500', 'duration' => 'required|integer|min:1|max:600',
            'question_limit' => 'nullable|integer|min:1|max:500',
            'mode' => 'nullable|in:exam,learning,game', 'explanation_release' => 'nullable|in:immediate,all_finished,closed',
            'expected_participants' => 'nullable|integer|min:1|max:100000',
            'starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at',
            'exam_password' => ($exam->exists || $game ? 'nullable' : 'required').'|string|min:4|max:72',
        ]);
        $classes = collect(explode(',', $data['classes'] ?? ''))->map(fn ($class) => trim($class))->filter(fn ($class) => $class !== '')->unique(fn ($class) => mb_strtolower($class))->values();
        if ((! $game && $classes->isEmpty()) || $classes->contains(fn ($class) => mb_strlen($class) > 80)) {
            throw ValidationException::withMessages(['classes' => 'Masukkan kelas yang valid. Panjang maksimum kelas adalah 80 karakter.']);
        }

        DB::transaction(function () use ($exam, $request, $data, $classes) {
            if ($exam->exists) {
                $exam = Exam::lockForUpdate()->findOrFail($exam->id);
                if (! empty($data['exam_password']) && now()->gte($exam->starts_at)) {
                    throw ValidationException::withMessages(['exam_password' => 'Kata sandi hanya dapat diubah sebelum jadwal mulai.']);
                }
                if ($exam->attempts()->exists() && $exam->require_number !== $request->boolean('require_number')) {
                    throw ValidationException::withMessages(['require_number' => 'Aturan nomor absen tetap berlaku setelah peserta mulai ujian.']);
                }
            }
            $mode = $data['mode'] ?? $exam->mode ?? 'exam';
            if ($exam->exists && $mode !== $exam->mode && $exam->attempts()->exists()) {
                throw ValidationException::withMessages(['mode' => 'Mode tetap berlaku setelah peserta mulai.']);
            }
            $data['mode'] = $mode;
            $data['explanation_release'] ??= $exam->explanation_release ?? 'immediate';
            $exam->fill(collect($data)->except(['classes', 'exam_password'])->all());
            if (! empty($data['exam_password'])) {
                $exam->password_hash = Hash::make($data['exam_password']);
            }
            if (! $exam->password_hash) {
                $exam->password_hash = Hash::make(Str::random(48));
            }
            foreach (['active', 'show_score', 'require_number', 'shuffle_questions'] as $field) {
                $exam->$field = $request->boolean($field);
            }
            if ($exam->isGame()) {
                $exam->show_score = true;
                $exam->require_number = false;
                $exam->question_limit ??= 20;
                $exam->shuffle_questions = true;
            }
            $exam->save();
            $exam->classes()->whereNotIn('name', $classes)->delete();
            foreach ($classes as $class) {
                $exam->classes()->firstOrCreate(['name' => $class]);
            }
        }, 3);

        return redirect()->route('exams.show', $exam)->with('notice', 'Pengaturan ujian tersimpan.');
    }

    public function destroy(Exam $exam)
    {
        $this->authorizeExam($exam);
        $exam->delete();

        return redirect()->route('dashboard')->with('notice', 'Ujian dihapus.');
    }

    public function question(Request $request, Exam $exam, ?Question $question = null)
    {
        $this->authorizeExam($exam);
        abort_if($question && (int) $question->exam_id !== $exam->id, 404);
        $data = $this->questions->validate($request->except('active') + ['active' => $request->boolean('active')]);
        DB::transaction(function () use ($exam, $question, $data) {
            $locked = Exam::lockForUpdate()->findOrFail($exam->id);
            if ($question) {
                $question = $locked->questions()->findOrFail($question->id);
            }
            $this->questions->write($locked, $data, $question);
        }, 3);

        return redirect()->route('exams.show', $exam)->with('notice', 'Soal tersimpan.');
    }

    public function template()
    {
        return response()->download(resource_path('templates/template-soal.xlsx'));
    }

    public function importQuestions(Request $request, Exam $exam, QuestionSpreadsheet $spreadsheet)
    {
        $this->authorizeExam($exam);
        $request->validate(['spreadsheet' => 'required|file|extensions:xlsx|max:2048']);
        $count = $spreadsheet->import($exam, $request->file('spreadsheet')->getPathname());

        return redirect()->route('exams.show', $exam)->with('notice', $count.' soal ditambahkan dari Excel.');
    }

    public function share(Request $request, Exam $exam)
    {
        $this->authorizeExam($exam);
        $password = null;
        if ($request->isMethod('post')) {
            $data = $request->validate(['exam_password' => 'required|string|max:72']);
            if (! Hash::check($data['exam_password'], $exam->password_hash)) {
                throw ValidationException::withMessages(['exam_password' => 'Kata sandi ujian tidak cocok.']);
            }
            $password = $data['exam_password'];
        }

        $url = route('student.entry', $exam->token);
        $writer = new Writer(new ImageRenderer(new RendererStyle(400, 4), new SvgImageBackEnd));
        $qr = base64_encode($writer->writeString($url));

        return response()->view('exam-share', compact('exam', 'url', 'qr', 'password'))->header('Cache-Control', 'private, no-store');
    }

    public function deleteQuestion(Exam $exam, Question $question)
    {
        $this->authorizeExam($exam);
        abort_unless((int) $question->exam_id === $exam->id, 404);
        DB::transaction(function () use ($exam, $question) {
            Exam::lockForUpdate()->findOrFail($exam->id);
            $question->delete();
        }, 3);

        return redirect()->route('exams.show', $exam)->with('notice', 'Soal dihapus.');
    }

    public function monitor(Request $request, Exam $exam)
    {
        $this->authorizeExam($exam);
        $this->service->expire($exam->id);
        $summary = $exam->attempts()->selectRaw("count(*) as total, sum(case when status = 'working' then 1 else 0 end) as working, sum(case when status != 'working' then 1 else 0 end) as finished, sum(case when late then 1 else 0 end) as late, avg(score) as average, max(score) as highest, min(score) as lowest")->first();
        $attempts = $exam->attempts()->orderByDesc('started_at')->orderByDesc('id')->paginate(30)->withQueryString();
        $rows = $attempts->map(fn ($attempt) => [
            'name' => $attempt->name, 'class' => $attempt->class_name, 'origin' => $attempt->origin, 'status' => ExamAttempt::LABELS[$attempt->status],
            'code' => $attempt->status, 'answered' => $attempt->answered, 'total' => count($attempt->snapshot),
            'points' => $attempt->points, 'max' => $attempt->max_points, 'score' => $attempt->score,
            'time' => $attempt->started_at->format('H:i'), 'url' => route('exams.participant', [$exam, $attempt]),
        ]);
        $stats = [
            'Total peserta' => (int) $summary->total, 'Belum mulai' => $exam->expected_participants === null ? '—' : max(0, $exam->expected_participants - $summary->total),
            'Sedang mengerjakan' => (int) $summary->working, 'Sudah submit' => (int) $summary->finished,
            'Peserta terlambat' => (int) $summary->late,
            'Rata-rata nilai' => $summary->average === null ? '—' : round($summary->average, 2),
            'Nilai tertinggi' => $summary->highest ?? '—', 'Nilai terendah' => $summary->lowest ?? '—',
        ];
        $ranking = null;
        $leaderboard = [];
        if ($exam->isLearning()) {
            $ranking = $exam->attempts()
                ->withCount(['answers as correct_count' => fn ($query) => $query->where('correct', true)])
                ->orderByDesc('points')
                ->orderByDesc('correct_count')
                ->orderByRaw('coalesce(points_reached_at, started_at) asc')
                ->orderBy('id')
                ->paginate(30, ['*'], 'peringkat')->withQueryString();
            $leaderboard = $ranking->getCollection()->values()->map(fn ($attempt, $index) => [
                'id' => $attempt->id, 'rank' => $ranking->firstItem() + $index,
                'name' => $attempt->name, 'class' => $attempt->class_name, 'points' => (int) $attempt->points,
                'correct' => (int) $attempt->correct_count, 'answered' => (int) $attempt->answered,
                'total' => count($attempt->snapshot), 'code' => $attempt->status,
                'status' => $attempt->status === 'working' ? 'Sedang belajar' : ExamAttempt::LABELS[$attempt->status],
                'url' => route('exams.participant', [$exam, $attempt]),
            ])->all();
        }
        if ($request->expectsJson()) {
            return response()->json(compact('rows', 'stats', 'leaderboard'))->header('Cache-Control', 'no-store');
        }

        $analysis = DB::table('student_answers as answers')->join('exam_attempts as attempts', 'attempts.id', '=', 'answers.exam_attempt_id')
            ->where('attempts.exam_id', $exam->id)->where('attempts.status', '!=', 'working')
            ->groupBy('answers.question_id')->selectRaw('answers.question_id, sum(case when answers.correct = 1 then 1 else 0 end) as correct, sum(case when answers.correct = 0 then 1 else 0 end) as incorrect')
            ->get()->keyBy('question_id');
        $exam->load('questions');

        return view('monitor', compact('exam', 'attempts', 'rows', 'stats', 'analysis', 'ranking', 'leaderboard'));
    }

    public function participant(Exam $exam, ExamAttempt $attempt)
    {
        $this->authorizeExam($exam);
        abort_unless((int) $attempt->exam_id === $exam->id, 404);
        $attempt = $this->service->close($attempt);
        $answers = $attempt->answers->keyBy('question_id');

        return view('participant', compact('exam', 'attempt', 'answers'));
    }

    public function grade(Request $request, Exam $exam, ExamAttempt $attempt, int $questionId)
    {
        $this->authorizeExam($exam);
        abort_unless((int) $attempt->exam_id === $exam->id, 404);
        $this->service->gradeEssay($attempt, $questionId, $request->input('points'));

        return back()->with('notice', 'Poin esai tersimpan.');
    }

    public function export(Exam $exam)
    {
        $this->authorizeExam($exam);
        $this->service->expire($exam->id);

        return response()->streamDownload(function () use ($exam) {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Nama', 'Kelas', ...($exam->isGame() ? ['Asal'] : []), 'Absen', 'Status', 'Benar', 'Salah', 'Kosong', 'Poin', 'Maksimum', 'Nilai', 'Durasi (detik)', 'Waktu submit'], ',', '"', '');
            $safe = fn ($value) => preg_match('/^[=+\-@\s]/u', $value) ? "'".$value : $value;
            $exam->attempts()->where('status', '!=', 'working')
                ->withCount(['answers as correct_count' => fn ($q) => $q->where('correct', true), 'answers as incorrect_count' => fn ($q) => $q->where('correct', false)])
                ->chunkById(200, function ($attempts) use ($stream, $safe, $exam) {
                    foreach ($attempts as $attempt) {
                        fputcsv($stream, [$safe($attempt->name), $safe($attempt->class_name), ...($exam->isGame() ? [$safe($attempt->origin ?? '')] : []), $attempt->number,
                            ExamAttempt::LABELS[$attempt->status], $attempt->correct_count, $attempt->incorrect_count,
                            count($attempt->snapshot) - $attempt->answered, $attempt->points, $attempt->max_points,
                            $attempt->score, $attempt->durationSeconds(), $attempt->submitted_at->format('Y-m-d H:i:s')], ',', '"', '');
                    }
                });
            fclose($stream);
        }, 'hasil-ujian-'.$exam->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
