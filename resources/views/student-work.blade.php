@extends('layout')
@section('title', $exam->title)
@section('public-header')
<span class="truncate text-sm font-semibold text-slate-600">{{ $attempt->name }}</span>
@endsection
@section('content')
@php
    $config = [
        'questions' => $questions, 'answers' => (object) $answers, 'attempt' => $attempt->id,
        'serverNow' => now()->getTimestampMs(), 'deadline' => $attempt->deadline->getTimestampMs(),
        'saveUrl' => route('student.save',$exam->token), 'submitUrl' => route('student.submit',$exam->token),
        'workUrl' => route('student.work',$exam->token),
        'game' => $exam->isGame(), 'learning' => $exam->isLearning(), 'feedback' => (object) $feedback,
        'points' => $exam->isLearning() ? (int) $attempt->points : 0,
        'correct' => $exam->isLearning() ? $attempt->answers->whereStrict('correct',true)->count() : 0,
    ];
@endphp
<div @if($exam->isGame()) data-game-page @endif x-data="examSession(@js($config))" x-cloak @class(['mx-auto px-5 py-7 sm:py-10','max-w-3xl game-session'=>$exam->isGame(),'max-w-6xl'=>!$exam->isGame()])>
    <div @class(['mb-6 flex flex-wrap items-center justify-between gap-3','sticky top-0 z-20 rounded-b-xl border border-slate-200 bg-white/95 p-3 shadow-sm backdrop-blur sm:top-2 sm:rounded-xl sm:p-4'=>$exam->isLearning() || $exam->isGame()])>
        <div><p class="text-sm font-medium text-slate-500">{{ $exam->isGame() ? 'Game kuis Arab' : $exam->subject }}</p><h1 class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">{{ $exam->title }}</h1></div>
        @if($exam->isLearning())
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                <span class="font-semibold">{{ $attempt->name }}</span>
                <span class="badge badge-working font-bold" :class="{'animate-pulse':pointFlash}" x-text="points+' poin'"></span>
                <span x-text="correct+' benar'"></span>
                <span x-text="graded+' / '+questions.length+' dikerjakan'"></span>
                <span aria-live="polite" class="font-bold text-emerald-700" x-show="pointFlash" x-text="pointFlash"></span>
            </div>
        @endif
        <div class="flex items-center gap-2 rounded-xl border border-brand-100 bg-brand-50 px-4 py-2 text-lg font-bold text-brand-700 tabular-nums" :class="{'border-red-200 bg-red-50 text-red-700!': seconds<60}">
            <x-icon name="clock" /><span aria-label="Sisa waktu" x-text="timer"></span>
        </div>
    </div>
    <div @class(['grid items-start gap-5','lg:grid-cols-[minmax(0,1fr)_280px]'=>!$exam->isGame()])>
        <section class="card p-5 sm:p-7">
            @if($exam->isGame())
                <div class="bar mb-6 h-2.5"><span :style="{width: (answered/questions.length*100)+'%'}"></span></div>
            @endif
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <span class="badge badge-working" x-text="'Soal ' + (questionIndex+1) + ' dari ' + questions.length"></span>
                @unless($exam->isGame())<button type="button" class="btn-light" :class="{'bg-amber-50 text-amber-900': flags[current.id]}" @click="toggleFlag" :aria-pressed="Boolean(flags[current.id])"><x-icon name="flag" class="size-4"/> Tandai ragu-ragu</button>@endunless
            </div>
            <h2 @class(['mb-5 whitespace-pre-wrap wrap-break-word font-semibold','game-arabic text-4xl leading-[1.8] text-center'=>$exam->isGame(),'text-xl'=>!$exam->isGame()]) dir="{{ $exam->isGame() ? 'auto' : 'ltr' }}" x-text="current.prompt"></h2>
            <fieldset :disabled="seconds===0 || submitting || Boolean(currentFeedback) || (learning && Boolean(pending[current.id]))" class="space-y-2.5">
                <legend class="sr-only">Jawaban</legend>
                <template x-if="['choice','multiple','boolean'].includes(current.type)">
                    <div class="space-y-2.5">
                        <p x-show="current.type==='multiple'" class="text-sm text-slate-600">Pilih semua jawaban yang benar.</p>
                        <template x-for="(option,optionIndex) in current.options" :key="current.id+'-'+optionIndex">
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3.5 text-sm hover:border-brand-500" :class="optionClass(optionIndex)">
                                <input class="mt-0.5 size-4 shrink-0 accent-brand-600" :type="current.type==='multiple' ? 'checkbox' : 'radio'" name="choice" :checked="selected(optionIndex)" @change="select(optionIndex)">
                                <span @class(['wrap-break-word flex-1','game-arabic text-3xl leading-relaxed'=>$exam->isGame()]) dir="{{ $exam->isGame() ? 'auto' : 'ltr' }}" x-text="option"></span>
                                <span class="ml-auto font-bold" x-show="currentFeedback && (isCorrectOption(optionIndex) || selected(optionIndex))" :aria-label="isCorrectOption(optionIndex) ? 'Pilihan benar' : 'Pilihan salah'" x-text="isCorrectOption(optionIndex) ? '✓' : '✕'"></span>
                            </label>
                        </template>
                        <button type="button" class="text-sm font-semibold text-brand-700" x-show="!learning && hasAnswer(current.id)" @click="setAnswer(null)">Hapus jawaban</button>
                    </div>
                </template>
                <template x-if="current.type==='short' || current.type==='essay'">
                    <textarea @class(['field','game-arabic text-3xl! leading-relaxed'=>$exam->isGame()]) dir="{{ $exam->isGame() ? 'auto' : 'ltr' }}" :rows="current.type==='essay' ? 7 : 3" maxlength="4000" aria-label="Jawaban Anda" placeholder="Ketik jawaban Anda" :value="textValue" @input="inputText($event.target.value)" @change="if (!learning) flush()"></textarea>
                </template>
                <button type="button" class="btn mt-3" x-show="learning && ['multiple','short','essay'].includes(current.type) && !currentFeedback" :disabled="!hasDraft" @click="sendDraft">Periksa jawaban</button>
            </fieldset>
            <template x-if="currentFeedback">
                <div class="mt-5 rounded-xl border p-4 text-sm" :class="currentFeedback.correct === null ? 'border-slate-200 bg-slate-50' : currentFeedback.correct ? 'border-emerald-200 bg-emerald-50' : 'border-red-200 bg-red-50'" aria-live="polite">
                    <p class="font-bold" x-text="currentFeedback.correct === null ? 'Jawaban tersimpan untuk penilaian guru.' : currentFeedback.correct ? '✓ Jawaban benar!' : '✕ Jawaban kurang tepat.'"></p>
                    <p class="mt-2" x-show="currentFeedback.correct === false && currentFeedback.correct_text" x-text="'Jawaban yang diterima: '+currentFeedback.correct_text"></p>
                    <p class="mt-2 whitespace-pre-wrap break-words" x-show="currentFeedback.explanation" x-text="currentFeedback.explanation"></p>
                    <p class="mt-2 whitespace-pre-wrap break-words text-slate-600" x-show="currentFeedback.reference" x-text="'Referensi: '+currentFeedback.reference"></p>
                </div>
            </template>
            <p class="mt-4 text-sm text-slate-600" aria-live="polite" x-text="saveStatus"></p>
            <div class="mt-6 flex items-center justify-between gap-3 border-t border-slate-200 pt-5">
                <button type="button" class="btn-light disabled:opacity-40" :disabled="questionIndex===0" @click="go(questionIndex-1)"><x-icon name="back" class="size-4"/> Sebelumnya</button>
                @if($exam->isGame())
                    <button type="button" class="btn min-h-12" :disabled="submitting || seconds===0" @click="questionIndex===questions.length-1 ? submit() : go(questionIndex+1)" x-text="questionIndex===questions.length-1 ? 'Lihat nilai' : 'Berikutnya'"></button>
                @else
                    <button type="button" class="btn disabled:opacity-40" :disabled="questionIndex===questions.length-1" @click="go(questionIndex+1)">Berikutnya <x-icon name="arrow" class="size-4"/></button>
                @endif
            </div>
        </section>
        @unless($exam->isGame())
        <aside class="card p-5">
            <h2 class="font-bold">Navigasi soal</h2>
            <p class="my-2 text-sm text-slate-600" x-text="answered+' dari '+questions.length+' dijawab'"></p>
            <div class="bar"><span :style="{width:(answered/questions.length*100)+'%'}"></span></div>
            <div class="my-5 grid grid-cols-6 gap-2 lg:grid-cols-5">
                <template x-for="(question,i) in questions" :key="question.id">
                    <button type="button" class="grid h-9 place-items-center rounded-lg border border-slate-200 text-sm font-semibold" :class="{'bg-brand-50 text-brand-700':hasAnswer(question.id),'border-brand-600 ring-1 ring-brand-600':questionIndex===i,'bg-amber-100 text-amber-900!':flags[question.id]}" :aria-current="questionIndex===i ? 'step' : null" @click="go(i)" x-text="i+1"></button>
                </template>
            </div>
            <button type="button" class="btn w-full" :disabled="submitting || seconds===0" @click="$refs.confirm.showModal()">Submit ujian</button>
            <a x-show="seconds===0" href="{{ route('student.work',$exam->token) }}" class="btn-light mt-2 w-full">Lihat hasil</a>
        </aside>
        @endunless
    </div>
    <dialog x-ref="confirm" class="fixed inset-0 m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl p-6 shadow-xl backdrop:bg-slate-950/40">
        <h2 class="text-lg font-bold">Akhiri ujian?</h2>
        <p class="my-4 text-sm text-slate-600" x-text="answered+' dari '+questions.length+' soal sudah dijawab. Jawaban dikunci setelah ujian disubmit.'"></p>
        <div class="flex justify-end gap-2"><button type="button" class="btn-light" @click="$refs.confirm.close()">Kembali</button><button type="button" class="btn" @click="$refs.confirm.close(); submit()">Ya, submit</button></div>
    </dialog>
</div>
<noscript><p class="p-6 text-center text-slate-700">Aktifkan JavaScript untuk mengerjakan ujian.</p></noscript>
@endsection
