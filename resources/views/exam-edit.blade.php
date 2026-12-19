@extends('layout')
@section('title', $exam->exists ? 'Kelola ujian' : 'Buat ujian')
@section('crumb', 'Daftar ujian')
@section('content')
<a class="mb-4 inline-flex items-center gap-2 text-sm font-medium text-slate-600 hover:text-brand-700" href="{{ route('dashboard') }}"><x-icon name="back" class="size-4" /> Kembali ke ringkasan</a>
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <h1 class="text-3xl font-bold tracking-tight">{{ $exam->exists ? $exam->title : 'Buat ujian' }}</h1>
    @if($exam->exists)<a class="btn" href="{{ route('exams.monitor',$exam) }}"><x-icon name="activity" /> Pantau peserta</a>@endif
</div>
<x-errors />
@if($exam->exists)
    <div x-data="shareLink" class="card mb-5 flex flex-wrap items-center justify-between gap-3 p-4">
        <a x-ref="link" class="flex items-center gap-2 text-sm font-semibold text-brand-700 hover:underline" href="{{ route('student.entry',$exam->token) }}"><x-icon name="link" /> Buka halaman siswa</a>
        <a class="btn-light" href="{{ route('exams.share',$exam) }}">Bagikan QR</a>
        <button type="button" class="btn-light" @click="copy" x-text="label">Salin tautan</button>
    </div>
@endif
<div class="grid items-start gap-5 xl:grid-cols-2">
    <section class="card p-5 sm:p-6">
        <h2 class="mb-5 text-lg font-bold">Pengaturan ujian</h2>
        <form x-data="{mode: @js(old('mode',$exam->mode ?? 'exam'))}" method="POST" action="{{ $exam->exists ? route('exams.update',$exam) : route('exams.store') }}" class="grid gap-4 sm:grid-cols-2">
            @csrf
            @if($exam->exists) @method('PUT') @endif
            <label class="label sm:col-span-2">Nama ujian<input class="field" name="title" value="{{ old('title',$exam->title) }}" required></label>
            <label class="label">Mata pelajaran<input class="field" name="subject" value="{{ old('subject',$exam->subject) }}" required></label>
            <label class="label" x-show="mode !== 'game'">Kelas <span class="font-normal text-slate-500">(pisahkan dengan koma)</span><input class="field" name="classes" value="{{ old('classes',$exam->exists ? $exam->classes->pluck('name')->implode(', ') : '') }}" placeholder="VII A, VII B" :required="mode !== 'game'"></label>
            <label class="label">Mulai (WIB)<input type="datetime-local" class="field" name="starts_at" value="{{ old('starts_at',$exam->starts_at?->format('Y-m-d\TH:i')) }}" required></label>
            <label class="label">Berakhir (WIB)<input type="datetime-local" class="field" name="ends_at" value="{{ old('ends_at',$exam->ends_at?->format('Y-m-d\TH:i')) }}" required></label>
            <label class="label">Durasi (menit)<input type="number" class="field" min="1" max="600" name="duration" value="{{ old('duration',$exam->duration ?? 30) }}" required></label>
            <label class="label">Jumlah soal<input type="number" class="field" min="1" max="500" name="question_limit" value="{{ old('question_limit',$exam->questionLimit()) }}" :placeholder="mode === 'game' ? '20 soal acak' : 'Semua soal aktif'">
                <span x-show="mode === 'game'" class="mt-1 block text-xs font-normal text-slate-500">Default 20 soal acak, dengan target 10 dasar, 5 menengah dan 5 lanjut.</span></label>
            <label class="label sm:col-span-2">Target peserta <span class="font-normal text-slate-500">(opsional)</span><input type="number" class="field" min="1" max="100000" name="expected_participants" value="{{ old('expected_participants',$exam->expected_participants) }}" placeholder="Untuk menghitung peserta yang belum mulai"></label>
            @if(!$exam->exists || now()->lt($exam->starts_at))
                <label class="label sm:col-span-2" x-show="mode !== 'game'">Kata sandi ujian<input type="password" class="field" name="exam_password" minlength="4" maxlength="72" autocomplete="new-password" :required="mode !== 'game' && @js(!$exam->exists)" placeholder="{{ $exam->exists ? 'Kosongkan untuk mempertahankan' : 'Minimal 4 karakter' }}"></label>
            @endif
            <label class="label">Mode<select name="mode" class="field" x-model="mode">
                <option value="exam" @selected(old('mode',$exam->mode ?? 'exam') === 'exam')>Ujian reguler</option>
                <option value="learning" @selected(old('mode',$exam->mode) === 'learning')>Pembelajaran interaktif</option>
                <option value="game" @selected(old('mode',$exam->mode) === 'game')>Game kuis Arab</option>
            </select></label>
            <label class="label" x-show="mode === 'learning'">Rilis pembahasan pembelajaran<select name="explanation_release" class="field">
                @foreach(['immediate'=>'Setelah menjawab','all_finished'=>'Setelah semua peserta selesai','closed'=>'Setelah sesi ditutup'] as $code=>$label)
                    <option value="{{ $code }}" @selected(old('explanation_release',$exam->explanation_release ?? 'immediate') === $code)>{{ $label }}</option>
                @endforeach
            </select></label>
            <p x-show="mode === 'game'" class="rounded-lg bg-brand-50 p-3 text-sm text-brand-700 sm:col-span-2">Peserta mengisi nama, kelas, dan asal. Kuis memakai soal yang dinilai otomatis, menampilkan nilai, dan mencetak hasil untuk setiap peserta. Soal esai tidak diikutkan. Soal diacak di dalam tiap tingkat kesulitan, dari dasar hingga lanjut.</p>
            <div class="space-y-2 rounded-xl bg-slate-50 p-4 sm:col-span-2">
                @foreach(['active'=>'Aktifkan ujian','show_score'=>'Tampilkan nilai ke siswa','require_number'=>'Wajibkan nomor absen','shuffle_questions'=>'Acak urutan soal untuk setiap murid'] as $field=>$label)
                    <input type="hidden" name="{{ $field }}" value="0">
                    <label class="flex items-center gap-2 text-sm" x-show="mode !== 'game' || !@js(in_array($field,['show_score','require_number','shuffle_questions']))"><input :disabled="mode === 'game' && @js(in_array($field,['show_score','require_number','shuffle_questions']))" type="checkbox" class="size-4 accent-brand-600" name="{{ $field }}" value="1" @checked(old($field,$exam->$field))> {{ $label }}</label>
                @endforeach
            </div>
            <div class="sm:col-span-2"><button class="btn">Simpan ujian</button></div>
        </form>
    </section>
    @if($exam->exists)
    <div class="space-y-5">
        <section class="card p-5 sm:p-6">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-bold">Impor soal dari Excel</h2>
                <a class="btn-light" href="{{ route('questions.template') }}"><x-icon name="download" class="size-4" /> Unduh template</a>
            </div>
            <form method="POST" enctype="multipart/form-data" action="{{ route('questions.import',$exam) }}" class="space-y-3">
                @csrf
                <label class="label">File .xlsx<input class="field" type="file" name="spreadsheet" accept=".xlsx" required></label>
                <p class="text-sm text-slate-600">Isi sheet Soal pada template. Maksimum 500 soal per unggahan. Opsional, tambahkan kolom I berjudul Kesulitan (Dasar, Menengah, Lanjut).</p>
                <button class="btn">Impor soal</button>
            </form>
        </section>
        <section class="card p-5 sm:p-6" id="soal">
            <h2 class="mb-4 text-lg font-bold">Soal ujian <span class="ml-1 text-sm font-medium text-slate-500">@if($exam->isGame())({{ $exam->questions->where('active',true)->where('type','!=','essay')->count() }} aktif / {{ $exam->questions->count() }} total)@else({{ $exam->questions->count() }})@endif</span></h2>
            <div class="divide-y divide-slate-100 border-b border-slate-100">
                @forelse(($exam->isGame() ? $exam->questions->sortByDesc('active') : $exam->questions) as $q)
                    <div class="flex items-start justify-between gap-3 py-3">
                        <div class="min-w-0"><p class="truncate text-sm font-semibold">{{ $q->position }}. {{ $q->prompt }}</p><p class="mt-1 text-xs text-slate-500">{{ \App\Models\Question::TYPES[$q->type] }} · {{ $q->weight }} poin @if($exam->isGame()) · {{ \App\Models\Question::DIFFICULTIES[$q->difficulty] }} @endif @unless($q->active) · Nonaktif @endunless</p></div>
                        <a class="btn-light shrink-0" href="{{ route('exams.show',[$exam,'soal'=>$q->id]) }}#soal-form">Edit</a>
                    </div>
                @empty
                    <p class="pb-4 text-sm text-slate-500">Belum ada soal.</p>
                @endforelse
            </div>
            @php
                $editing = $editing ?? null;
                $type = old('type',$editing?->type ?? 'choice');
                $key = $editing ? (in_array($editing->type,['choice','multiple','boolean']) ? implode(', ',array_map(fn($index)=>$index+1,$editing->answer_key)) : implode("\n",$editing->answer_key)) : '';
            @endphp
            <div id="soal-form" class="mt-5">
                <div class="mb-4 flex items-center justify-between gap-2"><h3 class="font-bold">{{ $editing ? 'Edit soal' : 'Tambah soal' }}</h3>@if($editing)<a class="text-sm font-semibold text-brand-700" href="{{ route('exams.show',$exam) }}#soal-form">Tambah soal baru</a>@endif</div>
                <form x-data="{type: @js($type)}" method="POST" action="{{ $editing ? route('questions.update',[$exam,$editing]) : route('questions.store',$exam) }}" class="space-y-4">
                    @csrf
                    @if($editing) @method('PUT') @endif
                    <label class="label">Jenis<select class="field" name="type" x-model="type">@foreach(\App\Models\Question::TYPES as $code=>$label)<option value="{{ $code }}" @selected($type===$code)>{{ $label }}</option>@endforeach</select></label>
                    @if($exam->isGame())
                        <label class="label">Tingkat kesulitan<select class="field" name="difficulty">
                            @foreach(\App\Models\Question::DIFFICULTIES as $code=>$label)
                                <option value="{{ $code }}" @selected(old('difficulty',$editing?->difficulty ?? 'basic') === $code)>{{ $label }}</option>
                            @endforeach
                        </select></label>
                    @endif
                    <label class="label">Pertanyaan<textarea class="field" name="prompt" rows="3" required>{{ old('prompt',$editing?->prompt) }}</textarea></label>
                    <label class="label" x-show="type === 'choice' || type === 'multiple'">Pilihan jawaban <span class="font-normal text-slate-500">(satu pilihan per baris)</span><textarea class="field" name="options" rows="3">{{ old('options',$editing?->options->pluck('label')->implode("\n")) }}</textarea></label>
                    <label class="label" x-show="type !== 'essay'">Kunci jawaban<textarea class="field" name="key" rows="2">{{ old('key',$key) }}</textarea><span class="mt-1 block text-xs font-normal text-slate-500" x-text="({choice:'Nomor pilihan, mulai dari 1.', multiple:'Nomor pilihan dipisahkan koma, misalnya 1, 3.', boolean:'1 untuk Benar, 2 untuk Salah.', short:'Satu jawaban yang diterima per baris.'})[type]"></span></label>
                    <p x-show="type === 'essay'" class="text-sm text-slate-600">Jawaban esai tersimpan untuk penilaian manual.</p>
                    <label class="label">Pembahasan<textarea class="field" name="explanation" rows="3">{{ old('explanation',$editing?->explanation) }}</textarea></label>
                    <label class="label">Materi referensi <span class="font-normal text-slate-500">(opsional)</span><textarea class="field" name="reference_material" rows="2">{{ old('reference_material',$editing?->reference_material) }}</textarea></label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="label">Bobot poin<input class="field" name="weight" type="number" min="1" max="1000" value="{{ old('weight',$editing?->weight ?? 10) }}" required></label>
                        <label class="label">Urutan<input class="field" name="position" type="number" min="1" max="10000" value="{{ old('position',$editing?->position ?? (($exam->questions->max('position') ?? 0) + 1)) }}" required></label>
                    </div>
                    <input type="hidden" name="active" value="0">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="size-4 accent-brand-600" name="active" value="1" @checked(old('active',$editing?->active ?? true))> Soal aktif</label>
                    <button class="btn">Simpan soal</button>
                </form>
                @if($editing)
                    <form x-data method="POST" action="{{ route('questions.destroy',[$exam,$editing]) }}" @submit="if (!confirm('Hapus soal ini?')) $event.preventDefault()" class="mt-3">@csrf @method('DELETE') <button class="text-sm font-semibold text-red-700">Hapus soal</button></form>
                @endif
            </div>
        </section>
        <form x-data method="POST" action="{{ route('exams.destroy',$exam) }}" @submit="if (!confirm('Hapus ujian beserta semua hasil peserta?')) $event.preventDefault()">@csrf @method('DELETE') <button class="btn-light text-red-700">Hapus ujian</button></form>
    </div>
    @endif
</div>
@endsection
