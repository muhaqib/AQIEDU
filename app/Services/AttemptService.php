<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AttemptService
{
    public function start(Exam $exam, array $data, ?int $sessionAttempt): ExamAttempt
    {
        return DB::transaction(function () use ($exam, $data, $sessionAttempt) {
            $exam = Exam::lockForUpdate()->findOrFail($exam->id);
            [$className, $name, $number, $identity, $existing] = $this->validateEntry($exam, $data, $sessionAttempt);
            if ($existing) {
                return $existing;
            }

            $questions = $exam->playableQuestions()->with('options');
            $selected = $exam->isGame()
                ? $this->gameQuestions($exam)
                : $questions->when($exam->questionLimit(), fn ($query) => $query->limit($exam->questionLimit()))->get();
            $snapshot = $selected->map(fn ($q) => [
                'id' => $q->id, 'type' => $q->type, 'prompt' => $q->prompt, 'difficulty' => $q->difficulty,
                'options' => $q->options->pluck('label')->all(), 'weight' => $q->weight, 'key' => $q->answer_key,
                'explanation' => $q->explanation, 'reference_material' => $q->reference_material,
            ])->all();
            if (! $snapshot) {
                throw ValidationException::withMessages(['exam_password' => 'Ujian belum memiliki soal aktif.']);
            }
            if (! $exam->isGame() && $exam->shuffle_questions) {
                shuffle($snapshot);
            }

            $now = now();
            $deadline = $now->copy()->addMinutes($exam->duration)->min($exam->ends_at);
            $attempt = $exam->attempts()->create([
                'identity_hash' => $identity, 'name' => $name, 'class_name' => $className, 'number' => $number,
                'origin' => $exam->isGame() ? $data['origin'] : null,
                'snapshot' => $snapshot, 'max_points' => array_sum(array_column($snapshot, 'weight')),
                'status' => 'working', 'started_at' => $now, 'deadline' => $deadline,
                'points_reached_at' => $now->format('Y-m-d H:i:s.u'),
                'late' => $now->copy()->addMinutes($exam->duration)->gt($exam->ends_at),
            ]);
            $this->log($attempt, 'started');

            return $attempt;
        }, 3);
    }

    private function gameQuestions(Exam $exam): Collection
    {
        $limit = $exam->questionLimit();
        $advanced = (int) ceil($limit / 4);
        $intermediate = min($limit - $advanced, $advanced);
        $quotas = ['basic' => $limit - $advanced - $intermediate, 'intermediate' => $intermediate, 'advanced' => $advanced];
        $query = $exam->playableQuestions()->with('options')->reorder()->inRandomOrder();
        $selected = collect();

        foreach ($quotas as $difficulty => $quota) {
            if ($quota > 0) {
                $selected = $selected->concat((clone $query)->where('difficulty', $difficulty)->limit($quota)->get());
            }
        }

        $remaining = $limit - $selected->count();
        if ($remaining > 0) {
            $selected = $selected->concat((clone $query)->whereNotIn('id', $selected->pluck('id'))->limit($remaining)->get());
        }

        // Pertahankan urutan acak di dalam setiap tingkat, kemudian tampilkan yang tersulit di akhir.
        $levels = array_keys(Question::DIFFICULTIES);

        return $selected->sortBy(fn (Question $question) => array_search($question->difficulty, $levels))->values();
    }

    public function prepare(Exam $exam, array $data): void
    {
        $this->validateEntry($exam, $data, null);
        if (! $exam->playableQuestions()->exists()) {
            throw ValidationException::withMessages(['exam_password' => 'Ujian belum memiliki soal aktif.']);
        }
    }

    private function validateEntry(Exam $exam, array $data, ?int $sessionAttempt): array
    {
        if ($exam->isGame()) {
            if ($exam->status() !== 'Berlangsung') {
                throw ValidationException::withMessages(['name' => 'Kuis belum tersedia atau sudah berakhir.']);
            }

            $validated = validator($data, [
                'name' => 'required|string|max:120',
                'class_name' => 'required|string|max:80',
                'origin' => 'required|string|max:160',
            ])->validate();
            // Setiap permainan memiliki attempt sendiri, termasuk jika peserta ingin bermain kembali.
            $identity = hash('sha256', (string) Str::uuid());

            return [$validated['class_name'], $validated['name'], null, $identity, null];
        }

        if (! Hash::check($data['password'] ?? '', $exam->password_hash)) {
            throw ValidationException::withMessages(['exam_password' => 'Password ujian salah.']);
        }

        $class = $exam->classes()->find($data['class_id'] ?? null);
        if (! $class) {
            throw ValidationException::withMessages(['class_id' => 'Kelas sudah tidak tersedia untuk ujian ini.']);
        }
        $name = preg_replace('/\s+/u', ' ', trim($data['name']));
        $number = $data['number'] ?? null;
        if ($exam->require_number && $number === null) {
            throw ValidationException::withMessages(['number' => 'Nomor absen wajib diisi.']);
        }
        $identity = hash('sha256', mb_strtolower($class->name).'|'.($exam->require_number ? 'absen:'.$number : 'nama:'.mb_strtolower($name)));
        $existing = $exam->attempts()->where('identity_hash', $identity)->first();
        if ($existing && $existing->id !== $sessionAttempt) {
            throw ValidationException::withMessages(['name' => 'Identitas ini sudah masuk. Gunakan browser yang dipakai untuk memulai ujian.']);
        }
        if (! $existing && $exam->status() !== 'Berlangsung') {
            throw ValidationException::withMessages(['exam_password' => 'Ujian belum tersedia atau sudah berakhir.']);
        }

        return [$class->name, $name, $number, $identity, $existing];
    }

    public function save(ExamAttempt $attempt, int $questionId, mixed $value, bool $learning = false): ExamAttempt
    {
        return DB::transaction(function () use ($attempt, $questionId, $value, $learning) {
            $attempt = ExamAttempt::lockForUpdate()->findOrFail($attempt->id);
            $this->finish($attempt);
            if ($attempt->status !== 'working') {
                return $attempt;
            }

            $question = collect($attempt->snapshot)->firstWhere('id', $questionId);
            abort_unless($question, 404);
            $empty = $value === null || $value === [] || $value === '';
            if ($learning && ($empty || $attempt->answers()->where('question_id', $questionId)->exists())) {
                return $attempt;
            }
            if ($empty) {
                $attempt->answers()->where('question_id', $questionId)->delete();
            } else {
                $correct = $this->grade($question, $value);
                $attempt->answers()->updateOrCreate(['question_id' => $questionId], [
                    'value' => $value, 'correct' => $correct, 'points' => $correct ? $question['weight'] : 0,
                ]);
            }
            $totals = $attempt->answers()->selectRaw('count(*) as answered, coalesce(sum(points), 0) as points')->first();
            $attempt->update([
                'answered' => $totals->answered, 'points' => $totals->points,
                'points_reached_at' => (int) $attempt->points === (int) $totals->points ? $attempt->points_reached_at : now()->format('Y-m-d H:i:s.u'),
            ]);
            $this->log($attempt, 'answer_changed', $questionId);

            return $attempt;
        }, 3);
    }

    private function grade(array $question, mixed $value): ?bool
    {
        if (in_array($question['type'], ['short', 'essay'], true) && is_string($value) && mb_strlen($value) <= 4000) {
            if ($question['type'] === 'essay') {
                return null;
            }
            $normalize = fn ($text) => mb_strtolower(preg_replace('/\s+/u', ' ', trim($text)));

            return in_array($normalize($value), array_map($normalize, $question['key']), true);
        }

        $choices = $question['type'] === 'multiple' ? $value : [$value];
        $validChoices = is_array($choices) && array_is_list($choices)
            && count($choices) <= count($question['options'])
            && collect($choices)->every(fn ($choice) => is_int($choice) && array_key_exists($choice, $question['options']));
        if (in_array($question['type'], ['choice', 'multiple', 'boolean'], true) && $validChoices) {
            $choices = array_values(array_unique($choices));
            sort($choices);

            return $choices === $question['key'];
        }

        throw ValidationException::withMessages(['value' => 'Format jawaban tidak sesuai dengan soal.']);
    }

    public function gradeEssay(ExamAttempt $attempt, int $questionId, mixed $points): void
    {
        DB::transaction(function () use ($attempt, $questionId, $points) {
            $attempt = ExamAttempt::lockForUpdate()->findOrFail($attempt->id);
            abort_if($attempt->status === 'working', 409);
            $question = collect($attempt->snapshot)->firstWhere('id', $questionId);
            abort_unless($question && $question['type'] === 'essay', 404);
            $validated = validator(['points' => $points], [
                'points' => 'required|integer|min:0|max:'.$question['weight'],
            ])->validate();
            $answer = $attempt->answers()->where('question_id', $questionId)->firstOrFail();
            $award = (int) $validated['points'];
            $answer->update(['points' => $award, 'correct' => $award > 0]);
            $total = $attempt->answers()->sum('points');
            $attempt->update([
                'points' => $total, 'score' => round($total * 100 / $attempt->max_points, 2),
                'points_reached_at' => (int) $attempt->points === (int) $total ? $attempt->points_reached_at : now()->format('Y-m-d H:i:s.u'),
            ]);
            $this->log($attempt, 'essay_graded', $questionId);
        }, 3);
    }

    public function close(ExamAttempt $attempt, bool $submit = false): ExamAttempt
    {
        return DB::transaction(function () use ($attempt, $submit) {
            $locked = ExamAttempt::lockForUpdate()->findOrFail($attempt->id);
            $this->finish($locked, $submit);

            return $locked;
        }, 3);
    }

    private function finish(ExamAttempt $attempt, bool $submit = false): void
    {
        if ($attempt->status !== 'working') {
            return;
        }
        $expired = now()->gte($attempt->deadline);
        if (! $submit && ! $expired) {
            return;
        }
        $attempt->update([
            'status' => $expired ? 'expired' : 'submitted',
            'submitted_at' => $expired ? $attempt->deadline : now(),
            'score' => $attempt->max_points ? round($attempt->points * 100 / $attempt->max_points, 2) : null,
        ]);
        $this->log($attempt, $expired ? 'expired' : 'submitted');
    }

    public function expire(?int $examId = null): void
    {
        ExamAttempt::where('status', 'working')->where('deadline', '<=', now())
            ->when($examId, fn ($query) => $query->where('exam_id', $examId))
            ->chunkById(200, fn ($attempts) => $attempts->each(fn ($attempt) => $this->close($attempt)));
    }

    private function log(ExamAttempt $attempt, string $event, ?int $questionId = null): void
    {
        DB::table('exam_activity_logs')->insert([
            'exam_attempt_id' => $attempt->id, 'event' => $event, 'question_id' => $questionId, 'created_at' => now(),
        ]);
    }
}
