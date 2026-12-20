<?php

use App\Http\Controllers\Admin\AiSettingsController;
use App\Http\Controllers\Admin\CannedResponseController;
use App\Http\Controllers\Admin\InboxController as AdminInboxController;
use App\Http\Controllers\Admin\LabelController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Agent\AiController;
use App\Http\Controllers\Agent\ContactController;
use App\Http\Controllers\Agent\ContactNoteController;
use App\Http\Controllers\Agent\ConversationAssignmentController;
use App\Http\Controllers\Agent\ConversationLabelController;
use App\Http\Controllers\Agent\ConversationReadController;
use App\Http\Controllers\Agent\ConversationStatusController;
use App\Http\Controllers\Agent\InboxController;
use App\Http\Controllers\Agent\MessageController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Widget\ChatController;
use App\Http\Controllers\Widget\MessageController as WidgetMessageController;
use App\Http\Controllers\Widget\SessionController as WidgetSessionController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['guest', 'throttle:10,1'])
    ->prefix('auth/google')
    ->name('auth.google.')
    ->group(function (): void {
        Route::get('redirect', [GoogleAuthController::class, 'redirect'])->name('redirect');
        Route::get('callback', [GoogleAuthController::class, 'callback'])->name('callback');
    });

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

    Route::post('conversations/{conversation}/ai/summary', [AiController::class, 'summary'])
        ->middleware('throttle:ai')
        ->name('conversations.ai.summary');
    Route::post('conversations/{conversation}/ai/reply', [AiController::class, 'reply'])
        ->middleware('throttle:ai')
        ->name('conversations.ai.reply');

    Route::get('contacts', [ContactController::class, 'index'])->name('contacts.index');
    Route::post('contacts', [ContactController::class, 'store'])->name('contacts.store');
    Route::get('contacts/{contact}', [ContactController::class, 'show'])->name('contacts.show');
    Route::patch('contacts/{contact}', [ContactController::class, 'update'])->name('contacts.update');
    Route::delete('contacts/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy');
    Route::patch('contacts/{contact}/block', [ContactController::class, 'block'])->name('contacts.block');
    Route::post('contacts/{contact}/notes', [ContactNoteController::class, 'store'])->name('contacts.notes.store');

    Route::middleware('account.admin')->prefix('settings')->name('settings.')->group(function () {
        Route::get('ai', [AiSettingsController::class, 'index'])->name('ai.index');
        Route::patch('ai', [AiSettingsController::class, 'update'])
            ->middleware('throttle:ai')
            ->name('ai.update');
        Route::post('ai/test', [AiSettingsController::class, 'test'])
            ->middleware('throttle:ai')
            ->name('ai.test');
        Route::delete('ai', [AiSettingsController::class, 'destroy'])->name('ai.destroy');

        Route::get('inboxes', [AdminInboxController::class, 'index'])->name('inboxes.index');
        Route::post('inboxes', [AdminInboxController::class, 'store'])->name('inboxes.store');
        Route::patch('inboxes/{inbox}', [AdminInboxController::class, 'update'])->name('inboxes.update');

        Route::get('members', [MemberController::class, 'index'])->name('members.index');
        Route::post('members', [MemberController::class, 'store'])->name('members.store');
        Route::patch('members/{user}', [MemberController::class, 'update'])->name('members.update');

        Route::get('teams', [TeamController::class, 'index'])->name('teams.index');
        Route::post('teams', [TeamController::class, 'store'])->name('teams.store');
        Route::patch('teams/{team}', [TeamController::class, 'update'])->name('teams.update');
        Route::delete('teams/{team}', [TeamController::class, 'destroy'])->name('teams.destroy');

        Route::get('labels', [LabelController::class, 'index'])->name('labels.index');
        Route::post('labels', [LabelController::class, 'store'])->name('labels.store');
        Route::patch('labels/{label}', [LabelController::class, 'update'])->name('labels.update');
        Route::delete('labels/{label}', [LabelController::class, 'destroy'])->name('labels.destroy');

        Route::get('canned-responses', [CannedResponseController::class, 'index'])->name('canned-responses.index');
        Route::post('canned-responses', [CannedResponseController::class, 'store'])->name('canned-responses.store');
        Route::patch('canned-responses/{cannedResponse}', [CannedResponseController::class, 'update'])->name('canned-responses.update');
        Route::delete('canned-responses/{cannedResponse}', [CannedResponseController::class, 'destroy'])->name('canned-responses.destroy');
    });
});

Route::prefix('widget/{token}')->name('widget.')->group(function (): void {
    Route::get('/', [ChatController::class, 'show'])->name('chat');
    Route::get('embed', [ChatController::class, 'show'])->name('embed');
    Route::post('session', [WidgetSessionController::class, 'store'])->name('session');
    Route::get('messages', [WidgetMessageController::class, 'index'])->name('messages.index');
    Route::post('messages', [WidgetMessageController::class, 'store'])->name('messages.store');
});

require __DIR__.'/settings.php';
