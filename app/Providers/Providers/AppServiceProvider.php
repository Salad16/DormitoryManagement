<?php

namespace App\Providers;

use App\Models\ReservationRequest;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Sidebar badge: how many self-reservation requests are waiting for review.
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $view->with('pendingReservations', $user && $user->isStaffOrAdmin() ? ReservationRequest::where('status', 'pending')->count() : 0);
        });

        // Authorization: two roles (admin, staff). Deactivated accounts get nothing.
        Gate::define('access-system', fn (User $u) => $u->is_active);                                  // any signed-in, active user
        Gate::define('staff-area', fn (User $u) => $u->is_active && $u->isStaffOrAdmin());              // management screens
        Gate::define('tenant-portal', fn (User $u) => $u->is_active && $u->isTenant() && $u->tenant_id); // tenant self-service
        Gate::define('manage-users', fn (User $u) => $u->is_active && $u->isAdmin());
        Gate::define('manage-master-data', fn (User $u) => $u->is_active && $u->isAdmin());   // buildings, rooms, tenant deletion
        Gate::define('terminate-lease', fn (User $u) => $u->is_active && $u->isAdmin());
        Gate::define('void-invoice', fn (User $u) => $u->is_active && $u->isAdmin());
        Gate::define('view-audit', fn (User $u) => $u->is_active && $u->isAdmin());
    }
}
