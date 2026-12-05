@extends('layout')
@section('title', 'Masuk')
@section('content')
<div class="mx-auto grid max-w-5xl gap-0 px-5 py-12 md:grid-cols-2 md:py-24">
    <section class="flex flex-col justify-center rounded-t-2xl bg-brand-700 px-8 py-12 text-white md:rounded-l-2xl md:rounded-tr-none md:px-11">
        <x-brand-logo class="mb-7 size-12 self-start" />
        <h1 class="text-3xl font-bold tracking-tight md:text-4xl">Kelola ujian sekolah dalam satu ruang</h1>
        <p class="mt-4 max-w-xs text-sm leading-relaxed text-blue-100">Siapkan soal, pantau pengerjaan, dan buka laporan hasil dari panel guru.</p>
    </section>
    <section class="card rounded-t-none p-8 md:rounded-l-none md:rounded-tr-2xl md:p-11">
        <h2 class="text-2xl font-bold tracking-tight">Masuk sebagai guru</h2>
        <p class="mt-2 mb-6 text-sm text-slate-500">Gunakan email dan kata sandi akun Anda.</p>
        <x-errors />
        <form method="POST" class="space-y-4">
            @csrf
            <label class="label">Email<input class="field" type="email" name="email" autocomplete="username" value="{{ old('email') }}" required autofocus></label>
            <label class="label">Kata sandi<input class="field" type="password" name="password" autocomplete="current-password" required></label>
            <button class="btn mt-2 w-full">Masuk <x-icon name="arrow" class="size-4" /></button>
        </form>
    </section>
</div>
@endsection
