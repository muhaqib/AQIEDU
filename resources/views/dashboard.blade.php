@extends('layout')
@section('title', 'Ringkasan')
@section('content')
<div class="mb-7 flex flex-wrap items-end justify-between gap-4">
    <div><h1 class="text-3xl font-bold tracking-tight">Ringkasan ujian</h1><p class="mt-2 text-sm text-slate-500">Kelola jadwal, soal, dan hasil ujian Anda.</p></div>
    <a class="btn" href="{{ route('exams.create') }}"><x-icon name="plus" class="size-4" /> Buat ujian</a>
</div>
<div class="grid gap-4 sm:grid-cols-3">
    @foreach([['file','Total ujian',$total],['activity','Sedang berlangsung',$active],['users','Total peserta',$participants]] as [$icon,$label,$value])
        <div class="card flex items-center gap-4 p-5"><span class="icon-tile"><x-icon :name="$icon" /></span><div><p class="text-sm font-medium text-slate-600">{{ $label }}</p><p class="mt-0.5 text-2xl font-bold tabular-nums">{{ $value }}</p></div></div>
    @endforeach
</div>
<section id="daftar-ujian" class="card mt-7 overflow-hidden">
    <div class="flex items-center justify-between gap-3 px-6 py-5"><h2 class="text-lg font-bold">Daftar ujian</h2><span class="text-sm text-slate-500">{{ $exams->total() }} ujian</span></div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="table-head"><tr><th>Ujian</th><th>Jadwal mulai</th><th>Soal</th><th>Peserta</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($exams as $exam)
                <tr class="table-row">
                    <td><a class="font-semibold text-slate-900 hover:text-brand-700" href="{{ route('exams.show',$exam) }}">{{ $exam->title }}</a><p class="mt-1 text-xs text-slate-500">{{ $exam->subject }}</p></td>
                    <td class="whitespace-nowrap text-slate-600">{{ $exam->starts_at->format('d/m/Y, H:i') }}</td><td>{{ $exam->isGame() ? $exam->game_questions_count : $exam->questions_count }} @if($exam->isGame())<span class="text-xs text-slate-500">aktif</span>@endif</td><td>{{ $exam->attempts_count }}</td>
                    <td><span @class(['badge','badge-live'=>$exam->status()==='Berlangsung','badge-working'=>$exam->status()==='Terjadwal'])>{{ $exam->status() }}</span></td>
                    <td><div class="flex flex-wrap gap-2"><a class="btn-light" href="{{ route('exams.show',$exam) }}">Kelola</a><a class="btn-light" href="{{ route('exams.monitor',$exam) }}">Pantau</a></div></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-6 py-12 text-center text-slate-500">Belum ada ujian.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($exams->hasPages())<div class="border-t border-slate-200 p-5">{{ $exams->links() }}</div>@endif
</section>
@endsection
