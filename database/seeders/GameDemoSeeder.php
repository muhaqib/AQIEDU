<?php

namespace Database\Seeders;

use App\Models\Exam;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class GameDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $teacher = User::where('email', 'admin@ruanguji.test')->firstOrFail();
            $exam = Exam::firstOrCreate(['token' => 'demo-game-arab-78c4b915f8074be3a6e15a902c41'], [
                'user_id' => $teacher->id,
                'title' => 'Game Kuis Bahasa Arab',
                'subject' => 'Bahasa Arab',
                'mode' => 'game',
                'password_hash' => Hash::make(Str::random(48)),
                'duration' => 3,
                'question_limit' => 20,
                'shuffle_questions' => true,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addMonths(3),
                'active' => true,
                'show_score' => true,
            ]);
            // Tambahkan soal yang belum tersedia ke game demo yang sudah ada.
            // Snapshot peserta sebelumnya tetap tersimpan sesuai saat mereka mulai.
            $exam = Exam::lockForUpdate()->findOrFail($exam->id);
            $exam->update(['question_limit' => 20, 'shuffle_questions' => true]);
            $original = require __DIR__.'/data/game_arabic.php';
            $progressive = require __DIR__.'/data/game_arabic_progressive.php';

            // Arsipkan soal demo lama di tingkat menengah/lanjut hanya jika masih cocok
            // dengan data bawaan. Pertahankan ID agar rekap dan riwayat peserta tetap valid.
            foreach (array_slice($original, 50) as [$prompt, $options, $correct]) {
                $old = $exam->questions()->where('prompt', $prompt)->with('options')->first();
                if ($old && $old->prompt === $prompt && $old->type === 'choice'
                    && $old->weight == 20 && $old->answer_key === [$correct]
                    && $old->options->pluck('label')->all() === $options) {
                    $old->update(['active' => false]);
                }
            }

            $position = (int) $exam->questions()->max('position');
            $bank = array_merge(array_slice($original, 0, 50), $progressive);
            foreach ($bank as $index => [$prompt, $options, $correct]) {
                $difficulty = match (true) {
                    $index < 50 => 'basic',
                    $index < 75 => 'intermediate',
                    default => 'advanced',
                };
                if ($exam->questions()->where('prompt', $prompt)->exists()) {
                    continue;
                }
                $question = $exam->questions()->create([
                    'type' => 'choice', 'prompt' => $prompt, 'answer_key' => [$correct],
                    'weight' => 20, 'position' => ++$position, 'active' => true, 'difficulty' => $difficulty,
                ]);
                foreach ($options as $optionPosition => $label) {
                    $question->options()->create(['position' => $optionPosition, 'label' => $label]);
                }
            }
        }, 3);
    }
}
