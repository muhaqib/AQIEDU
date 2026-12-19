@extends('layout')
@section('title', 'Monitor ujian')
@section('crumb', 'Monitor ujian')
@section('content')
<a class="mb-4 inline-flex items-center gap-2 text-sm font-medium text-slate-600 hover:text-brand-700" href="{{ route('exams.show',$exam) }}"><x-icon name="back" class="size-4" /> Pengaturan ujian</a>
<div x-data="monitor(@js($stats), @js($rows), @js(request()->fullUrl()), @js($leaderboard), @js($exam->isLearning() ? 3000 : 8000))">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div><h1 class="text-3xl font-bold tracking-tight">{{ $exam->title }}</h1><p class="mt-2 text-sm text-slate-500">{{ $exam->subject }} · {{ $exam->duration }} menit</p></div>
        <a class="btn" href="{{ route('exams.export',$exam) }}"><x-icon name="download" class="size-4" /> Unduh CSV</a>
    </div>
    @if($exam->isLearning())
        <section class="card mb-6 overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 px-6 py-5">
                <h2 class="text-lg font-bold">Peringkat siswa</h2>
                <span class="badge badge-live" x-text="label">Diperbarui setiap 3 detik</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="table-head"><tr><th>Peringkat</th><th>Siswa</th><th>Kelas</th><th>Poin</th><th>Benar</th><th>Progres</th><th>Status</th></tr></thead>
                    <tbody x-cloak>
                        <template x-for="row in leaderboard" :key="row.id">
                            <tr class="table-row transition-colors" :class="{'bg-emerald-50': rising[row.id]}" :data-rank-id="row.id">
                                <td class="whitespace-nowrap"><span class="mr-1" aria-hidden="true" x-text="['🥇','🥈','🥉'][row.rank-1] ?? ''"></span><span class="font-semibold" x-text="row.rank"></span></td>
                                <td><a class="font-semibold text-brand-700 hover:underline" :href="row.url" x-text="row.name"></a></td>
                                <td x-text="row.class"></td>
                                <td><span class="badge badge-working tabular-nums" x-text="row.points"></span></td>
                                <td x-text="row.correct"></td>
                                <td><div class="min-w-20"><div class="mb-1 text-xs" x-text="row.answered+' / '+row.total"></div><div class="bar"><span :style="{width:(row.answered / row.total * 100)+'%'}"></span></div></div></td>
                                <td><span class="badge" :class="{'badge-working':row.code==='working','badge-live':row.code==='submitted','badge-expired':row.code==='expired'}" x-text="row.status"></span></td>
                            </tr>
                        </template>
                        <tr x-show="leaderboard.length===0"><td colspan="7" class="p-6 text-center text-slate-500">Belum ada peserta.</td></tr>
                    </tbody>
                </table>
            </div>
            @if($ranking->hasPages())<div class="border-t border-slate-200 p-5">{{ $ranking->links() }}</div>@endif
        </section>
    @endif
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach($stats as $label=>$value)
            <div class="card p-4"><p class="text-sm text-slate-600">{{ $label }}</p><p class="mt-1 text-2xl font-bold tabular-nums" x-text="stats[@js($label)]">{{ $value }}</p></div>
        @endforeach
    </div>
    <section class="card mt-6 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-5"><h2 class="text-lg font-bold">Peserta ujian</h2><span class="badge badge-live" x-text="label">Diperbarui setiap 8 detik</span></div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="table-head"><tr><th>Nama siswa</th><th>Kelas</th>@if($exam->isGame())<th>Asal</th>@endif<th>Status</th><th>Progress</th><th>Poin</th><th>Nilai</th><th>Mulai</th></tr></thead>
                <tbody x-cloak>
                    <template x-for="row in rows" :key="row.url">
                        <tr class="table-row">
                            <td><a class="font-semibold text-brand-700 hover:underline" :href="row.url" x-text="row.name"></a></td>
                            <td x-text="row.class"></td>
                            @if($exam->isGame())<td x-text="row.origin"></td>@endif
                            <td><span class="badge" :class="{'badge-live':row.code==='submitted','badge-working':row.code==='working','badge-expired':row.code==='expired'}" x-text="row.status"></span></td>
                            <td><div class="min-w-20"><div class="mb-1 text-xs" x-text="row.answered + ' / ' + row.total"></div><div class="bar"><span :style="{width: (row.answered / row.total * 100)+'%'}"></span></div></div></td>
                            <td class="whitespace-nowrap" x-text="row.points + ' / ' + row.max"></td>
                            <td x-text="row.score ?? '—'"></td><td x-text="row.time"></td>
                        </tr>
                    </template>
                    <tr x-show="rows.length===0"><td colspan="{{ $exam->isGame() ? 8 : 7 }}" class="p-6 text-center text-slate-500">Belum ada peserta.</td></tr>
                </tbody>
            </table>
        </div>
        @if($attempts->hasPages())<div class="border-t border-slate-200 p-5">{{ $attempts->links() }}</div>@endif
    </section>
</div>
<section class="card mt-6 overflow-hidden">
    <h2 class="px-6 py-5 text-lg font-bold">Analisis soal</h2>
    <div class="overflow-x-auto"><table class="w-full text-sm">
        <thead class="table-head"><tr><th>Soal</th><th>Jawaban benar</th><th>Jawaban salah</th></tr></thead>
        <tbody>@forelse($exam->questions as $q)<tr class="table-row"><td>{{ $q->position }}. {{ $q->prompt }}</td><td>{{ $analysis[$q->id]->correct ?? 0 }}</td><td>{{ $analysis[$q->id]->incorrect ?? 0 }}</td></tr>@empty<tr><td colspan="3" class="p-6 text-center text-slate-500">Belum ada soal.</td></tr>@endforelse</tbody>
    </table></div>
</section>
@endsection
