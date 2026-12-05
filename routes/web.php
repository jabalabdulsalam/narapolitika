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

    Route::livewire('/articles', Dashboard\Articles\Index::class)->name('articles.index');
    Route::livewire('/articles/create', Dashboard\Articles\Form::class)->name('articles.create');
    Route::livewire('/articles/{article}/edit', Dashboard\Articles\Form::class)->name('articles.edit');
    Route::livewire('/articles/{article}/preview', Dashboard\Articles\Preview::class)->name('articles.preview');

    Route::livewire('/media', Dashboard\Media\Index::class)->name('media.index');

    Route::middleware('role:admin')->group(function () {
        Route::livewire('/reviews', Dashboard\Reviews\Index::class)->name('reviews.index');
        Route::livewire('/headlines', Dashboard\Headlines\Index::class)->name('headlines.index');
        Route::livewire('/categories', Dashboard\Categories\Index::class)->name('categories.index');
        Route::livewire('/tags', Dashboard\Tags\Index::class)->name('tags.index');
    });
});
