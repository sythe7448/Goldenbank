<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TransferController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});


Route::middleware(['auth','verified'])->group(function () {
    Route::get('/transfer', [TransferController::class, 'create'])
        ->name('transfers.create');

    // Optional: POST fallback if you ever submit without Livewire
//    Route::post('/transfers', [TransferController::class, 'store'])
//        ->name('transfers.store');
});

Route::get('/phpinfo', function () {
    return phpinfo();
});

require __DIR__.'/auth.php';
