<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name') }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('aqiedu.jpeg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f6f8fc] font-sans text-slate-900 antialiased">
@if(auth()->check() && request()->is('guru*'))
    <div class="min-h-screen lg:grid lg:grid-cols-[240px_minmax(0,1fr)] print:block">
        <aside class="flex flex-col border-b border-slate-200 bg-white px-5 py-4 lg:sticky lg:top-0 lg:h-screen lg:border-r lg:border-b-0 lg:px-5 lg:py-7 print:hidden">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-2">
                <x-brand-logo class="size-10" />
                <span><span class="block text-lg font-bold leading-tight tracking-tight">{{ config('app.name') }}</span><span class="text-xs text-slate-500">Panel guru</span></span>
            </a>
            <nav class="mt-4 flex flex-wrap gap-2 lg:mt-10 lg:flex-col">
                <a href="{{ route('dashboard') }}" @class(['nav', 'nav-current'=> request()->routeIs('dashboard')])><x-icon name="grid" /> Ringkasan</a>
                <a href="{{ route('dashboard') }}#daftar-ujian" @class(['nav', 'nav-current'=> request()->routeIs('exams.*')])><x-icon name="file" /> Daftar ujian</a>
                <a href="{{ route('profile.edit') }}" @class(['nav', 'nav-current'=> request()->routeIs('profile.*')])><x-icon name="users" /> Edit profil</a>
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="mt-auto hidden lg:block">
                @csrf
                <div class="mb-3 flex items-center gap-2.5 border-t border-slate-200 pt-4">
                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-brand-100 text-sm font-bold text-brand-700">{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}</span>
                    <span class="truncate text-sm font-semibold">{{ auth()->user()->name }}</span>
                </div>
                <button class="nav w-full"><x-icon name="logout" /> Keluar</button>
            </form>
        </aside>
        <div class="min-w-0">
            <header class="flex min-h-16 items-center justify-between border-b border-slate-200 bg-white px-5 sm:px-8 print:hidden">
                <div class="flex items-center gap-2 text-sm text-slate-500"><span>Panel guru</span><x-icon name="chevron" class="size-3" /><strong class="font-semibold text-slate-800">@yield('crumb', 'Ringkasan')</strong></div>
                <div class="hidden text-xs font-medium text-slate-500 lg:block">{{ now()->translatedFormat('d M Y') }}</div>
                <form method="POST" action="{{ route('logout') }}" class="lg:hidden">@csrf <button class="btn-light">Keluar</button></form>
            </header>
            <main class="mx-auto max-w-[1440px] px-5 py-7 sm:px-8 sm:py-9">@yield('content')</main>
        </div>
    </div>
@else
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex min-h-16 max-w-6xl items-center justify-between gap-3 px-5">
            <div class="flex items-center gap-2.5 text-lg font-bold tracking-tight"><x-brand-logo class="size-9" /> {{ config('app.name') }}</div>
            @yield('public-header')
        </div>
    </header>
    <main>@yield('content')</main>
@endif
@if(session('notice'))
    <div x-data="{open:true}" x-init="setTimeout(() => open=false, 4500)" x-show="open" role="status" class="fixed right-4 bottom-4 z-50 flex items-center gap-2 rounded-xl border border-emerald-200 bg-white px-4 py-3 text-sm font-semibold text-emerald-800 shadow-lg"><x-icon name="check" /> {{ session('notice') }}</div>
@endif
</body>
</html>
