<?php

use App\Http\Controllers\ProgressController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ProgressController::class, 'index'])->name('progress.index');
Route::post('/calculate', [ProgressController::class, 'calculate'])->name('progress.calculate');
