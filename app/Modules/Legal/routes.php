<?php

use App\Modules\Legal\Http\Controllers\LegalController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function () {
    Route::get('/impressum', [LegalController::class, 'imprint'])->name('imprint');
    Route::get('/nutzungsbedingungen', [LegalController::class, 'terms'])->name('terms');
    Route::get('/datenschutz', [LegalController::class, 'privacy'])->name('privacy');
});
