@extends('layout')
@section('title', 'Persiapan '.$exam->title)
@section('public-header')
<span class="text-xs font-medium text-slate-500 sm:text-sm">Halaman siswa</span>
@endsection
@section('content')
<div class="mx-auto max-w-2xl px-5 py-8 sm:py-14">
    <section class="card p-6 sm:p-8">
        <div class="icon-tile mb-5"><x-icon name="file" /></div>
        <p class="mb-2 text-sm font-medium text-slate-600">{{ $exam->title }}</p>
        <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Petunjuk pengerjaan</h1>
        <ol class="mt-5 list-decimal space-y-3 pl-5 text-sm leading-6 text-slate-700">
            <li>Pilih jawaban atau ketik jawaban sesuai jenis soal. Untuk soal dengan beberapa jawaban, centang semua pilihan yang benar.</li>
            @if($exam->isLearning())
                <li>Periksa jawaban sebelum mengirimnya. Jawaban yang sudah dikirim tidak bisa diubah.</li>
            @else
                <li>Gunakan nomor soal untuk berpindah dan memeriksa jawaban sebelum mengumpulkan.</li>
            @endif
            <li>Kumpulkan jawaban setelah selesai. Jawaban yang sudah tersimpan akan dikumpulkan otomatis saat waktu habis.</li>
        </ol>
        <div class="mt-6 flex items-start gap-3 rounded-xl bg-slate-50 p-4 text-sm text-slate-700">
            <x-icon name="clock" />
            <p>Durasi maksimal <strong>{{ $exam->duration }} menit</strong> dimulai saat kamu menekan tombol di bawah. Sesi berakhir pukul <strong>{{ $exam->ends_at->format('H:i') }} WIB</strong>.</p>
        </div>
        <form method="POST" action="{{ route('student.begin', $exam->token) }}" class="mt-6">
            @csrf
            <button class="btn w-full sm:w-auto">Saya siap mengikuti <x-icon name="arrow" class="size-4" /></button>
        </form>
    </section>
</div>
@endsection
