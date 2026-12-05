@extends('layout')
@section('title', 'Edit profil')
@section('crumb', 'Edit profil')
@section('content')
<section class="card max-w-xl p-6 sm:p-8">
    <h1 class="mb-5 text-2xl font-bold tracking-tight">Edit profil</h1>
    <x-errors />
    <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
        @csrf
        @method('PUT')
        <label class="label">Nama lengkap<input class="field" name="name" value="{{ old('name', $teacher->name) }}" maxlength="255" autocomplete="name" required></label>
        <label class="label">Email untuk masuk<input class="field" name="email" type="email" value="{{ old('email', $teacher->email) }}" maxlength="254" autocomplete="email" required></label>
        <button class="btn">Simpan profil</button>
    </form>
</section>
@endsection
