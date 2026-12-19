<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamAttempt extends Model
{
    public const LABELS = ['working' => 'Sedang mengerjakan', 'submitted' => 'Selesai', 'expired' => 'Waktu habis'];

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $hidden = ['snapshot', 'identity_hash'];

    protected $casts = ['snapshot' => 'array', 'started_at' => 'datetime', 'deadline' => 'datetime', 'submitted_at' => 'datetime', 'late' => 'boolean'];

    public function answers()
    {
        return $this->hasMany(StudentAnswer::class);
    }

    public function predicate(): array
    {
        return match (true) {
            $this->score >= 90 => ['label' => 'Istimewa', 'arabic' => 'ممتاز'],
            $this->score >= 80 => ['label' => 'Sangat Baik', 'arabic' => 'جيد جداً'],
            $this->score >= 70 => ['label' => 'Baik', 'arabic' => 'جيد'],
            $this->score >= 60 => ['label' => 'Cukup', 'arabic' => 'مقبول'],
            default => ['label' => 'Perlu Belajar Lagi', 'arabic' => 'يحتاج إلى التعلم'],
        };
    }

    public function encouragement(): string
    {
        // Kuis dengan 20 soal berbobot sama menghasilkan nilai kelipatan lima.
        // Untuk bobot berbeda, gunakan nasihat pada rentang lima poin yang sesuai.
        $messages = [
            'Setiap langkah pertama adalah awal keberhasilan. Belajarlah lima kosakata dasar hari ini, lalu coba lagi.',
            'Tetap semangat! Kenali huruf dan harakat satu per satu. Kemajuan kecil setiap hari sangat berarti.',
            'Kamu sudah berani mencoba. Mulailah dari kosakata sehari-hari dan ulangi sampai terbiasa.',
            'Teruslah berlatih. Bacalah satu kata Arab, dengarkan cara membacanya, lalu ucapkan kembali.',
            'Jangan menyerah. Pelajari kembali kata-kata yang belum kamu pahami, sedikit demi sedikit.',
            'Usahamu patut dihargai. Buat kartu kosakata sederhana dan ulangi setiap pagi.',
            'Kamu mulai membangun dasar bahasa Arab. Cobalah mengingat arti kata tanpa melihat catatan.',
            'Kemajuan membutuhkan kesabaran. Latih bacaan berharakat setiap hari agar makin lancar.',
            'Kamu sudah melangkah maju. Perbanyak membaca kalimat Arab pendek dan pahami artinya.',
            'Terus bertumbuh! Luangkan waktu untuk mengulang kosakata sulit bersama teman.',
            'Setengah perjalanan telah kamu lalui. Pertahankan latihan dan pahami alasan di balik setiap jawaban.',
            'Hasilmu menunjukkan usaha yang baik. Coba buat kalimat sederhana dari kosakata yang dipelajari.',
            'Kemampuanmu berkembang. Ulangi materi yang masih sulit dan latih ketelitian saat membaca.',
            'Bagus! Jadikan latihan bahasa Arab kebiasaan harian dan perluas perbendaharaan katamu.',
            'Usahamu membuahkan hasil. Cobalah membaca teks Arab pendek tanpa bantuan terjemahan.',
            'Hebat, kamu semakin menguasai materi! Pelajari kembali jawaban yang keliru agar makin mantap.',
            'MasyaAllah, hasil yang sangat baik! Pertajam ketelitian dan terus latih kosakata serta pemahaman kalimat.',
            'Luar biasa! Tantang dirimu dengan bacaan Arab yang lebih beragam dan terus jaga semangat belajar.',
            'MasyaAllah, kemampuanmu sangat baik. Gunakan bahasa Arab dalam percakapan sederhana setiap hari.',
            'Hampir sempurna! Pertahankan ketekunan dan cermati detail kecil seperti harakat dan makna kata.',
            'MasyaAllah, nilai sempurna! Tetap rendah hati, terus perdalam ilmu bahasa Arab, dan bagikan semangatmu kepada teman.',
        ];

        $index = (int) floor(max(0, min(100, (float) $this->score)) / 5);

        return $messages[$index];
    }

    public function durationSeconds(): int
    {
        return (int) $this->started_at->diffInSeconds($this->submitted_at ?? now(), true);
    }
}
