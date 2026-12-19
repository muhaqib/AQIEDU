@extends('layout')
@section('title', 'Bagikan ujian')
@section('crumb', 'Bagikan ujian')
@section('content')
<div class="mx-auto max-w-xl">
    <a class="mb-4 inline-flex items-center gap-2 text-sm font-medium text-slate-600 print:hidden" href="{{ route('exams.show',$exam) }}"><x-icon name="back" class="size-4" /> Pengaturan ujian</a>
    <section class="card p-6 text-center print:border-0 print:shadow-none">
        <h1 class="text-2xl font-bold">{{ $exam->title }}</h1>
        <p class="mt-1 text-sm text-slate-600">{{ $exam->subject }} @unless($exam->isGame()) · {{ $exam->classes()->pluck('name')->implode(', ') }} @endunless</p>
        <img src="data:image/svg+xml;base64,{{ $qr }}" class="mx-auto my-4 size-56 max-w-full sm:size-64" width="256" height="256" alt="Kode QR untuk tautan ujian">
        @if($password !== null)
            <div class="mx-auto w-fit max-w-full rounded-xl bg-brand-50 px-6 py-3">
                <p class="text-sm font-semibold text-slate-600">Kata sandi ujian</p>
                <p class="mt-1 break-all font-mono text-xl font-bold whitespace-pre-wrap">{{ $password }}</p>
            </div>
        @endif
        <div x-data="shareLink" class="mt-4">
            <a x-ref="link" href="{{ $url }}" class="block break-all text-sm text-brand-700 hover:underline">{{ $url }}</a>
            <button type="button" class="btn-light mt-4 print:hidden" @click="copy" x-text="label">Salin tautan</button>
            <button type="button" class="btn-light mt-4 print:hidden" @click="window.print()">Cetak atau simpan PDF</button>
        </div>
        @if(in_array(request()->getHost(), ['127.0.0.1','localhost','::1','[::1]'], true))
            <p class="mt-4 text-sm text-amber-800 print:hidden">QR ini memakai alamat lokal. Buka panel dari domain atau alamat jaringan yang dapat diakses siswa sebelum mencetak QR untuk dibagikan.</p>
        @endif
    </section>
    @if($password === null && !$exam->isGame())
        <form method="POST" action="{{ route('exams.share',$exam) }}" class="card mt-4 p-5 print:hidden">
            @csrf
            <x-errors />
            <label class="label">Tampilkan kata sandi di bawah QR<input class="field" type="password" name="exam_password" required maxlength="72" autocomplete="off" placeholder="Masukkan kata sandi ujian saat ini"></label>
            <button class="btn mt-3">Tampilkan kata sandi</button>
        </form>
    @endif
</div>
@endsection
