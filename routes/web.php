<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BirthChartController;

// Birth chart routes
Route::prefix('birthchart')->name('birthchart.')->group(function () {
    Route::get('/', [BirthChartController::class, 'create'])->name('input');
    Route::post('/', [BirthChartController::class, 'store'])->name('generate');
    Route::post('/api', [BirthChartController::class, 'apiGenerate'])->name('api');
});
