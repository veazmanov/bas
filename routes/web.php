<?php

use App\Http\Controllers\DiscussionController;
use App\Http\Controllers\ReadingController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/', [ReadingController::class, 'index'])->name('home');

    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings');
    Route::put('/settings/api-key', [SettingsController::class, 'update'])->name('settings.api-key.update');
    Route::delete('/settings/api-key', [SettingsController::class, 'destroy'])->name('settings.api-key.destroy');

    Route::post('/readings/{slug}/discussions', [DiscussionController::class, 'store'])
        ->name('discussions.store');

    Route::get('/discussions', [DiscussionController::class, 'index'])->name('discussions.index');
    Route::get('/discussions/{discussion}', [DiscussionController::class, 'show'])->name('discussions.show');
    Route::get('/discussions/{discussion}/chat', [DiscussionController::class, 'chat'])->name('discussions.chat');
    Route::post('/discussions/{discussion}/answers', [DiscussionController::class, 'answer'])
        ->name('discussions.answer');
    Route::post('/discussions/{discussion}/next', [DiscussionController::class, 'next'])
        ->name('discussions.next');
    Route::post('/discussions/{discussion}/finish', [DiscussionController::class, 'finish'])
        ->name('discussions.finish');
    Route::delete('/discussions/{discussion}', [DiscussionController::class, 'destroy'])
        ->name('discussions.destroy');
});

require __DIR__.'/auth.php';
