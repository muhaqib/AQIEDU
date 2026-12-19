@extends('layout')
@section('title', 'Hasil kuis')
@section('content')
<style media="print">@page { size: A4 portrait; margin: 0; }</style>
<div data-game-page x-data="gameReceipt" class="game-result mx-auto max-w-lg px-5 py-10 sm:py-16">
    <section class="card relative overflow-hidden p-7 text-center sm:p-9 print:hidden">
        <button type="button" class="absolute right-3 top-3 grid size-7 place-items-center rounded-full text-lg leading-none text-slate-500 hover:bg-slate-100 print:hidden" aria-label="Peserta berikutnya" @click="$refs.next.requestSubmit()">&times;</button>
        <div class="flex items-center justify-center gap-2"><x-brand-logo class="size-9" /><span class="font-bold" >AQIEDU</span></div>
        <p class="mt-4 text-sm font-semibold text-slate-500">{{ $exam->title }}</p>
        <span class="mx-auto mt-6 grid size-16 place-items-center rounded-full bg-emerald-50 text-emerald-700 print:hidden"><x-icon name="check" class="size-8"/></span>
        <h1 class="mt-4 text-2xl font-bold">Selamat!</h1>
        @if($attempt->status === 'expired')<p class="mt-1 text-sm text-amber-700">Waktu kuis habis.</p>@endif
        <p class="mt-3 text-slate-600">Anda mendapatkan nilai</p>
        <div class="my-3 text-6xl font-bold tracking-tight text-brand-700 tabular-nums">{{ rtrim(rtrim(number_format((float) $attempt->score, 2, ',', ''), '0'), ',') }}</div>
        <p class="text-sm text-slate-500">dari 100</p>
        <p class="mt-2 font-semibold text-brand-700">{{ $attempt->predicate()['label'] }} <span class="game-arabic text-xl" dir="rtl">{{ $attempt->predicate()['arabic'] }}</span></p>
        <dl class="mt-6 space-y-2 border-y border-slate-200 py-4 text-left text-sm">
            @foreach(['Nama'=>$attempt->name,'Kelas'=>$attempt->class_name,'Asal'=>$attempt->origin,'Soal dijawab'=>$attempt->answered.' / '.count($attempt->snapshot),'Tanggal'=>$attempt->submitted_at->format('d/m/Y H:i')] as $label=>$value)
                <div class="grid grid-cols-[90px_minmax(0,1fr)] gap-3"><dt class="text-red-600">{{ $label }}</dt><dd class="break-words font-semibold">{{ $value }}</dd></div>
            @endforeach
        </dl>
        <div class="mt-4 rounded-xl bg-brand-50 px-4 py-3 text-sm leading-relaxed text-slate-700 print:border print:border-slate-300 print:bg-white">
            <h2 class="mb-1 font-bold text-brand-700">Nasihat untukmu</h2>
            <p>{{ $attempt->encouragement() }}</p>
        </div>
        <p class="mt-3 text-xs text-slate-500">Nomor hasil #{{ $attempt->id }}</p>
    </section>
    <div class="hidden print:block">
        <x-game-print-receipt :exam="$exam" :attempt="$attempt" :logo="asset('images/game-print-logos.png')" :reference="asset('images/game-print-wreath.png')" />
    </div>
    <form x-ref="next" method="POST" action="{{ route('student.next', $exam->token) }}" class="mt-5 space-y-3 print:hidden">
        @csrf
        <input type="hidden" name="attempt" value="{{ $attempt->id }}">
        <div class="flex items-stretch gap-2">
            <button type="button" class="btn min-h-12 min-w-0 flex-1 text-base" @click="printAndNext()">Selesai &amp; cetak hasil</button>
            <a class="btn-light size-12 shrink-0 px-0" href="{{ route('student.pdf', [$exam->token, $attempt->id]) }}" download="hasil-kuis-{{ $attempt->id }}.pdf" aria-label="Unduh PDF" title="Unduh PDF">
                <x-icon name="download" class="size-5" />
            </a>
        </div>
        <p class="text-center text-xs text-slate-500">Setelah dialog cetak ditutup, formulir peserta berikutnya akan ditampilkan.</p>
    </form>
</div>
@endsection
