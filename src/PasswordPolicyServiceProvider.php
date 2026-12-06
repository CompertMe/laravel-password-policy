<?php

declare(strict_types=1);

namespace CompertMe\LaravelPasswordPolicy;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class PasswordPolicyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/password-policy.php', 'password-policy');

        $this->app->singleton(PolicyFactory::class);
        $this->app->singleton(PasswordHistory::class);
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'password-policy');

        $factory = $this->app->make(PolicyFactory::class);

        RateLimiter::for('password-policy', fn (Request $request) => Limit::perMinute($factory->liveCheckPerMinute())
            ->by((string) $request->ip()));

        if ($factory->liveCheckEnabled()) {
            // Keeps "" a string on this route: an empty password or word is checked, and only a null is refused.
            ConvertEmptyStringsToNull::skipWhen(fn (Request $request) => $request->is('password-policy/check'));
            $this->loadRoutesFrom(__DIR__.'/../routes/live-check.php');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([CheckCommand::class, InstallCommand::class]);

            $this->publishes([
                __DIR__.'/../config/password-policy.php' => config_path('password-policy.php'),
            ], 'password-policy-config');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/password-policy'),
            ], 'password-policy-translations');

            // An app that already has the migration gets it at the same path, so publishing
            // again skips it (or, with --force, overwrites it) instead of adding a second one.
            $published = glob(database_path('migrations/*_create_password_history_table.php')) ?: [];

            $this->publishes([
                __DIR__.'/../database/migrations/create_password_history_table.php' => $published[0]
                    ?? database_path('migrations/'.date('Y_m_d_His').'_create_password_history_table.php'),
            ], 'password-policy-migrations');
        }
    }
}
