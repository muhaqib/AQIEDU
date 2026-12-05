# PROJECT: Aplikasi Ujian Online Berbasis Web

Bertindaklah sebagai Senior Full Stack Developer, Software Architect, dan UI/UX Designer. Buat aplikasi ujian online berbasis web yang modern, responsif, aman, dan siap digunakan oleh guru serta siswa.

Aplikasi ini digunakan untuk ujian di sekolah atau pondok pesantren. Guru dapat membuat ujian, menentukan waktu, membagikan link dan password kepada siswa, serta memantau peserta yang sedang mengerjakan ujian secara real-time.

## 1. Teknologi yang Digunakan

Gunakan teknologi berikut:

- Backend: Laravel 13
- Frontend: Laravel Blade
- Styling: Tailwind CSS
- Interaksi frontend: Alpine.js
- Database: MySQL
- Real-time monitoring: Laravel Reverb dan Laravel Echo, atau mekanisme polling yang efisien sebagai alternatif
- Authentication: Laravel Authentication
- Arsitektur: MVC, Service Layer, dan kode yang modular

Jangan menggunakan Livewire untuk UI. Seluruh antarmuka dibuat menggunakan Blade, Tailwind CSS, dan Alpine.js.

Pastikan aplikasi dapat dijalankan pada VPS Ubuntu dengan Nginx.

## 2. Sistem Pengguna

Buat dua jenis pengguna:

### Guru / Admin

Guru memiliki dashboard untuk:

- Membuat ujian baru.
- Mengatur nama ujian dan mata pelajaran.
- Mengatur kelas peserta.
- Membuat dan mengelola soal.
- Menentukan durasi ujian.
- Menentukan waktu mulai dan berakhir.
- Mengatur jumlah soal.
- Mengatur sistem penilaian.
- Membuat password ujian.
- Mengaktifkan atau menonaktifkan ujian.
- Membagikan link ujian kepada siswa.
- Memantau peserta yang sedang mengerjakan ujian.
- Melihat nilai dan hasil ujian setiap siswa.
- Mengunduh hasil ujian dalam format Excel atau CSV.

### Siswa

Siswa tidak perlu membuat akun atau login terlebih dahulu.

Siswa cukup mendapatkan link ujian dan password dari guru.

Alur siswa:

1. Membuka link ujian.
2. Memasukkan password ujian.
3. Mengisi nama lengkap.
4. Mengisi kelas.
5. Memasukkan nomor absen jika diperlukan.
6. Menekan tombol Mulai Ujian.
7. Mengerjakan soal satu per satu.
8. Setiap jawaban langsung disimpan ke database dan dinilai otomatis.
9. Siswa dapat melihat progress pengerjaan.
10. Setelah selesai atau waktu habis, ujian otomatis disubmit.
11. Siswa mendapatkan halaman hasil ujian sesuai pengaturan guru.

## 3. Sistem Link dan Password Ujian

Setiap ujian memiliki link unik, misalnya:

/ujian/{token-ujian}

Contoh:

https://sekolah.com/ujian/abc123xyz

Ketika siswa membuka link tersebut, tampilkan halaman:

- Nama ujian.
- Mata pelajaran.
- Nama guru.
- Kelas yang diperbolehkan.
- Durasi ujian.
- Informasi waktu ujian.
- Form password ujian.
- Form identitas siswa.

Password ujian harus disimpan dalam bentuk hash dan tidak boleh ditampilkan pada frontend.

Guru dapat mengganti password ujian kapan saja sebelum ujian dimulai.

## 4. Sistem Pembuatan Soal

Guru dapat membuat soal dengan jenis:

- Pilihan ganda.
- Pilihan ganda kompleks.
- Benar atau salah.
- Isian singkat.
- Esai.

Untuk tahap awal, prioritaskan pilihan ganda, benar atau salah, dan isian singkat dengan penilaian otomatis.

Setiap soal memiliki:

- Pertanyaan.
- Pilihan jawaban.
- Kunci jawaban.
- Bobot nilai.
- Urutan soal.
- Status aktif.

Guru dapat menentukan bobot nilai masing-masing soal.

Contoh:

Soal 1 = 10 poin  
Soal 2 = 5 poin  
Soal 3 = 10 poin

Total nilai maksimal = 100 poin.

## 5. Sistem Penilaian Otomatis

Setiap kali siswa memilih jawaban, sistem harus langsung menyimpan jawaban ke database.

Sistem secara otomatis menentukan:

- Jawaban benar atau salah.
- Poin yang diperoleh.
- Total poin sementara.
- Jumlah soal yang sudah dijawab.
- Jumlah soal yang belum dijawab.

Contoh:

Siswa menjawab soal nomor 1 dengan benar, maka sistem langsung menyimpan jawaban dan menambahkan poin sesuai bobot soal.

Jika jawaban salah, poin yang diperoleh adalah 0.

Gunakan server-side grading. Jangan pernah mengirim kunci jawaban ke browser siswa sebelum ujian selesai.

Nilai akhir dihitung berdasarkan total poin yang diperoleh dibandingkan total poin maksimal.

Rumus:

Nilai akhir = (Total poin diperoleh / Total poin maksimal) × 100

Pastikan nilai tidak mengalami double counting ketika siswa mengganti jawaban.

## 6. Sistem Waktu Ujian

Guru dapat menentukan durasi ujian, misalnya:

- 15 menit.
- 30 menit.
- 60 menit.
- 90 menit.

Ketika siswa menekan tombol Mulai Ujian:

- Server mencatat waktu mulai.
- Server menentukan waktu berakhir.
- Timer ditampilkan pada layar siswa.
- Waktu dihitung berdasarkan waktu server, bukan hanya timer JavaScript.
- Jawaban tetap tersimpan meskipun siswa melakukan refresh halaman.

Ketika waktu habis:

- Sistem otomatis menutup ujian.
- Jawaban terakhir disimpan.
- Ujian otomatis disubmit.
- Nilai akhir dihitung.
- Status peserta berubah menjadi Selesai.

Siswa tidak boleh dapat memperpanjang waktu dengan mengubah jam perangkat atau memanipulasi JavaScript.

## 7. Dashboard Guru Real-Time

Buat dashboard monitoring ujian dengan tampilan modern dan mudah dipahami.

Dashboard menampilkan statistik:

- Total peserta.
- Belum mulai.
- Sedang mengerjakan.
- Sudah submit.
- Peserta terlambat.
- Rata-rata nilai.
- Nilai tertinggi.
- Nilai terendah.

Buat tabel peserta dengan kolom:

| Nama Siswa | Kelas | Status | Progress | Poin | Nilai | Waktu |
| ---------- | ----- | ------ | -------- | ---- | ----- | ----- |

Status peserta:

- Belum mulai.
- Sedang mengerjakan.
- Selesai.
- Waktu habis.

Progress ditampilkan menggunakan progress bar.

Contoh:

Muhammad Aqib  
Progress: 15 dari 20 soal (75%)  
Poin: 75 / 100  
Status: Sedang mengerjakan

Dashboard guru harus memperbarui data secara real-time atau menggunakan polling berkala tanpa perlu refresh halaman.

Guru dapat membuka detail peserta untuk melihat:

- Jawaban setiap soal.
- Benar atau salah.
- Poin setiap soal.
- Total poin.
- Waktu mulai.
- Waktu submit.
- Durasi pengerjaan.

## 8. Halaman Ujian Siswa

Buat antarmuka ujian yang nyaman digunakan melalui laptop maupun smartphone.

Layout:

- Header nama ujian.
- Timer countdown.
- Nomor soal.
- Pertanyaan.
- Pilihan jawaban.
- Tombol Sebelumnya.
- Tombol Berikutnya.
- Tombol Tandai Ragu-ragu.
- Navigasi nomor soal.
- Progress pengerjaan.
- Tombol Submit Ujian.

Setiap jawaban harus langsung disimpan secara otomatis menggunakan AJAX atau Fetch API.

Tampilkan indikator:

- Menyimpan jawaban.
- Jawaban tersimpan.
- Gagal menyimpan, silakan coba kembali.

Jika koneksi internet terputus, simpan sementara jawaban di browser dan lakukan sinkronisasi kembali ketika koneksi pulih.

Pastikan jawaban yang sudah tersimpan di server tidak hilang saat halaman direfresh.

## 9. Keamanan Ujian

Implementasikan keamanan berikut:

- Password ujian di-hash.
- Token link ujian harus sulit ditebak.
- Validasi seluruh input di server.
- Rate limiting untuk percobaan password.
- CSRF protection.
- Siswa hanya dapat mengakses ujian yang sesuai.
- Siswa tidak dapat melihat kunci jawaban sebelum ujian selesai.
- Siswa tidak dapat mengubah poin melalui browser.
- Siswa tidak dapat mengakses dashboard guru.
- Batasi satu sesi ujian aktif untuk satu peserta.
- Cegah submit ganda.
- Gunakan transaksi database ketika menyimpan jawaban dan menghitung nilai.
- Catat aktivitas penting seperti mulai ujian, perubahan jawaban, submit, dan waktu habis.

Jangan mengandalkan JavaScript sebagai satu-satunya sistem keamanan.

## 10. Database

Buat migration dan relasi database yang diperlukan, minimal:

- users
- exams
- exam_classes
- questions
- question_options
- exam_attempts
- student_answers
- exam_activity_logs

Gunakan foreign key, index, dan constraint yang sesuai.

Satu ujian dapat memiliki banyak soal dan banyak peserta.

Satu peserta dapat memiliki banyak jawaban, tetapi hanya satu attempt aktif untuk ujian yang sama sesuai kebijakan ujian.

## 11. Tampilan UI/UX

Buat desain modern dengan gaya dashboard pendidikan profesional.

Gunakan:

- Tailwind CSS.
- Warna utama biru atau hijau.
- Sidebar dashboard guru.
- Statistik berbentuk card.
- Tabel peserta yang rapi.
- Progress bar.
- Badge status.
- Modal konfirmasi submit.
- Toast notification.
- Tampilan mobile responsive.

Halaman siswa harus sederhana, fokus, dan tidak membingungkan.

Jangan membuat desain yang terlalu ramai.

## 12. Laporan Hasil Ujian

Setelah ujian selesai, guru dapat melihat:

- Nama siswa.
- Kelas.
- Jumlah jawaban benar.
- Jumlah jawaban salah.
- Jumlah soal kosong.
- Total poin.
- Nilai akhir.
- Durasi pengerjaan.
- Waktu submit.

Guru dapat mengunduh hasil dalam format Excel atau CSV.

Guru juga dapat melihat analisis setiap soal, seperti jumlah siswa yang menjawab benar dan salah.

## 13. Ketentuan Pengembangan

Jangan hanya membuat mockup atau tampilan statis.

Buat aplikasi yang benar-benar berfungsi dengan:

- Database nyata.
- CRUD ujian.
- CRUD soal.
- Sistem password ujian.
- Sistem pengerjaan ujian.
- Penilaian otomatis.
- Timer server-side.
- Autosave jawaban.
- Dashboard monitoring guru.
- Submit otomatis.
- Laporan hasil ujian.

Gunakan kode yang bersih, aman, modular, dan mudah dikembangkan.

Sebelum mulai coding:

1. Analisis kebutuhan.
2. Buat arsitektur aplikasi.
3. Buat ERD database.
4. Buat daftar route.
5. Buat struktur folder.
6. Implementasikan backend.
7. Implementasikan frontend.
8. Implementasikan sistem real-time.
9. Buat testing.
10. Buat dokumentasi instalasi.

Buat seluruh file yang diperlukan secara bertahap. Jangan berhenti pada penjelasan atau contoh kode. Implementasikan aplikasi sampai dapat dijalankan dan diuji.

Jika terdapat fitur yang terlalu kompleks untuk tahap pertama, buat versi MVP yang berfungsi terlebih dahulu tanpa menghilangkan fitur inti ujian, autosave, penilaian otomatis, timer, dan dashboard monitoring.
