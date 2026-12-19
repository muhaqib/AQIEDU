@extends('layout')
@section('title', $exam->title)
@section('public-header')
<span class="text-xs font-medium text-slate-500 sm:text-sm">Halaman siswa</span>
@endsection
@section('content')
<div @if($exam->isGame()) data-game-page @endif class="mx-auto grid max-w-5xl items-start gap-5 px-5 py-8 md:grid-cols-2 md:py-14">
    <section class="card p-6 sm:p-8">
        <div class="icon-tile mb-5"><x-icon name="file"/></div>
        <span class="badge mb-3">{{ $exam->isGame() ? 'Game kuis Arab' : $exam->subject }}</span>
        <h1 class="text-3xl font-bold tracking-tight">{{ $exam->title }}</h1>
        <dl class="mt-5 grid gap-3 border-t border-slate-200 pt-5 text-sm">
            @foreach(['Guru'=>$exam->teacher->name,'Kelas'=>$exam->isGame() ? 'Semua kelas' : $exam->classes->pluck('name')->implode(', '),'Durasi'=>$exam->duration.' menit','Mulai'=>$exam->starts_at->format('d/m/Y H:i').' WIB','Berakhir'=>$exam->ends_at->format('d/m/Y H:i').' WIB'] as $label=>$value)
                <div class="grid grid-cols-[5rem_1fr] gap-2"><dt class="text-slate-500">{{ $label }}</dt><dd class="font-semibold">{{ $value }}</dd></div>
            @endforeach
            @if($exam->isGame())
                <div class="grid grid-cols-[5rem_1fr] gap-2"><dt class="text-slate-500">Soal</dt><dd class="font-semibold">{{ min($exam->questionLimit(), $exam->playableQuestions()->count()) }} soal acak</dd></div>
            @endif
        </dl>
    </section>
    <section class="card p-6 sm:p-8">
        <h2 class="text-xl font-bold">Identitas peserta</h2>
        <x-errors />
        @if($exam->status() === 'Berlangsung')
            <p class="mt-2 mb-5 text-sm text-slate-500">{{ $exam->isGame() ? 'Isi identitas untuk memulai kuis.' : 'Isi identitas dan gunakan kata sandi dari guru.' }}</p>
            <form @if($exam->isGame()) autocomplete="off" @endif method="POST" action="{{ route('student.start',$exam->token) }}" class="space-y-4">
                @csrf
                <label class="label">Nama lengkap<input class="field" name="name" value="{{ old('name') }}" maxlength="120" autocomplete="{{ $exam->isGame() ? 'off' : 'name' }}" required></label>
                @if($exam->isGame())
                    <label class="label">Kelas<input class="field" name="class_name" value="{{ old('class_name') }}" maxlength="80" placeholder="Contoh: VII A" required></label>
                    <label class="label">Asal<input class="field" name="origin" value="{{ old('origin') }}" maxlength="160" placeholder="Sekolah / pondok / daerah" required></label>
                @else
                <label class="label">Kelas<select class="field" name="class_id" required><option value="">Pilih kelas</option>@foreach($exam->classes as $class)<option value="{{ $class->id }}" @selected(old('class_id')==$class->id)>{{ $class->name }}</option>@endforeach</select></label>
                <label class="label">Nomor absen @unless($exam->require_number)<span class="font-normal text-slate-500">(opsional)</span>@endunless<input class="field" name="number" type="number" min="1" max="999" value="{{ old('number') }}" @required($exam->require_number)></label>
                <label class="label">Kata sandi ujian<input class="field" name="exam_password" type="password" autocomplete="off" maxlength="72" required></label>
                @endif
                <button class="btn w-full">{{ $exam->isGame() ? 'Mulai kuis' : 'Lanjut ke petunjuk' }} <x-icon name="arrow" class="size-4" /></button>
            </form>
        @else
            <p class="mt-4 rounded-lg bg-slate-100 p-4 text-sm text-slate-700">{{ $exam->status()==='Terjadwal' ? 'Ujian akan dibuka sesuai jadwal.' : 'Ujian sedang tidak menerima peserta.' }}</p>
        @endif
    </section>
</div>
@endsection
