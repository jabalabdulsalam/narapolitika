<?php

use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Public\ArticleController;
use App\Http\Controllers\Public\AuthorController;
use App\Http\Controllers\Public\CategoryController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\ContributorRegistrationController;
use App\Http\Controllers\Public\FeedController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\MagazineController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\SearchController;
use App\Http\Controllers\Public\TagController;
use App\Http\Controllers\Public\WidgetController;
use App\Http\Middleware\CountSiteVisit;
use App\Http\Middleware\HandleInertiaRequests;
use App\Livewire\Auth;
use App\Livewire\Dashboard;
use Illuminate\Support\Facades\Route;

Route::middleware([HandleInertiaRequests::class, CountSiteVisit::class])->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/news', [ArticleController::class, 'index'])->name('articles.index');
    Route::get('/news/{slug}', [ArticleController::class, 'show'])->name('articles.show');
    Route::get('/category/{slug}', CategoryController::class)->name('categories.show');
    Route::get('/tag/{slug}', TagController::class)->name('tags.show');
    Route::get('/author/{username}', AuthorController::class)->name('authors.show');
    Route::get('/search', SearchController::class)->middleware('throttle:search')->name('search');
    Route::get('/e-tabloid', [MagazineController::class, 'index'])->name('magazines.index');
    Route::get('/e-tabloid/{slug}', [MagazineController::class, 'show'])->name('magazines.show');
    Route::get('/e-tabloid/{slug}/baca', [MagazineController::class, 'read'])->name('magazines.read');
    Route::permanentRedirect('/majalah', '/e-tabloid');
    Route::permanentRedirect('/majalah/{slug}', '/e-tabloid/{slug}');
    Route::get('/redaksi', [PageController::class, 'redaksi'])->name('pages.redaksi');
    Route::get('/kontak', [PageController::class, 'contact'])->name('pages.contact');
    Route::post('/kontak', ContactController::class)->middleware('throttle:contact')->name('contact.store');

    Route::controller(ContributorRegistrationController::class)->prefix('daftar-kontributor')->name('contributors.')->group(function () {
        Route::get('/', 'create')->middleware('guest')->name('register');
        Route::post('/', 'store')->middleware(['guest', 'throttle:contributor-registration'])->name('store');
        Route::get('/terkirim', 'registered')->name('verification.resend-form');
        Route::post('/kirim-ulang', 'resend')->middleware('throttle:verification-resend')->name('verification.resend');
    });

    // Named like Laravel's default so the built-in VerifyEmail notification links here.
    Route::get('/daftar-kontributor/verifikasi/{id}/{hash}', [ContributorRegistrationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
});

Route::get('/feed', [FeedController::class, 'rss'])->name('feed');
Route::get('/sitemap.xml', [FeedController::class, 'sitemap'])->name('sitemap');
Route::get('/news-sitemap.xml', [FeedController::class, 'newsSitemap'])->name('news-sitemap');
Route::get('/robots.txt', [FeedController::class, 'robots'])->name('robots');
Route::get('/llms.txt', [FeedController::class, 'llms'])->name('llms');
Route::get('/api/widgets', WidgetController::class)->middleware('throttle:60,1')->name('widgets');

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
    Route::livewire('/profile', Dashboard\Profile\Index::class)->name('profile');

    Route::middleware('role:admin,editor')->group(function () {
        Route::livewire('/reviews', Dashboard\Reviews\Index::class)->name('reviews.index');
        Route::livewire('/headlines', Dashboard\Headlines\Index::class)->name('headlines.index');
        Route::livewire('/magazines', Dashboard\Magazines\Index::class)->name('magazines.index');
        Route::livewire('/magazines/{issue}', Dashboard\Magazines\Edit::class)->name('magazines.edit');
    });

    Route::middleware('role:admin')->group(function () {
        Route::livewire('/categories', Dashboard\Categories\Index::class)->name('categories.index');
        Route::livewire('/tags', Dashboard\Tags\Index::class)->name('tags.index');
        Route::livewire('/pages', Dashboard\Pages\Index::class)->name('pages.index');
        Route::livewire('/pages/create', Dashboard\Pages\Form::class)->name('pages.create');
        Route::livewire('/pages/{page}/edit', Dashboard\Pages\Form::class)->name('pages.edit');
        Route::livewire('/editorial', Dashboard\Editorial\Index::class)->name('editorial.index');
        Route::livewire('/homepage', Dashboard\Homepage\Index::class)->name('homepage.index');
        Route::livewire('/menus', Dashboard\Menus\Index::class)->name('menus.index');
        Route::livewire('/ads', Dashboard\Ads\Index::class)->name('ads.index');
        Route::livewire('/messages', Dashboard\Messages\Index::class)->name('messages.index');
        Route::livewire('/users', Dashboard\Users\Index::class)->name('users.index');
        Route::livewire('/appearance', Dashboard\Appearance\Index::class)->name('appearance');
        Route::livewire('/settings', Dashboard\Settings\Index::class)->name('settings');
    });
});

// Must stay last: catches every remaining single-segment URL.
Route::get('/{slug}', [PageController::class, 'show'])
    ->middleware([HandleInertiaRequests::class, CountSiteVisit::class])
    ->where('slug', '[a-z0-9-]+')
    ->name('pages.show');
