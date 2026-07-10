<?php

namespace App\Providers;

use App\Models\Pelaut;
use App\Policies\PelautPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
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
        // Policy pelaut (bonus: authorization selain middleware role).
        Gate::policy(Pelaut::class, PelautPolicy::class);

        // Contoh Gate sederhana: hanya super_admin yang boleh mengelola user.
        Gate::define('kelola-user', fn ($user) => $user->hasRole('super_admin'));

        // Log setiap query SQL ke storage/logs/laravel.log (hanya saat debug).
        if (config('app.debug')) {
            DB::listen(function ($query) {
                Log::info('SQL', [
                    'sql'      => $query->sql,
                    'bindings' => $query->bindings,
                    'time'     => $query->time . 'ms',
                ]);
            });
        }
    }
}
