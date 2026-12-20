@props(['exam', 'attempt', 'logo', 'reference', 'arabicText' => null])
@php
    $arabic = $arabicText ?? fn ($text) => $text;
    $direction = $arabicText ? 'ltr' : 'rtl';
    $score = rtrim(rtrim(number_format((float) $attempt->score, 2, ',', ''), '0'), ',');
    $predicate = $attempt->predicate();
    $lengths = array_map(fn ($value) => mb_strlen((string) $value), [
        $exam->title, $attempt->name, $attempt->class_name, $attempt->origin,
    ]);
    $compact = max($lengths) > 65 || array_sum($lengths) > 180;
@endphp
<article @class(['quiz-print-sheet','quiz-print-compact'=>$compact])>
    <div class="quiz-print-header">
        <div class="quiz-print-logos"><img src="{{ $logo }}" alt="Empat logo penyelenggara"></div>
        <header class="quiz-print-heading">
            <h1 class="quiz-print-arabic" dir="{{ $direction }}">{{ $arabic('معرض اللغة العربية') }}</h1>
            <p class="quiz-print-arabic institution" dir="{{ $direction }}">{{ $arabic('بمعهد منبع الحكمة') }}</p>
        </header>
    </div>
    <table class="quiz-print-main" role="presentation">
        <tr>
            <td class="quiz-print-information">
                <h2 @class(['quiz-print-title','quiz-print-arabic'=>preg_match('/\p{Arabic}/u',$exam->title)]) dir="auto">{{ $arabic($exam->title) }}</h2>
                <table class="quiz-print-details">
                    <tbody>
                        @foreach(['Nama'=>$attempt->name,'Kelas'=>$attempt->class_name,'Asal'=>$attempt->origin,'Soal dijawab'=>$attempt->answered.' / '.count($attempt->snapshot),'Tanggal'=>$attempt->submitted_at->format('d/m/Y H:i').' WIB'] as $label=>$value)
                            <tr><th scope="row">{{ $label }}</th><td @class(['quiz-print-arabic'=>preg_match('/\p{Arabic}/u',(string)$value)]) dir="{{ $arabicText ? 'ltr' : 'auto' }}">{{ $arabic((string) $value) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
                <section class="quiz-print-advice">
                    <h2>Nasihat untukmu</h2>
                    <p>{{ $attempt->encouragement() }}</p>
                </section>
            </td>
            <td class="quiz-print-score">
                <h2 class="quiz-print-arabic result-heading" dir="{{ $direction }}">{{ $arabic('نتيجة الاختبار') }}</h2>
                <div class="quiz-print-wreath">
                    <img src="{{ $reference }}" alt="">
                    <div class="quiz-print-score-content">
                        <p @class(['score-number', 'score-small'=>mb_strlen($score)>3])>{{ $score }}</p>
                        <p class="score-caption">dari 100</p>
                    </div>
                </div>
                <p class="quiz-print-predicate">Predikat&nbsp;: {{ $predicate['label'] }}</p>
                <p class="quiz-print-arabic predicate-arabic" dir="{{ $direction }}">{{ $arabic($predicate['arabic']) }}</p>
                @if($attempt->status === 'expired')<p class="score-caption">Waktu kuis habis</p>@endif
            </td>
        </tr>
    </table>
    <footer class="quiz-print-footer">AQIEDU &middot; Nomor hasil #{{ $attempt->id }}</footer>
    <div class="quiz-print-cutline" aria-hidden="true"></div>
</article>
