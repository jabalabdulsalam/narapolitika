<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Livewire\Dashboard;
use Illuminate\Support\Facades\Route;

Route::middleware(HandleInertiaRequests::class)->group(function () {
    Route::inertia('/', 'Home')->name('home');
});

Route::prefix('dashboard')->name('dashboard.')->group(function () {
    Route::livewire('/', Dashboard\Index::class)->name('index');
});
