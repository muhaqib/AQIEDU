Berarti Anda ingin menambahkan **Mode Pembelajaran Interaktif (Learning Mode)** pada aplikasi ujian sebelumnya.

Dalam mode ini, siswa tidak perlu menunggu sampai seluruh ujian selesai untuk mengetahui hasilnya. Setiap kali siswa mengklik jawaban, sistem langsung memberikan umpan balik, menampilkan penjelasan, dan menambahkan poin jika jawabannya benar.

Berikut prompt tambahan yang bisa langsung Anda berikan kepada AI Agent untuk mengembangkan aplikasi sebelumnya.

# FITUR TAMBAHAN: MODE PEMBELAJARAN INTERAKTIF DAN LIVE LEADERBOARD

Tambahkan fitur baru pada aplikasi ujian online yang sedang dikembangkan, yaitu **Mode Pembelajaran Interaktif (Learning Mode)** dengan sistem penilaian langsung, pembahasan setiap soal, poin real-time, dan leaderboard siswa yang selalu diurutkan berdasarkan poin tertinggi.

Jangan mengubah atau merusak fitur ujian reguler yang sudah ada. Jadikan fitur ini sebagai mode baru yang dapat dipilih oleh guru ketika membuat ujian.

## 1. Mode Ujian

Guru dapat memilih dua mode:

### A. Exam Mode (Mode Ujian)

- Siswa mengerjakan soal seperti ujian biasa.
- Jawaban disimpan tanpa menampilkan benar atau salah secara langsung.
- Nilai ditampilkan setelah ujian selesai atau sesuai pengaturan guru.

### B. Learning Mode (Mode Pembelajaran)

- Siswa menjawab soal satu per satu.
- Ketika siswa mengklik pilihan jawaban, jawaban langsung dikirim ke server.
- Server langsung memeriksa apakah jawaban benar atau salah.
- Pilihan jawaban yang benar berubah menjadi warna hijau.
- Pilihan jawaban yang salah berubah menjadi warna merah.
- Jika siswa menjawab salah, tampilkan juga jawaban yang benar dengan warna hijau.
- Tampilkan pembahasan atau penjelasan soal setelah siswa menjawab.
- Poin siswa langsung diperbarui pada header.
- Guru dapat memantau poin dan peringkat seluruh siswa secara real-time.

Mode ini digunakan untuk pembelajaran, latihan, kuis interaktif, dan evaluasi materi.

## 2. Sistem Jawaban Interaktif

Setiap butir soal harus memiliki perilaku seperti berikut:

Ketika siswa belum menjawab:

- Semua pilihan jawaban tampil normal.
- Siswa dapat memilih salah satu jawaban.
- Tombol pilihan memiliki efek hover dan animasi ringan.

Ketika siswa mengklik jawaban:

1. Kirim jawaban ke backend menggunakan AJAX atau Fetch API.
2. Backend memvalidasi jawaban.
3. Backend menentukan benar atau salah.
4. Backend menghitung poin.
5. Backend menyimpan jawaban ke database.
6. Backend mengirimkan hasil penilaian ke frontend.
7. Frontend langsung memperbarui tampilan tanpa reload halaman.

Contoh tampilan:

Pertanyaan:\
Apa ibu kota Indonesia?

Pilihan:\
A. Bandung\
B. Jakarta\
C. Surabaya\
D. Semarang

Jika siswa memilih B. Jakarta:

- Pilihan B berubah menjadi hijau.
- Tampilkan ikon centang.
- Tampilkan teks "Jawaban benar!"
- Poin bertambah secara langsung.
- Pembahasan muncul di bawah soal.

Jika siswa memilih A. Bandung:

- Pilihan A berubah menjadi merah.
- Tampilkan ikon silang.
- Pilihan B. Jakarta juga berubah menjadi hijau.
- Tampilkan teks "Jawaban kurang tepat."
- Poin tidak bertambah.
- Pembahasan muncul di bawah soal.

## 3. Penjelasan Setiap Butir Soal

Tambahkan field pembahasan pada setiap soal.

Guru dapat mengisi:

- Pertanyaan.
- Pilihan jawaban.
- Kunci jawaban.
- Bobot poin.
- Penjelasan atau pembahasan.
- Materi referensi opsional.

Setelah siswa menjawab, tampilkan pembahasan langsung di bawah soal.

Contoh:

"Jakarta merupakan ibu kota Indonesia. Kota ini menjadi pusat pemerintahan dan kegiatan ekonomi nasional."

Pembahasan harus tampil secara otomatis setelah jawaban dikirim.

Guru dapat menentukan apakah pembahasan ditampilkan:

- Langsung setelah siswa menjawab.
- Setelah semua siswa selesai.
- Setelah sesi pembelajaran ditutup.

Untuk Learning Mode, pengaturan default adalah langsung setelah siswa menjawab.

## 4. Sistem Poin Real-Time pada Header Siswa

Pada halaman pengerjaan siswa, buat header yang selalu terlihat (sticky header).

Header menampilkan:

- Nama siswa.
- Nama ujian.
- Progress pengerjaan.
- Total poin yang diperoleh.
- Jumlah jawaban benar.
- Jumlah soal yang sudah dikerjakan.

Contoh:

Nama: Muhammad Aqib

Poin: 75

Benar: 15

Progress: 15/20 soal

Setiap kali siswa menjawab dengan benar:

- Poin bertambah secara langsung.
- Angka poin memiliki animasi singkat.
- Tampilkan notifikasi kecil seperti "+5 poin".
- Progress diperbarui tanpa reload.

Jika siswa menjawab salah, poin tidak bertambah.

Pastikan poin dihitung oleh backend, bukan hanya JavaScript.

## 5. Live Leaderboard pada Dashboard Guru

Pada dashboard guru, tampilkan leaderboard sebagai bagian paling atas halaman monitoring.

Leaderboard harus menampilkan siswa dengan poin tertinggi di posisi pertama.

Urutan:

1. Siswa dengan poin tertinggi.
2. Siswa dengan poin tertinggi berikutnya.
3. Siswa dengan poin lebih rendah.
4. Dan seterusnya.

Contoh:

| Peringkat | Nama Siswa | Kelas | Poin | Benar | Progress |
| --------- | ---------- | ----- | ---- | ----- | -------- |
| 1         | Ahmad      | VII A | 95   | 19    | 20/20    |
| 2         | Muhammad   | VII A | 90   | 18    | 20/20    |
| 3         | Fatimah    | VII B | 85   | 17    | 20/20    |
| 4         | Ali        | VII A | 75   | 15    | 20/20    |

Ketika siswa mendapatkan poin baru:

- Leaderboard langsung diperbarui.
- Posisi siswa berubah secara otomatis.
- Siswa dapat naik atau turun peringkat.
- Tidak perlu refresh halaman guru.
- Poin yang tampil harus sesuai dengan database.

Gunakan Laravel Reverb dan Laravel Echo untuk broadcasting event real-time.

Jika Reverb belum tersedia, gunakan polling berkala sebagai fallback.

## 6. Aturan Pengurutan Leaderboard

Leaderboard harus diurutkan berdasarkan:

1. Total poin tertinggi.
2. Jika poin sama, jumlah jawaban benar terbanyak.
3. Jika masih sama, waktu mencapai poin tersebut yang lebih cepat.

Gunakan query database yang efisien.

Jangan mengurutkan leaderboard hanya di frontend.

Pastikan leaderboard tetap akurat ketika:

- Siswa mengganti jawaban.
- Siswa melakukan refresh.
- Siswa keluar dan masuk kembali.
- Siswa menyelesaikan ujian.
- Banyak siswa menjawab secara bersamaan.

## 7. Tampilan Leaderboard

Buat tampilan leaderboard yang menarik dan profesional.

Pada posisi tiga besar, tampilkan:

- Peringkat 1 dengan ikon medali emas.
- Peringkat 2 dengan ikon medali perak.
- Peringkat 3 dengan ikon medali perunggu.

Peserta lainnya tampil dalam tabel atau daftar.

Tambahkan:

- Animasi perubahan peringkat.
- Highlight ketika siswa naik peringkat.
- Badge poin.
- Progress bar pengerjaan.
- Status sedang belajar atau selesai.

Leaderboard harus responsif dan nyaman dilihat pada laptop maupun smartphone.

## 8. Sistem Anti-Manipulasi Poin

Pastikan sistem tidak dapat dimanipulasi oleh siswa.

Ketentuan:

- Kunci jawaban tidak dikirim ke browser sebelum siswa menjawab.
- Poin dihitung di backend.
- Satu soal hanya memberikan poin satu kali.
- Jawaban yang sudah dinilai tidak boleh menghasilkan poin berulang.
- Gunakan database transaction untuk menyimpan jawaban dan memperbarui poin.
- Gunakan idempotency atau mekanisme serupa untuk mencegah double submission.
- Validasi attempt dan status ujian sebelum menerima jawaban.
- Siswa tidak boleh mengirim poin sendiri melalui request.

Jika siswa mengirim request jawaban yang sama berulang kali, poin tidak boleh bertambah berulang kali.

## 9. Database dan Backend

Tambahkan field yang diperlukan pada tabel questions:

- explanation
- reference_material (nullable)

Tambahkan atau sesuaikan tabel student_answers:

- exam_attempt_id
- question_id
- selected_option_id
- is_correct
- points_awarded
- answered_at

Tambahkan sistem penghitungan poin yang konsisten.

Jika diperlukan, buat tabel exam_leaderboard_snapshots atau gunakan query agregasi dari student_answers.

Jangan menyimpan data poin secara redundan tanpa mekanisme sinkronisasi yang jelas.

## 10. Acceptance Criteria

Fitur dinyatakan selesai jika:

1. Guru dapat memilih Learning Mode saat membuat ujian.
2. Guru dapat menambahkan pembahasan untuk setiap soal.
3. Siswa mengklik jawaban dan langsung mendapatkan hasil.
4. Jawaban benar berubah hijau.
5. Jawaban salah berubah merah.
6. Jawaban benar tetap ditampilkan hijau ketika siswa salah memilih.
7. Pembahasan muncul setelah siswa menjawab.
8. Poin pada header siswa bertambah secara real-time.
9. Dashboard guru menampilkan leaderboard di bagian paling atas.
10. Leaderboard selalu mengurutkan siswa berdasarkan poin tertinggi.
11. Perubahan poin langsung mengubah peringkat.
12. Poin tidak dapat dimanipulasi dari browser.
13. Jawaban tidak hilang ketika halaman direfresh.
14. Fitur berjalan baik pada desktop dan mobile.

Implementasikan fitur ini secara penuh pada aplikasi yang sudah ada. Periksa struktur database, route, controller, model, service, dan frontend terlebih dahulu. Gunakan kembali komponen yang sudah tersedia dan hindari membuat ulang fitur yang sebenarnya sudah berfungsi.

## **🏆 Peringkat Siswa**

Diurutkan berdasarkan poin tertinggi

1 Ahmad 95 pts

2 Muhammad 90 pts

3 Fatimah 85 pts

4 Ali 75 pts

**Catatan pengembangan:** Untuk mode pembelajaran, sebaiknya setiap soal hanya dapat dinilai satu kali agar siswa tidak bisa menebak jawaban berkali-kali demi mendapatkan poin. Jika siswa ingin mencoba kembali, guru dapat menyediakan opsi khusus _latihan ulang_ yang tidak menambah poin leaderboard.
