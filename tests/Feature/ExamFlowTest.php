<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExamFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_resume_change_answers_and_submit_once(): void
    {
        $this->seed(DemoSeeder::class);
        $exam = Exam::where('subject', 'Matematika')->firstOrFail();
        $entry = route('student.entry', $exam->token);
        $work = route('student.work', $exam->token);
        $answer = route('student.save', $exam->token);
        $submit = route('student.submit', $exam->token);
        $class = $exam->classes()->first();
        $data = ['name' => 'Siswa Pengujian', 'class_id' => $class->id];

        $this->get('/guru')->assertRedirect('/login');
        $this->get($entry)->assertOk();
        $this->from($entry)->post($entry, $data + ['exam_password' => 'wrong'])->assertSessionHasErrors('exam_password');
        $this->assertNull(session()->getOldInput('exam_password'));
        $this->post($entry, $data + ['exam_password' => 'DEMO2026'])->assertRedirect($work);
        $this->get($work)->assertOk()->assertDontSee('"key"', false)->assertDontSee($exam->password_hash);
        $question = $exam->questions()->first();
        $attempt = $exam->attempts()->where('name', $data['name'])->firstOrFail();
        $this->postJson($answer, ['question' => $question->id, 'value' => 1])->assertExactJson(['answered' => 1, 'closed' => false]);
        $this->assertEquals(20, $attempt->fresh()->points);
        $this->get($work)->assertViewHas('answers', [$question->id => 1]);
        $this->postJson($answer, ['question' => $question->id, 'value' => 0])->assertOk();
        $this->assertEquals(0, $attempt->fresh()->points);
        $this->postJson($answer, ['question' => $question->id, 'value' => 1])->assertOk();
        $this->postJson($submit)->assertOk();
        $this->postJson($submit)->assertOk();
        $this->assertEquals(20, $attempt->fresh()->score);
        $this->assertDatabaseCount('student_answers', 18);
        $this->assertSame(1, \DB::table('exam_activity_logs')->where('exam_attempt_id', $attempt->id)->where('event', 'submitted')->count());
        $this->get($work)->assertSee('Nilai akhir');
        $this->postJson($answer, ['question' => $question->id, 'value' => 0])->assertJsonPath('closed', true);
        $this->assertEquals(20, $attempt->fresh()->points);

        $this->flushSession();
        $this->postJson($answer, ['question' => $question->id, 'value' => 0])->assertNotFound();
        $this->post($entry, $data + ['exam_password' => 'DEMO2026'])->assertSessionHasErrors('name');
    }

    public function test_exam_expiry_caps_duration_and_scheduler_finalizes_without_browser(): void
    {
        $this->seed(DemoSeeder::class);
        $exam = Exam::where('subject', 'Matematika')->firstOrFail();
        $exam->update(['ends_at' => now()->addMinute()]);
        $this->post(route('student.entry', $exam->token), [
            'name' => 'Siswa Terlambat', 'class_id' => $exam->classes()->first()->id, 'exam_password' => 'DEMO2026',
        ])->assertRedirect();
        $attempt = $exam->attempts()->where('name', 'Siswa Terlambat')->firstOrFail();
        $this->assertTrue($attempt->late);
        $this->assertEquals($exam->fresh()->ends_at, $attempt->deadline);

        $this->travel(61)->seconds();
        $this->artisan('exams:expire')->assertSuccessful();
        $this->assertEquals('expired', $attempt->fresh()->status);
        $this->get(route('student.work', $exam->token))->assertSee('Waktu ujian habis');
    }

    public function test_teacher_can_manage_questions_and_view_reports(): void
    {
        $this->seed(DemoSeeder::class);
        $this->post('/login', ['email' => 'admin@ruanguji.test', 'password' => 'RuangUji!2026'])->assertRedirect('/guru');
        $this->get('/guru')->assertSee('Ringkasan ujian');
        $this->get(route('exams.create'))->assertOk();
        $this->post(route('exams.store'), [
            'title' => 'Ujian Bahasa', 'subject' => 'Bahasa', 'classes' => 'VIII A, VIII B',
            'duration' => 25, 'starts_at' => now()->addHour()->toDateTimeString(),
            'ends_at' => now()->addHours(2)->toDateTimeString(), 'exam_password' => 'uji-1234',
        ])->assertSessionHasNoErrors();
        $exam = Exam::where('subject', 'Bahasa')->firstOrFail();
        $this->assertTrue(Hash::check('uji-1234', $exam->password_hash));
        $this->get(route('exams.show', $exam))->assertOk();
        $question = ['type' => 'choice', 'prompt' => 'Pilih A', 'weight' => 20, 'position' => 1, 'options' => "A\nB", 'key' => '1', 'active' => '1'];
        $this->post(route('questions.store', $exam), $question)->assertSessionHasNoErrors();
        $created = $exam->questions()->firstOrFail();
        $this->get(route('exams.show', [$exam, 'soal' => $created->id]))->assertSee('Edit soal');
        $this->put(route('questions.update', [$exam, $created]), array_replace($question, ['weight' => 15]))->assertSessionHasNoErrors();
        $this->assertEquals(15, $created->fresh()->weight);
        $this->delete(route('questions.destroy', [$exam, $created]))->assertRedirect();
        $this->assertEquals(0, $exam->questions()->count());

        $demo = Exam::where('subject', 'Matematika')->firstOrFail();
        $this->get(route('exams.monitor', $demo))->assertOk();
        $this->getJson(route('exams.monitor', $demo))->assertJsonPath('stats.Total peserta', 4);
        $this->get(route('exams.participant', [$demo, $demo->attempts()->first()]))->assertOk();
        $csv = $this->get(route('exams.export', $demo))->assertDownload('hasil-ujian-'.$demo->id.'.csv');
        $this->assertStringContainsString('Aisyah Rahma', $csv->streamedContent());

        $this->actingAs(User::factory()->create())->get(route('exams.monitor', $demo))->assertNotFound();
    }
}
