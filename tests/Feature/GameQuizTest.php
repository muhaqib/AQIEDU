<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use App\Services\AttemptService;
use Database\Seeders\DemoSeeder;
use Database\Seeders\GameDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameQuizTest extends TestCase
{
    use RefreshDatabase;

    public function test_game_scores_and_resets_shared_device_without_access_to_previous_attempt(): void
    {
        $exam = $this->createGame();
        $entry = route('student.entry', $exam->token);
        $work = route('student.work', $exam->token);
        $next = route('student.next', $exam->token);
        $save = route('student.save', $exam->token);
        $submit = route('student.submit', $exam->token);

        $this->get($entry)->assertSee('Asal')->assertDontSee('Kata sandi ujian');
        $this->post($entry, ['name' => 'Ali', 'class_name' => 'VII A'])->assertSessionHasErrors('origin');
        $this->post($entry, ['name' => 'Ali', 'class_name' => 'VII A', 'origin' => 'Pondok A'])->assertRedirect($work);
        $first = $exam->attempts()->firstOrFail();
        $this->get($work)->assertSee('مَا مَعْنَى')->assertSee('game-arabic')->assertDontSee('"key"', false);
        $this->post($next, ['attempt' => $first->id])->assertConflict();
        $pdfUrl = route('student.pdf', [$exam->token, $first->id]);
        $this->get($pdfUrl)->assertNotFound();

        foreach ($exam->questions()->get() as $index => $question) {
            $this->postJson($save, ['attempt' => $first->id, 'question' => $question->id, 'value' => $index === 4 ? 1 : 0])->assertOk();
        }
        $this->postJson($submit, ['attempt' => $first->id])->assertOk();
        $result = $this->get($work)->assertSee('Selamat!')->assertSee('80')->assertSee('Pondok A')->assertSee('MasyaAllah, hasil yang sangat baik!')->assertSee('Selesai &amp; cetak hasil', false);
        preg_match('/<section data-screen-result[^>]*>(.*?)<\/section>/s', $result->getContent(), $screenResult);
        $this->assertNotEmpty($screenResult[1] ?? null);
        $screenText = html_entity_decode(strip_tags($screenResult[1]), ENT_QUOTES | ENT_HTML5);
        foreach (['Pondok A', 'Soal dijawab', 'Nasihat untukmu', 'Nomor hasil'] as $hiddenOnScreen) {
            $this->assertStringNotContainsString($hiddenOnScreen, $screenText);
        }
        $this->assertEquals(80, $first->fresh()->score);
        $pdf = $this->get($pdfUrl)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->post($next, ['attempt' => $first->id])->assertRedirect($entry);
        $this->get($entry)->assertDontSee('Pondok A')->assertSee('Mulai kuis');
        $this->get($work)->assertRedirect($entry);

        $this->post($entry, ['name' => 'Fatimah', 'class_name' => 'VIII', 'origin' => 'Pondok B'])->assertRedirect($work);
        $second = $exam->attempts()->where('name', 'Fatimah')->firstOrFail();
        $this->get($pdfUrl)->assertNotFound();
        $this->postJson($submit, ['attempt' => $first->id])->assertConflict();
        $this->postJson($save, ['attempt' => $first->id, 'question' => $exam->questions()->first()->id, 'value' => 0])->assertConflict();
        $this->assertSame('working', $second->fresh()->status);
        $this->assertSame(0, $second->answers()->count());

        $this->travel(4)->minutes();
        $expiredResult = $this->get($work)->assertSee('Waktu kuis habis.')->assertSee('Selamat!')->assertSee('Pondok B')->assertSee('Setiap langkah pertama adalah awal keberhasilan.');
        preg_match('/<section data-screen-result[^>]*>(.*?)<\/section>/s', $expiredResult->getContent(), $expiredScreenResult);
        $this->assertNotEmpty($expiredScreenResult[1] ?? null);
        $expiredScreenText = html_entity_decode(strip_tags($expiredScreenResult[1]), ENT_QUOTES | ENT_HTML5);
        $this->assertStringNotContainsString('Nomor hasil', $expiredScreenText);
        $this->assertEquals(0, $second->fresh()->score);
        $this->post($next, ['attempt' => $second->id])->assertRedirect($entry);
        $this->assertEquals(80, $first->fresh()->score);

        $this->actingAs($exam->teacher);
        $this->getJson(route('exams.monitor', $exam))->assertJsonFragment(['origin' => 'Pondok A']);
        $csv = $this->get(route('exams.export', $exam))->streamedContent();
        $this->assertStringContainsString('Asal', $csv);
        $this->assertStringContainsString('Pondok A', $csv);
    }

    public function test_game_draws_twenty_distinct_questions_from_the_whole_bank_for_each_player(): void
    {
        $exam = $this->createGame();
        $this->assertEquals(20, $exam->question_limit);

        for ($position = 6; $position <= 100; $position++) {
            $exam->questions()->create([
                'type' => 'short', 'prompt' => 'Soal '.$position, 'answer_key' => ['نعم'],
                'weight' => 5, 'position' => $position, 'active' => true,
            ]);
        }
        $entry = route('student.entry', $exam->token);
        $work = route('student.work', $exam->token);
        $this->get($entry)->assertSee('20 soal acak');
        $this->post($entry, ['name' => 'Ahmad', 'class_name' => 'VII', 'origin' => 'Sekolah A'])->assertRedirect($work);
        $first = $exam->attempts()->firstOrFail();
        $firstIds = collect($first->snapshot)->pluck('id');
        $this->assertCount(20, $firstIds->unique());
        $this->assertNotEmpty($firstIds->diff($exam->questions()->limit(20)->pluck('id')));
        $this->get($work)->assertViewHas('questions', fn ($questions) => array_column($questions, 'id') === $firstIds->all());
        $this->postJson(route('student.submit', $exam->token), ['attempt' => $first->id])->assertOk();
        $this->post(route('student.next', $exam->token), ['attempt' => $first->id])->assertRedirect($entry);

        $this->post($entry, ['name' => 'Fatimah', 'class_name' => 'VII', 'origin' => 'Sekolah B'])->assertRedirect($work);
        $second = $exam->attempts()->where('name', 'Fatimah')->firstOrFail();
        $secondIds = collect($second->snapshot)->pluck('id');
        $this->assertCount(20, $secondIds->unique());
        $this->assertNotSame($firstIds->sort()->values()->all(), $secondIds->sort()->values()->all());
        $this->assertEquals(array_sum(array_column($second->snapshot, 'weight')), $second->max_points);
        $this->assertCount(100, $exam->questions);
    }

    public function test_game_encouragement_is_distinct_for_all_twenty_question_score_steps(): void
    {
        $attempt = new ExamAttempt;
        $messages = [];
        foreach (range(0, 100, 5) as $score) {
            $attempt->score = $score;
            $messages[] = $attempt->encouragement();
        }
        $this->assertCount(21, array_unique($messages));
    }

    public function test_arabic_game_demo_seeds_one_hundred_questions_without_duplicates(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(GameDemoSeeder::class);
        $this->seed(GameDemoSeeder::class);
        $exam = Exam::where('token', 'demo-game-arab-78c4b915f8074be3a6e15a902c41')->firstOrFail();
        $this->assertEquals(20, $exam->question_limit);
        $this->assertCount(100, $exam->playableQuestions()->get());
        $this->assertEquals(['basic' => 50, 'intermediate' => 25, 'advanced' => 25], $exam->playableQuestions()->get()->countBy('difficulty')->all());
        $questions = $exam->questions()->with('options')->get();
        $this->assertCount(100, $questions->pluck('prompt')->unique());
        foreach ($questions as $question) {
            $this->assertCount(4, $question->options);
            $this->assertTrue(isset($question->options[$question->answer_key[0]]));
            $this->assertEquals(20, $question->weight);
        }
    }

    public function test_progressive_game_requires_advanced_answers_for_istimewa(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(GameDemoSeeder::class);
        $exam = Exam::where('token', 'demo-game-arab-78c4b915f8074be3a6e15a902c41')->firstOrFail();
        $this->post(route('student.entry', $exam->token), [
            'name' => 'Peserta Progresif', 'class_name' => 'VII', 'origin' => 'Sekolah',
        ])->assertRedirect(route('student.work', $exam->token));
        $attempt = $exam->attempts()->firstOrFail();
        $this->assertSame(
            array_merge(array_fill(0, 10, 'basic'), array_fill(0, 5, 'intermediate'), array_fill(0, 5, 'advanced')),
            array_column($attempt->snapshot, 'difficulty')
        );

        $service = app(AttemptService::class);
        foreach (array_slice($attempt->snapshot, 0, 15) as $question) {
            $service->save($attempt, $question['id'], $question['key'][0]);
        }
        $this->assertEquals(75, 100 * $attempt->fresh()->points / $attempt->max_points);
        foreach (array_slice($attempt->snapshot, 15, 3) as $question) {
            $service->save($attempt, $question['id'], $question['key'][0]);
        }
        $attempt = $service->close($attempt, true);
        $this->assertEquals(90, $attempt->score);
        $this->assertSame('Istimewa', $attempt->predicate()['label']);
    }

    public function test_predicate_matches_all_score_boundaries(): void
    {
        $attempt = new ExamAttempt;
        foreach ([
            [0, 'Perlu Belajar Lagi', 'يحتاج إلى التعلم'],
            [59.99, 'Perlu Belajar Lagi', 'يحتاج إلى التعلم'],
            [60, 'Cukup', 'مقبول'],
            [69.99, 'Cukup', 'مقبول'],
            [70, 'Baik', 'جيد'],
            [79.99, 'Baik', 'جيد'],
            [80, 'Sangat Baik', 'جيد جداً'],
            [89.99, 'Sangat Baik', 'جيد جداً'],
            [90, 'Istimewa', 'ممتاز'],
            [100, 'Istimewa', 'ممتاز'],
        ] as [$score, $label, $arabic]) {
            $attempt->score = $score;
            $this->assertSame(['label' => $label, 'arabic' => $arabic], $attempt->predicate());
        }
    }

    private function createGame(): Exam
    {
        $teacher = User::factory()->create();
        $this->actingAs($teacher)->post(route('exams.store'), [
            'title' => 'Game Arab', 'subject' => 'Bahasa Arab', 'mode' => 'game',
            'duration' => 3, 'starts_at' => now()->subMinute()->toDateTimeString(),
            'ends_at' => now()->addHour()->toDateTimeString(), 'active' => true,
        ])->assertSessionHasNoErrors();
        $exam = Exam::where('user_id', $teacher->id)->firstOrFail();
        $this->assertTrue($exam->isGame());
        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('questions.store', $exam), [
                'type' => 'choice', 'prompt' => 'مَا مَعْنَى كِتَابٌ؟ '.$i,
                'options' => "كِتَابٌ\nقَلَمٌ", 'key' => '1',
                'weight' => 20, 'position' => $i, 'active' => true,
            ])->assertSessionHasNoErrors();
        }
        $this->post('/logout');

        return $exam;
    }
}
