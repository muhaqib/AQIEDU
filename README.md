# AQIEDU

Aplikasi ujian sekolah berbasis Laravel 13, Blade, Tailwind CSS, Alpine.js, dan MySQL. Guru membuat ujian, mengelola soal, membuka monitor peserta, menilai esai, dan mengunduh hasil. Siswa memakai tautan ujian dan kata sandi dari guru.

## Instalasi lokal

Siapkan PHP 8.3+, Composer, MySQL, serta Node.js 22.12+ atau 24. Buat database MySQL kosong dan pengguna yang memiliki akses ke database tersebut.

```sh
composer install
cp .env.example .env
php artisan key:generate
npm ci
npm run build
```

Isi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di dalam `.env`. Kemudian jalankan perintah berikut.

```sh
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8180
```

Di terminal lain, jalankan `php artisan schedule:work` untuk menutup attempt kedaluwarsa saat browser siswa terputus. Buka [halaman login lokal](http://127.0.0.1:8180/login).

## Data demo

| Akses | Kredensial |
| --- | --- |
| Guru | `admin@ruanguji.test` / `RuangUji!2026` |
| Siswa | Kata sandi `DEMO2026`, kelas VII A atau VII B |

Buka [Latihan Matematika Kelas VII](http://127.0.0.1:8180/ujian/demo-matematika-e909a026def243c5996b5e2c627f4d1c) dan gunakan nama baru untuk mencoba alur siswa. Data demo mencakup ujian Matematika aktif, jadwal kuis IPA, dan empat peserta contoh. Seeder default hanya mengisi data demo pada lingkungan `local` dan `testing`.

## Penilaian dan monitoring

Bobot tiap soal menentukan poin. Nilai akhir dihitung dari persentase total poin terhadap total bobot. Esai yang dijawab dapat dinilai dari detail peserta setelah submit. Ketika esai masih menunggu penilaian, nilai yang terlihat siswa berlabel sementara.

Batas waktu siswa adalah waktu yang lebih awal antara akhir durasi pribadi dan akhir jadwal ujian. Sistem menandai peserta terlambat ketika waktu mulai menyisakan durasi lebih pendek dari pengaturan ujian. Siswa perlu menggunakan browser yang sama untuk melanjutkan. Jawaban offline dikirim kembali saat tersambung sebelum batas waktu server. Statistik guru diperbarui tiap 8 detik. Jumlah peserta belum mulai dihitung dari selisih target peserta dan jumlah attempt ketika target diisi.

## Deployment Ubuntu dan Nginx

1. Siapkan PHP-FPM, ekstensi Laravel termasuk `pdo_mysql`, MySQL, Composer, Node.js, dan TLS.
2. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-sekolah`, dan `SESSION_SECURE_COOKIE=true`. Gunakan pengguna MySQL yang aksesnya dibatasi pada database aplikasi. Buat `APP_KEY` sekali dan simpan kuncinya saat deploy ulang.
3. Jalankan perintah berikut dari direktori proyek.

   ```sh
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   php artisan migrate --force
   php artisan exams:admin guru@example.com --name="Guru Admin"
   php artisan optimize
   ```

4. Berikan pengguna PHP-FPM izin tulis pada `storage` dan `bootstrap/cache`. Atur root Nginx ke direktori `public`. Sesuaikan socket dengan versi PHP-FPM yang terpasang.

   ```nginx
   root /var/www/ruanguji/public;
   index index.php;
   location / {
       try_files $uri $uri/ /index.php?$query_string;
   }
   location = /index.php {
       include fastcgi_params;
       fastcgi_param SCRIPT_FILENAME $realpath_root/index.php;
       fastcgi_pass unix:/run/php/php8.4-fpm.sock;
   }
   location ~ \.php$ { return 404; }
   location ~ /\.(?!well-known) { deny all; }
   ```

5. Pasang cron untuk pengguna aplikasi.

   ```cron
   * * * * * cd /var/www/ruanguji && /usr/bin/php artisan schedule:run
   ```

Referensi [deployment Laravel 13](https://laravel.com/docs/13.x/deployment). Rincian model, ERD, dan rute ada di [dokumen arsitektur](docs/arsitektur.md).

## Pengujian

`php artisan test` memeriksa login, isolasi akses guru dan siswa, pengelolaan soal, autosave, penggantian jawaban, submit berulang, kedaluwarsa, monitor, dan ekspor CSV.

## Berbagi QR, impor Excel, dan mode pembelajaran

- Dari **Kelola ujian → Bagikan QR**, buka kartu QR. Masukkan kata sandi ujian saat ini untuk menampilkannya di bawah QR. Kartu dapat dicetak atau disimpan sebagai PDF dari dialog cetak. QR yang dicetak dari `127.0.0.1` hanya dapat membuka aplikasi pada komputer server. Untuk siswa di perangkat lain, akses panel melalui domain atau alamat jaringan yang dapat dijangkau siswa sebelum membuat QR.
- Dari **Kelola ujian → Impor soal dari Excel**, unduh template `.xlsx`. Isi tab **Soal** dengan mengikuti **Petunjuk** dan **Contoh**, lalu unggah. Soal ditambahkan setelah urutan yang sudah ada. Jika ada baris tidak valid, aplikasi menampilkan nomor baris dan membatalkan seluruh impor.
- Pilih **Pembelajaran interaktif** pada pengaturan ujian. Pilihan tunggal dan benar/salah diberi umpan balik saat dipilih. Pilihan kompleks, isian, dan esai menggunakan tombol **Periksa jawaban**. Server mengunci jawaban pertama per soal di sesi pembelajaran. Esai dinilai guru setelah submit.
- Pengaturan **Setelah semua peserta selesai** menggunakan target peserta jika diisi. Jika tidak ada target, pembahasan menunggu pendaftaran sesi ditutup dan peserta aktif selesai. **Setelah sesi ditutup** mengikuti jadwal akhir atau status nonaktif.
- Peringkat pembelajaran diperbarui setiap 3 detik berdasarkan poin, jumlah benar, lalu waktu mencapai poin. [Demo pembelajaran](http://127.0.0.1:8180/ujian/demo-belajar-c5a7c7711fd34ddaa53d08e311bfa8d3) memakai kata sandi `DEMO2026`.
- Untuk instalasi yang sudah berjalan, jalankan `composer install`, `php artisan migrate --seed` pada lingkungan lokal, dan `npm run build`. PhpSpreadsheet juga membutuhkan ekstensi PHP seperti `zip`, `gd`, dan XML. Lihat [persyaratan PhpSpreadsheet](https://phpspreadsheet.readthedocs.io/en/stable/).

## Mode game kuis Arab

Pilih **Game kuis Arab** saat membuat ujian, tentukan jadwal dan durasi, aktifkan, lalu tambahkan soal berbahasa Arab melalui editor atau impor Excel. Mode ini menggunakan font Amiri dan soal dengan penilaian otomatis. Peserta mengisi nama, kelas, dan asal tanpa kata sandi melalui tautan unik kuis. Setiap permainan menyimpan hasil tersendiri.

Setelah soal terakhir atau waktu habis, nilai muncul otomatis. Tombol **Selesai & cetak hasil** membuka dialog cetak, kemudian mengembalikan perangkat ke formulir peserta berikutnya. Pilih printer bawaan perangkat dan ukuran kertas yang sesuai. Browser biasa memerlukan dialog cetak dan tidak menyediakan konfirmasi keberhasilan fisik pencetakan.

Demo game lokal tersedia setelah menjalankan seeder demo pada [Game Kuis Bahasa Arab](http://127.0.0.1:8180/ujian/demo-game-arab-78c4b915f8074be3a6e15a902c41).

Untuk bank soal game, isi **Jumlah soal** dengan 20 (nilai bawaan). Jika tersedia 100 soal aktif, sistem mengambil 20 soal secara acak tanpa pengulangan dalam satu permainan. Pilihan dan urutan soal disimpan pada attempt agar tetap sama ketika peserta memuat ulang. Jika bank berisi kurang dari jumlah yang ditetapkan, seluruh soal aktif yang dapat dinilai otomatis digunakan. Lembar hasil mencantumkan nasihat belajar dalam 21 rentang nilai, dari 0 hingga 100.
