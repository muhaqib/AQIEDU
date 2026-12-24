@extends('layout')
@section('title', 'Hasil kuis')
@section('content')
<style media="print">@page { size: A4 portrait; margin: 0; }</style>
<div data-game-page x-data="gameReceipt(@js($attempt->id))" class="game-result mx-auto flex min-h-[calc(100svh-4rem)] max-w-lg flex-col justify-center gap-3 px-4 py-4 sm:px-5 sm:py-6">
    <section data-screen-result class="card relative overflow-hidden px-5 py-5 text-center sm:p-7 print:hidden">
        <button type="button" class="absolute right-3 top-3 grid size-7 place-items-center rounded-full text-lg leading-none text-slate-500 hover:bg-slate-100 print:hidden" aria-label="Peserta berikutnya" @click="$refs.next.requestSubmit()">&times;</button>
        <div class="flex items-center justify-center gap-2"><x-brand-logo class="size-8" /><span class="font-bold">AQIEDU</span></div>
        <p class="mt-2 text-xs font-semibold text-slate-500">{{ $exam->title }}</p>
        <span class="mx-auto mt-3 grid size-11 place-items-center rounded-full bg-emerald-50 text-emerald-700 print:hidden"><x-icon name="check" class="size-6"/></span>
        <h1 class="mt-2 text-2xl font-bold">Selamat!</h1>
        @if($attempt->status === 'expired')<p class="mt-1 text-sm text-amber-700">Waktu kuis habis.</p>@endif
        <p class="mt-2 text-sm text-slate-600">Nilai kamu</p>
        <div class="my-1 text-5xl font-bold tracking-tight text-brand-700 tabular-nums">{{ rtrim(rtrim(number_format((float) $attempt->score, 2, ',', ''), '0'), ',') }}</div>
        <p class="text-xs text-slate-500">dari 100</p>
        <p class="mt-2 font-semibold text-brand-700">{{ $attempt->predicate()['label'] }} <span class="game-arabic text-xl" dir="rtl">{{ $attempt->predicate()['arabic'] }}</span></p>
    </section>
    <div class="hidden print:block">
        <x-game-print-receipt :exam="$exam" :attempt="$attempt" :logo="asset('images/game-print-logos.png')" :reference="asset('images/game-print-wreath.png')" />
    </div>
    <form x-ref="next" method="POST" action="{{ route('student.next', $exam->token) }}" class="print:hidden">
        @csrf
        <input type="hidden" name="attempt" value="{{ $attempt->id }}">
        <div class="flex items-stretch gap-2">
            <button type="button" class="btn min-h-12 min-w-0 flex-1 text-base" @click="printAndNext()">Selesai &amp; cetak hasil</button>
            <a class="btn-light size-12 shrink-0 px-0" href="{{ route('student.pdf', [$exam->token, $attempt->id]) }}" download="hasil-kuis-{{ $attempt->id }}.pdf" aria-label="Unduh PDF" title="Unduh PDF">
                <x-icon name="download" class="size-5" />
            </a>
        </div>
    </form>
</div>
@endsection
