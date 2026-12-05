<?php

use App\Http\Controllers\Auth\LogoutController;
use App\Http\Middleware\HandleInertiaRequests;
use App\Livewire\Auth;
use App\Livewire\Dashboard;
use Illuminate\Support\Facades\Route;

Route::middleware(HandleInertiaRequests::class)->group(function () {
    Route::inertia('/', 'Home')->name('home');
});

Route::middleware('guest')->group(function () {
    Route::livewire('/login', Auth\Login::class)->name('login');
    Route::livewire('/forgot-password', Auth\ForgotPassword::class)->name('password.request');
    Route::livewire('/reset-password/{token}', Auth\ResetPassword::class)->name('password.reset');
});

Route::post('/logout', LogoutController::class)->middleware('auth')->name('logout');

Route::middleware(['auth', 'active'])->prefix('dashboard')->name('dashboard.')->group(function () {
    Route::livewire('/', Dashboard\Index::class)->name('index');
});
