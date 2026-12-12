<?php

use App\Http\Controllers\Agent\InboxController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

Route::middleware(['auth', 'verified', 'account'])->prefix('app')->group(function () {
    Route::redirect('/', '/app/inbox');

    Route::get('inbox/{conversation?}', [InboxController::class, 'show'])->name('inbox');
});

require __DIR__.'/settings.php';
