<?php

namespace Database\Seeders;

use App\Models\Exam;
use App\Models\User;
use App\Services\AttemptService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(AttemptService $service): void
    {
        $admin = User::firstOrCreate(['email' => 'admin@ruanguji.test'], [
            'name' => 'Admin AQIEDU', 'password' => Hash::make('RuangUji!2026'),
        ]);
        $now = now();
        $token = 'demo-matematika-e909a026def243c5996b5e2c627f4d1c';
        $exam = Exam::firstOrCreate(['token' => $token], [
            'user_id' => $admin->id, 'title' => 'Latihan Matematika Kelas VII', 'subject' => 'Matematika',
            'password_hash' => Hash::make('DEMO2026'), 'duration' => 30,
            'starts_at' => $now->copy()->subDay(), 'ends_at' => $now->copy()->addMonths(3),
            'active' => true, 'show_score' => true, 'require_number' => false, 'expected_participants' => 5,
        ]);
        if (! $exam->wasRecentlyCreated) {
            return;
        }

        $class = $exam->classes()->create(['name' => 'VII A']);
        $exam->classes()->create(['name' => 'VII B']);
        $questions = [
            ['choice', 'Berapakah hasil 12 × 8?', ['84', '96', '98', '108'], [1], 20],
            ['boolean', 'Jumlah sudut dalam segitiga adalah 180 derajat.', ['Benar', 'Salah'], [0], 15],
            ['short', 'Berapakah hasil dari 75 ÷ 3?', [], ['25'], 15],
            ['multiple', 'Pilih semua bilangan prima.', ['2', '9', '11', '15'], [0, 2], 20],
            ['choice', 'Berapakah keliling persegi dengan sisi 7 cm?', ['14 cm', '21 cm', '28 cm', '49 cm'], [2], 15],
            ['short', 'Tuliskan luas persegi panjang dengan panjang 9 cm dan lebar 4 cm. Isi dengan angka saja.', [], ['36'], 15],
        ];
        $ids = [];
        foreach ($questions as $index => [$type, $prompt, $options, $key, $weight]) {
            $question = $exam->questions()->create([
                'type' => $type, 'prompt' => $prompt, 'answer_key' => $key, 'weight' => $weight,
                'position' => $index + 1, 'active' => true,
            ]);
            $ids[] = $question->id;
            foreach ($options as $position => $label) {
                $question->options()->create(compact('position', 'label'));
            }
        }

        foreach ([
            ['Aisyah Rahma', 90, [1, 0, '25', [0, 2], 2, '36'], true],
            ['Rafi Pratama', 80, [1, 1, '25', [0, 2], 2, '36'], true],
            ['Nadia Putri', 50, [1, 0, '20'], false],
            ['Fikri Maulana', 3, [1, 0], false],
        ] as [$name, $minutesAgo, $responses, $submit]) {
            try {
                $started = $now->copy()->subMinutes($minutesAgo);
                Date::setTestNow($started);
                $attempt = $service->start($exam, ['password' => 'DEMO2026', 'name' => $name, 'class_id' => $class->id], null);
                Date::setTestNow($started->copy()->addMinutes(2));
                foreach ($responses as $index => $value) {
                    $service->save($attempt, $ids[$index], $value);
                }
                if ($submit) {
                    $service->close($attempt, true);
                }
            } finally {
                Date::setTestNow();
            }
        }

        Exam::firstOrCreate(['token' => 'demo-ipa-11821617d74c46488bd800aa208aebc5'], [
            'user_id' => $admin->id, 'title' => 'Kuis IPA Kelas VII', 'subject' => 'IPA',
            'password_hash' => Hash::make('DEMO2026'), 'duration' => 20,
            'starts_at' => $now->copy()->addDay(), 'ends_at' => $now->copy()->addDays(2),
            'active' => true, 'show_score' => false, 'require_number' => false,
        ])->classes()->firstOrCreate(['name' => 'VII A']);
    }
}
