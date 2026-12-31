<?php

namespace OGame\Providers;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use OGame\Exceptions\Handler;
use OGame\Factories\PlanetServiceFactory;
use OGame\Factories\PlayerServiceFactory;
use OGame\Models\User;
use OGame\Observers\UserObserver;
use OGame\Services\BuildingQueueService;
use OGame\Services\ResearchQueueService;
use OGame\Services\SettingsService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    final public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Legacy JS bundles are plain concatenated scripts that rely on jQuery globals
        // and must not be treated as ES modules. Suppress modulepreload for JS so the
        // browser does not fetch them twice (CORS preload + classic no-CORS script).
        Vite::useScriptTagAttributes(['type' => false]);
        Vite::usePreloadTagAttributes(function (string $src, string $url, array|null $chunk, array|null $manifest): array|false {
            if (str_ends_with($url, '.js')) {
                return false;
            }

            return [];
        });

        // Register composer file for the main ingame layout.
        view()->composer('ingame.layouts.main', 'OGame\Http\ViewComposers\IngameMainComposer');

        // Register model observers
        User::observe(UserObserver::class);
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    final public function register(): void
    {
        $this->app->singleton(function ($app): SettingsService {
            return new SettingsService();
        });

        $this->app->singleton(function ($app): PlayerServiceFactory {
            return new PlayerServiceFactory();
        });

        $this->app->singleton(function ($app): PlanetServiceFactory {
            return new PlanetServiceFactory(
                $app->make(SettingsService::class),
                $app->make(PlayerServiceFactory::class)
            );
        });

        // Scope queue services per request so in-memory queue memoization resets between requests/jobs.
        $this->app->scoped(BuildingQueueService::class);
        $this->app->scoped(ResearchQueueService::class);

        $this->app->singleton(ExceptionHandler::class, Handler::class);
    }
}
