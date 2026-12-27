<?php

namespace App\Providers;

use App\Models\Ad;
use App\Models\Article;
use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\Media;
use App\Models\Menu;
use App\Models\Page;
use App\Models\User;
use App\Services\PublicCacheService;
use App\Services\ThemeService;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(ThemeService::class);
    }

    public function boot(): void
    {
        Gate::define('manage-settings', fn (User $user): bool => $user->isAdmin());
        Gate::define('manage-headlines', fn (User $user): bool => $user->isEditorialStaff());
        Gate::define('manage-magazine', fn (User $user): bool => $user->isEditorialStaff());
        Gate::define('view-all-statistics', fn (User $user): bool => $user->isEditorialStaff());

        RateLimiter::for('search', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
        RateLimiter::for('contact', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('contributor-registration', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('verification-resend', fn (Request $request) => Limit::perMinute(3)->by($request->ip()));

        VerifyEmail::toMailUsing(fn (object $notifiable, string $url): MailMessage => (new MailMessage)
            ->subject('Verifikasi email kontributor')
            ->greeting("Halo, {$notifiable->name}!")
            ->line('Klik tombol di bawah untuk memverifikasi email Anda. Tautan berlaku 60 menit.')
            ->action('Verifikasi email', $url)
            ->line('Setelah email terverifikasi, akun Anda akan ditinjau admin sebelum bisa dipakai.')
            ->line('Abaikan email ini jika Anda tidak merasa mendaftar.'));

        Model::preventLazyLoading(! $this->app->isProduction());

        $this->flushPublicCacheOnContentChanges();
    }

    /**
     * The public cache holds the home page, menus, ads, sidebar lists, sitemaps, and the feed.
     */
    private function flushPublicCacheOnContentChanges(): void
    {
        $flush = function (Model $model): void {
            if ($model instanceof Article && $model->wasChanged() && array_diff(array_keys($model->getChanges()), ['views_count', 'updated_at']) === []) {
                return;
            }

            DB::afterCommit(fn () => app(PublicCacheService::class)->flush());
        };

        foreach ([Article::class, Category::class, Menu::class, HomepageSection::class, Ad::class, Media::class, Page::class] as $model) {
            $model::saved($flush);
            $model::deleted($flush);
        }

        Article::restored($flush);
    }
}
