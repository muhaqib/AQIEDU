<?php

use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

Route::redirect('/', '/guru');
Route::get('/login', fn () => view('login'))->middleware('guest')->name('login');
Route::post('/login', function (Request $request) {
    $credentials = $request->validate(['email' => 'required|email|max:254', 'password' => 'required|string|max:255']);
    if (! Auth::attempt($credentials)) {
        throw ValidationException::withMessages(['email' => 'Email atau kata sandi keliru.']);
    }
    $request->session()->regenerate();

    return redirect()->intended(route('dashboard'));
})->middleware(['guest', 'throttle:8,1']);
Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

Route::middleware('auth')->prefix('guru')->group(function () {
    Route::get('/', [TeacherController::class, 'dashboard'])->name('dashboard');
    Route::get('/profil', [TeacherController::class, 'editProfile'])->name('profile.edit');
    Route::put('/profil', [TeacherController::class, 'updateProfile'])->name('profile.update');
    Route::get('/ujian/buat', [TeacherController::class, 'create'])->name('exams.create');
    Route::post('/ujian', [TeacherController::class, 'store'])->name('exams.store');
    Route::get('/ujian/template-soal.xlsx', [TeacherController::class, 'template'])->name('questions.template');
    Route::post('/ujian/{exam}/soal/impor', [TeacherController::class, 'importQuestions'])->middleware('throttle:12,1')->name('questions.import');
    Route::match(['get', 'post'], '/ujian/{exam}/bagikan', [TeacherController::class, 'share'])->middleware('throttle:20,1')->name('exams.share');
    Route::get('/ujian/{exam}', [TeacherController::class, 'show'])->name('exams.show');
    Route::put('/ujian/{exam}', [TeacherController::class, 'update'])->name('exams.update');
    Route::delete('/ujian/{exam}', [TeacherController::class, 'destroy'])->name('exams.destroy');
    Route::post('/ujian/{exam}/soal', [TeacherController::class, 'question'])->name('questions.store');
    Route::put('/ujian/{exam}/soal/{question}', [TeacherController::class, 'question'])->name('questions.update');
    Route::delete('/ujian/{exam}/soal/{question}', [TeacherController::class, 'deleteQuestion'])->name('questions.destroy');
    Route::get('/ujian/{exam}/monitor', [TeacherController::class, 'monitor'])->name('exams.monitor');
    Route::get('/ujian/{exam}/peserta/{attempt}', [TeacherController::class, 'participant'])->name('exams.participant');
    Route::put('/ujian/{exam}/peserta/{attempt}/esai/{questionId}', [TeacherController::class, 'grade'])->whereNumber('questionId')->name('exams.grade');
    Route::get('/ujian/{exam}/hasil.csv', [TeacherController::class, 'export'])->name('exams.export');
});

Route::prefix('ujian/{exam:token}')->group(function () {
    Route::get('/', [StudentController::class, 'entry'])->name('student.entry');
    Route::post('/', [StudentController::class, 'prepare'])->middleware('throttle:20,1')->block(10, 10)->name('student.start');
    Route::get('/persiapan', [StudentController::class, 'instructions'])->name('student.instructions');
    Route::post('/persiapan', [StudentController::class, 'begin'])->middleware('throttle:20,1')->block(10, 10)->name('student.begin');
    Route::get('/kerjakan', [StudentController::class, 'work'])->name('student.work');
    Route::post('/jawaban', [StudentController::class, 'save'])->middleware('throttle:180,1')->block(10, 10)->name('student.save');
    Route::get('/pembahasan', [StudentController::class, 'review'])->name('student.review');
    Route::get('/hasil/{attemptId}/pdf', [StudentController::class, 'resultPdf'])->whereNumber('attemptId')->middleware('throttle:30,1')->name('student.pdf');
    Route::post('/peserta-berikutnya', [StudentController::class, 'nextPlayer'])->block(10, 10)->name('student.next');
    Route::post('/submit', [StudentController::class, 'submit'])->block(10, 10)->name('student.submit');
});
