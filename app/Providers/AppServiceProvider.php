<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\User;
use App\Policies\OrderPolicy;
use App\Services\CartService;
use App\Services\SettingsService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingsService::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        TrustProxies::at(config('mhc.trusted_proxies'));

        if (config('mhc.force_https')) {
            URL::forceScheme('https');
        }

        Password::defaults(fn () => Password::min(8)->letters()->mixedCase()->numbers()->symbols());

        Gate::policy(Order::class, OrderPolicy::class);
        Gate::define('admin', fn (User $user) => $user->isSuperAdmin());
        Gate::define('retailer', fn (User $user) => $user->isRetailer() && $user->retailer !== null);

        View::composer('*', function ($view) {
            static $shared = null;
            $shared ??= ['settings' => app(SettingsService::class)];
            $view->with($shared);
        });

        View::composer(['layouts.admin', 'layouts.retailer'], function ($view) {
            $user = auth()->user();
            if (! $user) {
                return;
            }
            $view->with('unreadNotifications', $user->unreadNotifications()->count());
            $view->with('recentNotifications', $user->notifications()->latest()->limit(6)->get());
            if ($user->isRetailer() && $user->retailer) {
                $view->with('cartCount', app(CartService::class)->count($user->retailer));
            }
        });
    }
}
