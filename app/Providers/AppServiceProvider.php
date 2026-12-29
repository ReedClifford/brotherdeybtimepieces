<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('demo')) {
            // Never let demo mode use the original, real-store database.
            $db = config('database.connections.mysql');
            if (config('database.default') !== 'mysql' ||
                ($db['database'] ?? '') !== 'brotherdeyb_demo' ||
                !in_array($db['host'] ?? '', ['127.0.0.1', 'localhost'], true) ||
                !empty($db['url']) || !empty($db['unix_socket'])) {
                throw new \RuntimeException('Demo mode requires the isolated local MySQL brotherdeyb_demo database.');
            }
            config(['filesystems.disks.local.root'=>storage_path('app/demo-private')]);
            \Illuminate\Support\Facades\Vite::useHotFile(storage_path('demo-vite.hot'));
        }
        if ($this->app->environment('local') && config('app.use_compiled_assets')) {
            // Local presentations use the regular app and compiled assets, not a stale Vite hot URL.
            \Illuminate\Support\Facades\Vite::useHotFile(storage_path('local-presentation-vite.hot'));
        }
        \Illuminate\Support\Facades\Gate::define('manage-store', fn (\App\Models\User $user) => $user->is_admin === true || $user->is_staff === true);
        \Illuminate\Support\Facades\Gate::define('view-dashboard', fn (\App\Models\User $user) => $user->is_admin === true);
    }
}
