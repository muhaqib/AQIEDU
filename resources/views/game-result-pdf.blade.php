<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Hasil Kuis AQIEDU</title>
    <style>
        @page { margin: 0; }
        body { margin: 0; }
        @font-face {
            font-family: Amiri;
            font-weight: 400;
            src: url("file://{{ resource_path('fonts/Amiri-Regular.ttf') }}") format("truetype");
        }
        @font-face {
            font-family: Amiri;
            font-weight: 700;
            src: url("file://{{ resource_path('fonts/Amiri-Bold.ttf') }}") format("truetype");
        }
        {!! file_get_contents(resource_path('css/game-receipt.css')) !!}

    </style>
</head>
<body>
    <x-game-print-receipt :exam="$exam" :attempt="$attempt" :logo="$logo" :reference="$reference" :arabic-text="$arabicText"/>
</body>
</html>
