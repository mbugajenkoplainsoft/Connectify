<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BirthChartController;

Route::prefix('welcome')->name('login_or_register.')->group(function () {
Route::get('/', function () {
     return view('login_or_register.index'); 
});
});

Route::prefix('hub')->name('hub.')->group(function () {
Route::get('/', function () {
     return view('hub.index'); 
});
});

Route::prefix('profile')->name('profile.')->group(function () {
Route::get('/', function () {
     return view('profile.index'); 
});
});

Route::prefix('connectify')->name('connectify.')->group(function () {
Route::get('/', function () {
     return view('connectify.index'); 
});
});

Route::prefix('chat')->name('chat.')->group(function () {
Route::get('/', function () {
     return view('chat.index'); 
});
});

Route::prefix('settings')->name('settings.')->group(function () {
Route::get('/', function () {
     return view('settings.index'); 
});
});











// Birth chart routes
Route::prefix('birthchart')->name('birthchart.')->group(function () {
    Route::get('/', [BirthChartController::class, 'create'])->name('input');
    Route::post('/', [BirthChartController::class, 'store'])->name('generate');
    Route::post('/api', [BirthChartController::class, 'apiGenerate'])->name('api');
});