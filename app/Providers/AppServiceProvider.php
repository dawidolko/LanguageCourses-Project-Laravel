<?php

namespace App\Providers;

use App\Models\Course;
use App\Models\User;
use App\Support\SqliteConnector;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View as ViewFacade;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind('db.connector.sqlite', SqliteConnector::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        /*
         * Asset URLs are built from APP_URL, not from the request header.
         *
         * In the container nginx listens on port 80 and 8000/8001 are only Docker
         * mappings, so PHP sees "localhost" without a port and `asset()` generated
         * links to http://localhost/css/..., which lead nowhere. The result: the page
         * loaded without any styles.
         */
        if ($url = config('app.url')) {
            URL::forceRootUrl($url);

            if (str_starts_with($url, 'https://')) {
                URL::forceScheme('https');
            }
        }

        Gate::define('is-admin', fn (User $user) => $user->isAdmin());

        /* Five tries a minute for one account and twenty for one address; the form says so instead of a bare 429 page. */
        RateLimiter::for('login', function (Request $request) {
            $refuse = fn () => back()->withErrors(['email' => __('login_throttled')])->onlyInput('email');

            return [
                Limit::perMinute(5)->by('login:'.mb_strtolower((string) $request->input('email')).'|'.$request->ip())->response($refuse),
                Limit::perMinute(20)->by('login:'.$request->ip())->response($refuse),
            ];
        });

        /*
         * The languages of the header menu and the number of courses in the cart. They have names of their own, because
         * a shared `$courses` used to replace the paginator of the course page.
         */
        ViewFacade::composer('layouts.navbar', function ($view) {
            $view->with('navLanguages', Course::query()->selectRaw('language, count(*) as total')->groupBy('language')->orderBy('language')->pluck('total', 'language'));
            $view->with('cartCount', count(session('cart', [])));
        });
    }
}
