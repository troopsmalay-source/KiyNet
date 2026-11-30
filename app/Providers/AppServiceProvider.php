<?php

namespace App\Providers;

use App\Contracts\WhatsAppGateway;
use App\Models\User;
use App\Services\WhatsApp\FakeWhatsAppGateway;
use App\Support\PermissionCatalog;
use App\Support\Rbac;
use Illuminate\Support\Facades\Gate;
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
        // RBAC catalog backs Gate::authorize('customer.view'). Returning null
        // lets model Policies decide for abilities not in the catalog.
        Gate::before(function (User $user, string $ability): ?bool {
            if (Rbac::allows($user->role?->name, $ability)) {
                return true;
            }

            return PermissionCatalog::allows($user->role?->name, $ability) ? true : null;
        });

        // Provider adapters are injectable; the real WhatsApp adapter can be
        // bound here later without touching business code.
        $this->app->singleton(WhatsAppGateway::class, FakeWhatsAppGateway::class);
    }
}
