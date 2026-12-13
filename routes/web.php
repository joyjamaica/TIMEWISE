<?php

use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\AccountRecoveryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MatrixController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PulseBotController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\AnalyticsController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/account/recovery', [AccountRecoveryController::class, 'show'])
    ->name('account.recovery');
Route::post('/account/recovery/restore', [AccountRecoveryController::class, 'restore'])
    ->name('account.recovery.restore');
Route::post('/account/recovery/continue', [AccountRecoveryController::class, 'continueDeletion'])
    ->name('account.recovery.continue');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/collaborate', function () {
    return view('collaborate.index', [
        'teams' => collect(),
    ]);
})->name('collaborate.index');

require __DIR__.'/auth.php';

Route::get('/auth/google', [
    GoogleController::class,
    'redirectToGoogle'
])->name('google.login');

Route::get('/auth/google/callback', [
    GoogleController::class,
    'handleGoogleCallback'
])->name('google.callback');

require __DIR__.'/collaborate.php';

// Route to view the Matrix page
Route::get('/matrix', [MatrixController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('matrix.index');

// Route to save a new task
Route::middleware('auth')->group(function () {
    Route::post('/tasks', [MatrixController::class, 'store'])->name('tasks.store');
    Route::put('/tasks/{id}', [MatrixController::class, 'update'])->name('tasks.update');
    Route::patch('/tasks/{id}/complete', [MatrixController::class, 'toggleComplete'])->name('tasks.complete');
});

// PulseBot AI assistant routes
Route::middleware(['auth', 'verified'])->prefix('pulsebot')->name('pulsebot.')->group(function () {
    Route::get('/', [PulseBotController::class, 'index'])->name('index');
    Route::post('/send', [PulseBotController::class, 'send'])->name('send');
    Route::post('/clear', [PulseBotController::class, 'clear'])->name('clear');
});

// Monthly Calendar View (shows task/event badges across the month)
Route::get('/calendar/month', [MatrixController::class, 'calendar'])
    ->middleware(['auth', 'verified'])
    ->name('calendar.month.index');

// Scheduler Module
Route::get('/calendar', [CalendarController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('calendar.index');

Route::post('/calendar/organize',
    [CalendarController::class, 'organize']
)
->middleware(['auth', 'verified'])
->name('smart-student-calendar.organize');


// Analytics module
Route::middleware(['auth', 'verified'])->prefix('analytics')->name('analytics.')->group(function () {
    Route::get('/', [AnalyticsController::class, 'index'])->name('index');
    Route::post('/focus/start', [AnalyticsController::class, 'startFocus'])->name('focus.start');
    Route::post('/focus/stop', [AnalyticsController::class, 'stopFocus'])->name('focus.stop');
});