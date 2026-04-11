<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ChatGiphyController;
use App\Http\Controllers\ConnectifyController;
use App\Http\Controllers\HubProfileController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'auth.index')->middleware('guest')->name('landing');
Route::view('/impressum', 'legal.imprint')->name('legal.imprint');
Route::view('/datenschutz', 'legal.privacy')->name('legal.privacy');

// Language switch (accessible to guests and authenticated users)
Route::post('/language/{locale}', [LanguageController::class, 'switch'])->name('language.switch');

// First-time onboarding (auth + verified, but NOT the onboarding middleware itself)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
});

Route::view('/hub', 'hub.index')->middleware(['auth', 'verified', 'not.restricted', 'onboarding'])->name('hub');

// Restricted notice (auth only — no restriction middleware)
Route::view('/hub/restricted', 'hub.restricted')->middleware(['auth', 'verified'])->name('hub.restricted');

Route::middleware(['auth', 'verified', 'not.restricted', 'onboarding'])->prefix('hub/profile')->name('hub.profile.')->group(function () {
    Route::get('/',              [HubProfileController::class, 'index'])->name('index');
    Route::get('/view',          [HubProfileController::class, 'show'])->name('show');
    Route::get('/settings',      [HubProfileController::class, 'editSettings'])->name('settings');
    Route::patch('/settings',    [HubProfileController::class, 'updateSettings'])->name('settings.update');
    Route::get('/settings/export', [HubProfileController::class, 'exportData'])->name('settings.export');
    Route::post('/settings/deactivate', [HubProfileController::class, 'deactivateAccount'])->name('settings.deactivate');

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
    Route::post('/interests/suggest', [HubProfileController::class, 'suggestTag'])->name('interests.suggest');

    Route::get('/preferences',   [HubProfileController::class, 'editPreferences'])->name('preferences');
    Route::patch('/preferences', [HubProfileController::class, 'updatePreferences'])->name('preferences.update');
});

// Admin panel
Route::middleware(['auth', 'verified', 'admin'])->prefix('hub/admin')->name('hub.admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('index');

    // User management
    Route::get('/users',                        [AdminController::class, 'users'])->name('users');
    Route::get('/users/{user}/edit',            [AdminController::class, 'editUser'])->name('users.edit');
    Route::patch('/users/{user}',               [AdminController::class, 'updateUser'])->name('users.update');
    Route::delete('/users/{user}',              [AdminController::class, 'deleteUser'])->name('users.delete');
    Route::post('/users/{user}/restrict',       [AdminController::class, 'restrictUser'])->name('users.restrict');
    Route::post('/users/{user}/unrestrict',     [AdminController::class, 'unrestrictUser'])->name('users.unrestrict');

    // Interest management
    Route::get('/interests',                                    [AdminController::class, 'interests'])->name('interests');
    Route::post('/interests/categories',                        [AdminController::class, 'storeCategory'])->name('interests.categories.store');
    Route::patch('/interests/categories/{category}',            [AdminController::class, 'updateCategory'])->name('interests.categories.update');
    Route::delete('/interests/categories/{category}',           [AdminController::class, 'deleteCategory'])->name('interests.categories.delete');
    Route::post('/interests/tags',                              [AdminController::class, 'storeTag'])->name('interests.tags.store');
    Route::post('/interests/tags/bulk',                         [AdminController::class, 'storeBulkTags'])->name('interests.tags.bulk');
    Route::patch('/interests/tags/{tag}',                       [AdminController::class, 'updateTag'])->name('interests.tags.update');
    Route::delete('/interests/tags/{tag}',                      [AdminController::class, 'deleteTag'])->name('interests.tags.delete');
    Route::post('/interests/tags/{tag}/approve',                [AdminController::class, 'approveTag'])->name('interests.tags.approve');
    Route::post('/interests/tags/{tag}/disapprove',             [AdminController::class, 'disapproveTag'])->name('interests.tags.disapprove');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified', 'not.restricted', 'onboarding'])->prefix('hub/chat')->name('hub.chat.')->group(function () {
    Route::get('/giphy/trending',    [ChatGiphyController::class, 'trending'])->middleware('throttle:chat-giphy-api')->name('giphy.trending');
    Route::get('/giphy/search',      [ChatGiphyController::class, 'search'])->middleware('throttle:chat-giphy-api')->name('giphy.search');
    Route::get('/giphy/preview',     [ChatGiphyController::class, 'preview'])->middleware('throttle:chat-giphy-media')->name('giphy.preview');
    Route::get('/giphy/messages/{message}', [ChatGiphyController::class, 'message'])->middleware('throttle:chat-giphy-media')->name('giphy.message');
    Route::get('/',                  [ChatController::class, 'index'])->name('index');
    Route::get('/{matching}',        [ChatController::class, 'show'])->name('show');
    Route::post('/{matching}',       [ChatController::class, 'store'])->name('store');
    Route::delete('/{matching}',     [ChatController::class, 'deleteChat'])->name('delete');
    Route::post('/{matching}/block', [ChatController::class, 'blockFromChat'])->name('block');
});

Route::middleware(['auth', 'verified', 'not.restricted', 'onboarding'])->prefix('connectify')->name('connectify.')->group(function () {
    Route::get('/',                   [ConnectifyController::class, 'index'])->name('index');
    Route::get('/matching',           [ConnectifyController::class, 'matchRanking'])->name('matching');
    Route::get('/waiting',            [ConnectifyController::class, 'waitingArea'])->name('waiting');
    Route::get('/profile/{id}',       [ConnectifyController::class, 'viewProfile'])->name('profile.view');
    Route::get('/horoscope-matching', [ConnectifyController::class, 'horoscopeMatching'])->name('horoscope-matching');
    Route::post('/horoscope-matching',[ConnectifyController::class, 'calculateSynastry'])->name('horoscope-matching.calculate');
    Route::post('/request',           [ConnectifyController::class, 'requestMatch'])->name('request.send');
    Route::post('/request/{id}/accept',  [ConnectifyController::class, 'acceptRequest'])->name('request.accept');
    Route::post('/request/{id}/deny',    [ConnectifyController::class, 'denyRequest'])->name('request.deny');
    Route::post('/request/{id}/block',   [ConnectifyController::class, 'blockRequest'])->name('request.block');
    Route::delete('/request/{id}/cancel',[ConnectifyController::class, 'cancelRequest'])->name('request.cancel');
});

Route::get('/birthchart', [\App\Http\Controllers\BirthChartController::class, 'create'])
    ->name('birthchart.input');
Route::get('/birthchart/result', [\App\Http\Controllers\BirthChartController::class, 'result'])
    ->name('birthchart.result');
Route::get('/birthchart/saved', [\App\Http\Controllers\BirthChartController::class, 'showSaved'])
    ->name('birthchart.saved')
    ->middleware('auth');
Route::post('/birthchart', [\App\Http\Controllers\BirthChartController::class, 'store'])
    ->middleware('throttle:birthchart')
    ->name('birthchart.generate');

Route::post('/birthchart/api', [\App\Http\Controllers\BirthChartController::class, 'apiGenerate'])
    ->middleware('throttle:birthchart')
    ->name('birthchart.api');

require __DIR__.'/auth.php';
