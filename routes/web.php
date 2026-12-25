<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\AdminController;

Route::get('/', [ComplaintController::class, 'home'])->name('home');

Route::view('/privacy', 'privacy')->name('privacy');

/* Public student complaint routes */
Route::get('/complaints/create', [ComplaintController::class, 'create'])->name('complaints.create');
Route::post('/complaints', [ComplaintController::class, 'store'])->name('complaints.store');
Route::get('/complaints', [ComplaintController::class, 'index'])->name('complaints.index');
Route::get('/complaints/{complaint}', [ComplaintController::class, 'show'])->name('complaints.show');
Route::get('/complaints/{complaint}/edit', [ComplaintController::class, 'edit'])->name('complaints.edit');
Route::put('/complaints/{complaint}', [ComplaintController::class, 'update'])->name('complaints.update');
Route::delete('/complaints/{complaint}', [ComplaintController::class, 'destroy'])->name('complaints.destroy');
Route::get('/complaints/{complaint}/print', [ComplaintController::class, 'print'])->name('complaints.print');
Route::get('/complaints/{complaint}/attachment', [ComplaintController::class, 'attachment'])->name('complaints.attachment');

/* Track a complaint by its tracking ID (limited so IDs cannot be guessed) */
Route::get('/track', [ComplaintController::class, 'trackForm'])->name('complaints.track');
Route::post('/track', [ComplaintController::class, 'track'])->middleware('throttle:20,1')->name('complaints.track.find');

/* Admin login */
Route::get('/admin/login', function () {
    return view('auth.login');
})->name('admin.login');

/* Admin protected routes */
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin', [AdminController::class, 'index'])->name('admin.dashboard');
    Route::get('/admin/dashboard', [AdminController::class, 'index'])->name('admin.dashboard.main');

    Route::patch('/complaints/{complaint}/status', [ComplaintController::class, 'updateStatus'])
        ->name('complaints.status');
});

/* Breeze dashboard */
Route::get('/dashboard', function () {
    return redirect('/admin/dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

/* Profile routes */
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';