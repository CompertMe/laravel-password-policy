<?php

declare(strict_types=1);

namespace CompertMe\LaravelPasswordPolicy;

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

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/password-policy.php' => config_path('password-policy.php'),
            ], 'password-policy-config');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/password-policy'),
            ], 'password-policy-translations');

            $this->publishesMigrations([
                __DIR__.'/../database/migrations/create_password_history_table.php' => database_path('migrations/'.date('Y_m_d_His').'_create_password_history_table.php'),
            ], 'password-policy-migrations');
        }
    }
}
