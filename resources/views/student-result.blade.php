@extends('layout')
@section('title', 'Hasil ujian')
@section('content')
@php($pending = collect($attempt->snapshot)->where('type','essay')->whereIn('id',$attempt->answers->whereNull('correct')->pluck('question_id'))->isNotEmpty())
<div class="mx-auto max-w-xl px-5 py-14">
    <section class="card p-8 text-center">
        <span class="mx-auto mb-5 grid size-14 place-items-center rounded-2xl bg-emerald-50 text-emerald-700"><x-icon name="check" class="size-7" /></span>
        <h1 class="text-2xl font-bold">{{ $attempt->status==='expired' ? 'Waktu ujian habis' : 'Ujian selesai' }}</h1>
        <p class="mt-2 text-sm text-slate-600">{{ $exam->title }} · {{ $attempt->name }}</p>
        <p class="mt-4 text-sm text-slate-600">{{ $attempt->answered }} dari {{ count($attempt->snapshot) }} soal dijawab.</p>
        @if($exam->show_score)
            <div class="mt-6 rounded-xl bg-brand-50 p-5 text-brand-700">
                <p class="text-sm font-semibold">{{ $pending ? 'Nilai sementara' : 'Nilai akhir' }}</p>
                <p class="mt-1 text-4xl font-bold">{{ number_format((float)$attempt->score,2,',','.') }}</p>
                <p class="mt-2 text-sm">{{ $attempt->points }} / {{ $attempt->max_points }} poin</p>
            </div>
        @endif
    </section>
    @if($exam->isLearning() && $feedback)
        <section class="card mt-5 p-6" @if($pendingReview) x-data="reviewRelease(@js(route('student.review',$exam->token)))" @endif>
            <h2 class="text-lg font-bold">Tinjauan jawaban</h2>
            @if($pendingReview)
                <p class="mt-2 text-sm text-slate-600">{{ $exam->explanation_release === 'closed' ? 'Pembahasan muncul saat sesi ditutup.' : 'Pembahasan muncul setelah semua peserta selesai.' }}</p>
            @endif
            <ol class="mt-4 space-y-4">
                @foreach($attempt->snapshot as $index=>$question)
                    @continue(!isset($feedback[$question['id']]))
                    @php($review = $feedback[$question['id']])
                    <li class="rounded-xl border border-slate-200 p-4 text-sm">
                        <p class="font-semibold">{{ $index+1 }}. {{ $question['prompt'] }}</p>
                        <p @class(['mt-1 font-semibold','text-emerald-700'=>$review['correct']===true,'text-red-700'=>$review['correct']===false])>{{ $review['correct'] === null ? 'Menunggu penilaian guru' : ($review['correct'] ? 'Benar' : 'Kurang tepat') }} · {{ $review['points'] }} poin</p>
                        @if($review['correct_options'])
                            <p class="mt-2">Jawaban benar: {{ implode(', ',array_map(fn($id)=>$question['options'][$id],$review['correct_options'])) }}</p>
                        @elseif($review['correct_text'])
                            <p class="mt-2">Jawaban yang diterima: {{ $review['correct_text'] }}</p>
                        @endif
                        @if($review['explanation'])<p class="mt-2 whitespace-pre-wrap break-words">{{ $review['explanation'] }}</p>@endif
                        @if($review['reference'])<p class="mt-2 whitespace-pre-wrap break-words text-slate-600">Referensi: {{ $review['reference'] }}</p>@endif
                    </li>
                @endforeach
            </ol>
        </section>
    @endif
</div>
@endsection
