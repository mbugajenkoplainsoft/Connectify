<?php

use App\Http\Controllers\ProfileController;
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

Route::get('/birthchart', [\App\Http\Controllers\BirthChartController::class, 'create'])
    ->name('birthchart.input');
Route::post('/birthchart', [\App\Http\Controllers\BirthChartController::class, 'store'])
    ->name('birthchart.generate');

Route::post('/birthchart/api', [\App\Http\Controllers\BirthChartController::class, 'apiGenerate'])
    ->name('birthchart.api');

require __DIR__.'/auth.php';
