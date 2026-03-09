<?php

use App\Http\Controllers\ConnectifyController;
use App\Http\Controllers\HubProfileController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('auth.index');
});

Route::get('/hub', function () {
    return view('hub.index');
})->middleware(['auth', 'verified'])->name('hub');

Route::middleware(['auth', 'verified'])->prefix('hub/profile')->name('hub.profile.')->group(function () {
    Route::get('/',              [HubProfileController::class, 'index'])->name('index');
    Route::get('/view',          [HubProfileController::class, 'show'])->name('show');

    Route::get('/edit',          [HubProfileController::class, 'editProfile'])->name('edit');
    Route::patch('/edit',        [HubProfileController::class, 'updateProfile'])->name('edit.update');

    Route::get('/information',   [HubProfileController::class, 'editInformation'])->name('information');
    Route::patch('/information', [HubProfileController::class, 'updateInformation'])->name('information.update');
    Route::patch('/password',    [HubProfileController::class, 'updatePassword'])->name('password.update');

    Route::get('/mbti',          [HubProfileController::class, 'mbtiTest'])->name('mbti');
    Route::post('/mbti',         [HubProfileController::class, 'saveMbti'])->name('mbti.save');

    Route::get('/horoscope',     [HubProfileController::class, 'horoscope'])->name('horoscope');
    Route::post('/horoscope',    [HubProfileController::class, 'saveHoroscope'])->name('horoscope.save');

    Route::get('/interests',     [HubProfileController::class, 'interests'])->name('interests');
    Route::post('/interests',    [HubProfileController::class, 'saveInterests'])->name('interests.save');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified'])->prefix('connectify')->name('connectify.')->group(function () {
    Route::get('/',                   [ConnectifyController::class, 'index'])->name('index');
    Route::get('/matching',           [ConnectifyController::class, 'matchRanking'])->name('matching');
    Route::get('/profile/{id}',       [ConnectifyController::class, 'viewProfile'])->name('profile.view');
    Route::get('/horoscope-matching', [ConnectifyController::class, 'horoscopeMatching'])->name('horoscope-matching');
    Route::post('/horoscope-matching',[ConnectifyController::class, 'calculateSynastry'])->name('horoscope-matching.calculate');
});

Route::get('/birthchart', [\App\Http\Controllers\BirthChartController::class, 'create'])
    ->name('birthchart.input');
Route::get('/birthchart/saved', [\App\Http\Controllers\BirthChartController::class, 'showSaved'])
    ->name('birthchart.saved')
    ->middleware('auth');
Route::post('/birthchart', [\App\Http\Controllers\BirthChartController::class, 'store'])
    ->name('birthchart.generate');

Route::post('/birthchart/api', [\App\Http\Controllers\BirthChartController::class, 'apiGenerate'])
    ->name('birthchart.api');

require __DIR__.'/auth.php';
