@extends('layout')
@section('title', 'Detail peserta')
@section('crumb', 'Detail peserta')
@section('content')
<a class="mb-4 inline-flex items-center gap-2 text-sm font-medium text-slate-600 hover:text-brand-700" href="{{ route('exams.monitor',$exam) }}"><x-icon name="back" class="size-4" /> Monitor ujian</a>
<h1 class="text-3xl font-bold tracking-tight">{{ $attempt->name }}</h1>
<p class="mt-2 text-sm text-slate-600">{{ $attempt->class_name }} @if($attempt->origin) · {{ $attempt->origin }} @endif @if($attempt->number) · Absen {{ $attempt->number }} @endif · {{ \App\Models\ExamAttempt::LABELS[$attempt->status] }}</p>
<div class="my-6 grid grid-cols-2 gap-3 md:grid-cols-4">
    @foreach(['Poin'=>$attempt->points.' / '.$attempt->max_points,'Nilai'=>$attempt->score ?? '—','Benar'=>$answers->whereStrict('correct', true)->count(),'Salah'=>$answers->whereStrict('correct', false)->count(),'Kosong'=>count($attempt->snapshot)-$attempt->answered,'Mulai'=>$attempt->started_at->format('d/m H:i:s'),'Submit'=>$attempt->submitted_at?->format('d/m H:i:s') ?? '—','Durasi'=>gmdate('H:i:s',$attempt->durationSeconds())] as $label=>$value)
        <div class="card p-4"><p class="text-sm text-slate-600">{{ $label }}</p><p class="mt-1 text-lg font-bold">{{ $value }}</p></div>
    @endforeach
</div>
<div class="space-y-3">
    @foreach($attempt->snapshot as $index=>$q)
        @php
            $answer = $answers[$q['id']] ?? null;
            $value = $answer?->value;
            $response = in_array($q['type'], ['choice','multiple','boolean']) && $answer
                ? implode(', ', array_map(fn($choice) => $q['options'][$choice], (array) $value)) : $value;
        @endphp
        <article class="card p-5">
            <div class="flex justify-between gap-4"><h2 class="font-semibold">{{ $index+1 }}. {{ $q['prompt'] }}</h2><span class="badge">{{ $answer?->points ?? 0 }} / {{ $q['weight'] }} poin</span></div>
            <p class="mt-2 whitespace-pre-wrap break-words text-sm text-slate-600">{{ $response ?? 'Kosong' }}</p>
            @if($answer)
                <p class="mt-2 text-sm font-semibold">{{ $answer->correct === null ? 'Menunggu penilaian manual' : ($answer->correct ? 'Benar' : 'Salah') }}</p>
                @if($q['type']==='essay' && $attempt->status!=='working')
                    <form method="POST" action="{{ route('exams.grade',[$exam,$attempt,$q['id']]) }}" class="mt-3 flex flex-wrap items-end gap-3">
                        @csrf @method('PUT')
                        <label class="label">Poin esai<input class="field w-24!" type="number" name="points" min="0" max="{{ $q['weight'] }}" value="{{ $answer->points }}" required></label>
                        <button class="btn-light">Simpan poin</button>
                    </form>
                @endif
            @endif
        </article>
    @endforeach
</div>
<x-errors />
@endsection
