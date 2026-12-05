<?php

namespace Database\Seeders;

use App\Models\Exam;
use App\Models\User;
use App\Services\AttemptService;
use App\Services\QuestionWriter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class LearningDemoSeeder extends Seeder
{
    public function run(QuestionWriter $writer, AttemptService $attempts): void
    {
        DB::transaction(function () use ($writer, $attempts) {
            $teacher = User::where('email', 'admin@ruanguji.test')->firstOrFail();
            $exam = Exam::firstOrCreate(['token' => 'demo-belajar-c5a7c7711fd34ddaa53d08e311bfa8d3'], [
                'user_id' => $teacher->id,
                'title' => 'Kuis Interaktif · Operasi Hitung',
                'subject' => 'Matematika',
                'mode' => 'learning',
                'password_hash' => Hash::make('DEMO2026'),
                'duration' => 20,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addMonths(3),
                'active' => true,
                'show_score' => true,
            ]);
            if (! $exam->wasRecentlyCreated) {
                return;
            }

            $class = $exam->classes()->create(['name' => 'VII A']);
            $exam->classes()->create(['name' => 'VII B']);
            foreach ([
                ['choice', 'Berapakah hasil 6 × 7?', "36\n42\n48", '2', 'Perkalian 6 × 7 berarti enam kelompok berisi tujuh, sehingga jumlahnya 42.'],
                ['boolean', 'Bilangan 15 habis dibagi 3.', '', '1', '15 ÷ 3 = 5 tanpa sisa.'],
                ['multiple', 'Pilih semua bilangan genap.', "4\n7\n8\n9", '1,3', 'Bilangan 4 dan 8 habis dibagi 2.'],
                ['short', 'Berapakah hasil 81 ÷ 9?', '', '9', '9 × 9 = 81, sehingga 81 ÷ 9 = 9.'],
            ] as $index => [$type, $prompt, $options, $key, $explanation]) {
                $writer->write($exam, $writer->validate(compact('type', 'prompt', 'options', 'key', 'explanation') + [
                    'position' => $index + 1, 'weight' => 25, 'active' => true,
                ]));
            }

            $questionIds = $exam->questions()->pluck('id');
            foreach ([
                ['Aisyah Rahma', [1, 0, [0, 2], '9']],
                ['Rafi Pratama', [1, 0, [1], '9']],
                ['Nadia Putri', [1, 1, [1], '9']],
            ] as [$name, $answers]) {
                $attempt = $attempts->start($exam, ['name' => $name, 'password' => 'DEMO2026', 'class_id' => $class->id], null);
                foreach ($answers as $index => $answer) {
                    $attempts->save($attempt, $questionIds[$index], $answer, true);
                }
                $attempts->close($attempt, true);
            }
        }, 3);
    }
}
