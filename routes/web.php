<?php

use App\Http\Controllers\Agent\ConversationAssignmentController;
use App\Http\Controllers\Agent\ConversationLabelController;
use App\Http\Controllers\Agent\ConversationReadController;
use App\Http\Controllers\Agent\ConversationStatusController;
use App\Http\Controllers\Agent\InboxController;
use App\Http\Controllers\Agent\MessageController;
use App\Http\Controllers\Widget\ChatController;
use App\Http\Controllers\Widget\MessageController as WidgetMessageController;
use App\Http\Controllers\Widget\SessionController as WidgetSessionController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

Route::middleware(['auth', 'verified', 'account'])->prefix('app')->group(function () {
    Route::redirect('/', '/app/inbox');

    Route::get('inbox/{conversation?}', [InboxController::class, 'show'])->name('inbox');

    Route::post('conversations/{conversation}/messages', [MessageController::class, 'store'])
        ->name('conversations.messages');
    Route::patch('conversations/{conversation}/status', [ConversationStatusController::class, 'update'])
        ->name('conversations.status');
    Route::patch('conversations/{conversation}/assignee', [ConversationAssignmentController::class, 'update'])
        ->name('conversations.assignee');
    Route::patch('conversations/{conversation}/labels', [ConversationLabelController::class, 'update'])
        ->name('conversations.labels');
    Route::post('conversations/{conversation}/seen', [ConversationReadController::class, 'update'])
        ->name('conversations.seen');
});

Route::prefix('widget/{token}')->name('widget.')->group(function (): void {
    Route::get('/', [ChatController::class, 'show'])->name('chat');
    Route::get('embed', [ChatController::class, 'show'])->name('embed');
    Route::post('session', [WidgetSessionController::class, 'store'])->name('session');
    Route::get('messages', [WidgetMessageController::class, 'index'])->name('messages.index');
    Route::post('messages', [WidgetMessageController::class, 'store'])->name('messages.store');
});

require __DIR__.'/settings.php';
