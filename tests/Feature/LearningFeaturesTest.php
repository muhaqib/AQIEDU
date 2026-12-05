<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class LearningFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_learning_feedback_waits_for_an_answer_and_retry_keeps_first_score(): void
    {
        $exam = $this->learningExam();
        $question = $exam->questions()->firstOrFail();
        $question->update(['explanation' => 'Pembahasan khusus untuk soal perkalian.', 'reference_material' => 'Bab operasi hitung.']);
        $this->start($exam, 'Siswa Belajar');
        $work = route('student.work', $exam->token);
        $save = route('student.save', $exam->token);

        $this->get($work)->assertOk()
            ->assertDontSee($question->explanation)
            ->assertDontSee($question->reference_material);
        $this->postJson($save, ['question' => $question->id, 'value' => 0, 'points' => 999])
            ->assertJsonPath('feedback.correct', false)
            ->assertJsonPath('feedback.correct_options', [1])
            ->assertJsonPath('feedback.explanation', $question->explanation)
            ->assertJsonPath('points', 0);
        $this->postJson($save, ['question' => $question->id, 'value' => 1])
            ->assertJsonPath('feedback.value', 0)
            ->assertJsonPath('points', 0);
        $next = $exam->questions()->where('position', 2)->firstOrFail();
        $this->postJson($save, ['question' => $next->id, 'value' => 0])
            ->assertJsonPath('correct', 1)
            ->assertJsonPath('points', 15);
        $this->postJson($save, ['question' => $next->id, 'value' => null])->assertJsonPath('points', 15);
        $this->get($work)->assertSee($question->explanation);
        $attempt = $exam->attempts()->where('name', 'Siswa Belajar')->firstOrFail();
        $this->assertSame(2, $attempt->answers()->count());
        $this->postJson(route('student.submit', $exam->token))->assertOk();
        $this->get($work)->assertSee('Tinjauan jawaban');
        $this->postJson($save, ['question' => $question->id, 'value' => 1])->assertJsonPath('closed', true);
    }

    public function test_explanations_release_at_the_configured_time(): void
    {
        $exam = $this->learningExam();
        $exam->update(['explanation_release' => 'all_finished', 'expected_participants' => 5]);
        $question = $exam->questions()->firstOrFail();
        $question->update(['explanation' => 'Pembahasan tertunda.']);
        $this->start($exam, 'Peserta Terakhir');
        $this->postJson(route('student.save', $exam->token), ['question' => $question->id, 'value' => 1])
            ->assertJsonPath('feedback.correct', true)
            ->assertJsonPath('feedback.explanation', null);
        $this->getJson(route('student.review', $exam->token))->assertNotFound();
        $this->postJson(route('student.submit', $exam->token))->assertOk();
        $this->getJson(route('student.review', $exam->token))->assertJsonPath('released', false);
        $this->travel(31)->minutes();
        $this->getJson(route('student.review', $exam->token))->assertJsonPath('released', true);
        $this->get(route('student.work', $exam->token))->assertSee('Pembahasan tertunda.');

        $exam->update(['explanation_release' => 'closed']);
        $this->getJson(route('student.review', $exam->token))->assertJsonPath('released', false);
        $exam->update(['active' => false]);
        $this->getJson(route('student.review', $exam->token))->assertJsonPath('released', true);
    }

    public function test_teacher_leaderboard_orders_points_correct_count_then_reached_time(): void
    {
        $exam = $this->learningExam();
        $attempts = $exam->attempts()->orderBy('id')->get();
        $attempts[0]->update(['points' => 70]);
        $attempts[1]->update(['points' => 70, 'points_reached_at' => '2026-01-01 10:00:00.200000']);
        $attempts[3]->update(['points' => 70, 'points_reached_at' => '2026-01-01 10:00:00.100000']);
        $attempts[3]->answers()->updateOrCreate(['question_id' => 2001], ['value' => 'x', 'correct' => true, 'points' => 0]);
        for ($id = 2002; $id <= 2003; $id++) {
            $attempts[3]->answers()->updateOrCreate(['question_id' => $id], ['value' => 'x', 'correct' => true, 'points' => 0]);
        }
        // The first participant has six correct answers. The next two are tied with five.
        $this->actingAs($exam->teacher);
        $url = route('exams.monitor', $exam);
        $this->get($url)->assertSee('Peringkat siswa');
        $this->getJson($url)
            ->assertJsonPath('leaderboard.0.id', $attempts[0]->id)
            ->assertJsonPath('leaderboard.1.id', $attempts[3]->id)
            ->assertJsonPath('leaderboard.2.id', $attempts[1]->id);
        $attempts[1]->update(['points' => 71]);
        $this->getJson($url)->assertJsonPath('leaderboard.0.id', $attempts[1]->id);
    }

    public function test_share_qr_checks_ownership_and_displays_only_verified_password(): void
    {
        $exam = $this->learningExam();
        $url = route('exams.share', $exam);
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
        $this->actingAs($exam->teacher)->get($url)->assertSee('data:image/svg+xml;base64,', false)->assertDontSee('DEMO2026');
        $this->from($url)->post($url, ['exam_password' => 'salah'])->assertSessionHasErrors('exam_password');
        $this->assertNull(session()->getOldInput('exam_password'));
        $this->post($url, ['exam_password' => 'DEMO2026'])->assertSee('DEMO2026')
            ->assertSee(route('student.entry', $exam->token))
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_excel_upload_reuses_template_and_rolls_back_on_invalid_rows(): void
    {
        $exam = $this->learningExam();
        $this->actingAs($exam->teacher);
        $this->get(route('questions.template'))->assertDownload('template-soal.xlsx');
        $original = $exam->questions()->count();
        $url = route('questions.import', $exam);
        $workbook = IOFactory::load(resource_path('templates/template-soal.xlsx'));
        $sheet = $workbook->getSheetByName('Soal');
        $sheet->fromArray([
            ['multiple', 'Pilih bilangan genap', "2\n3\n4", '1,3', 20, 'Penjelasan genap', 'Buku siswa', 'Ya'],
            ['short', 'Hasil 3 × 3?', '', '9', 10, '', '', 'Tidak'],
            ['boolean', 'Sebuah pertanyaan dengan kunci salah', '', '5', 10],
        ], null, 'A2');
        $path = tempnam(sys_get_temp_dir(), 'ruanguji-excel-');
        try {
            $writer = new Xlsx($workbook);
            $writer->save($path);
            $this->post($url, ['spreadsheet' => new UploadedFile($path, 'soal.xlsx', null, null, true)])
                ->assertSessionHasErrors('spreadsheet');
            $this->assertSame($original, $exam->questions()->count());
            $sheet->setCellValue('D4', '1');
            $writer->save($path);
            $this->post($url, ['spreadsheet' => new UploadedFile($path, 'soal.xlsx', null, null, true)])
                ->assertRedirect(route('exams.show', $exam))
                ->assertSessionHasNoErrors();
        } finally {
            $workbook->disconnectWorksheets();
            unlink($path);
        }
        $this->assertSame($original + 3, $exam->questions()->count());
        $question = $exam->questions()->where('prompt', 'Pilih bilangan genap')->firstOrFail();
        $this->assertSame([0, 2], $question->answer_key);
        $this->assertSame('Buku siswa', $question->reference_material);
        $this->assertSame(['2', '3', '4'], $question->options()->pluck('label')->all());
        $this->assertFalse($exam->questions()->where('prompt', 'Hasil 3 × 3?')->firstOrFail()->active);
    }

    private function learningExam(): Exam
    {
        $this->seed(DemoSeeder::class);
        $exam = Exam::where('subject', 'Matematika')->firstOrFail();
        $exam->update(['mode' => 'learning']);

        return $exam->fresh();
    }

    private function start(Exam $exam, string $name): void
    {
        $this->post(route('student.entry', $exam->token), [
            'name' => $name,
            'class_id' => $exam->classes()->firstOrFail()->id,
            'exam_password' => 'DEMO2026',
        ])->assertRedirect(route('student.instructions', $exam->token));
        $this->post(route('student.begin', $exam->token))->assertRedirect(route('student.work', $exam->token));
    }
}
