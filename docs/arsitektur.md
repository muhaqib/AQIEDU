# Arsitektur AQIEDU

Guru mengelola ujian miliknya lewat autentikasi Laravel. Siswa masuk lewat token ujian, password, dan identitas. Session Laravel mengikat browser siswa ke attempt. Service menyimpan snapshot soal saat mulai, mengunci baris attempt dalam transaksi, mengganti jawaban lama, menghitung ulang poin, dan menyelesaikan attempt saat batas server tercapai. Polling guru berjalan setiap 8 detik. Scheduler menyelesaikan attempt kedaluwarsa saat browser ditutup.

```mermaid
erDiagram
    USERS ||--o{ EXAMS : mengelola
    EXAMS ||--o{ EXAM_CLASSES : membatasi
    EXAMS ||--o{ QUESTIONS : memiliki
    QUESTIONS ||--o{ QUESTION_OPTIONS : memiliki
    EXAMS ||--o{ EXAM_ATTEMPTS : mencatat
    EXAM_ATTEMPTS ||--o{ STUDENT_ANSWERS : menyimpan
    EXAM_ATTEMPTS ||--o{ EXAM_ACTIVITY_LOGS : mencatat
```

| Rute | Penggunaan |
| --- | --- |
| GET/POST /login, POST /logout | Autentikasi guru |
| GET /guru | Dashboard |
| /guru/ujian | CRUD ujian |
| /guru/ujian/{exam}/soal | CRUD soal |
| GET /guru/ujian/{exam}/monitor | Statistik dan peserta |
| GET /guru/ujian/{exam}/peserta/{attempt} | Rincian jawaban |
| GET /guru/ujian/{exam}/hasil.csv | Ekspor hasil |
| GET/POST /ujian/{exam:token} | Informasi dan mulai ujian |
| GET /ujian/{exam:token}/kerjakan | Pengerjaan atau hasil |
| POST /ujian/{exam:token}/jawaban | Simpan jawaban |
| POST /ujian/{exam:token}/submit | Akhiri attempt |

Model ada di `app/Models`, aturan sesi dan penilaian di `app/Services`, controller di `app/Http/Controllers`, halaman Blade di `resources/views`, interaksi Alpine di `resources/js`, migrasi dan data demo di `database`, serta pengujian alur di `tests/Feature`.
