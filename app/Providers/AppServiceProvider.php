<?php

namespace App\Providers;

use App\Models\ComplianceNote;
use App\Models\DemandRequest;
use App\Models\PurchaseOrder;
use App\Models\RfqContract;
use App\Observers\PurchaseOrderImpactObserver;
use App\Policies\ComplianceNotePolicy;
use App\Policies\DemandPolicy;
use App\Policies\PoPolicy;
use App\Policies\RfqPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Dusk\DuskServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Batasi rute bantu autentikasi Dusk ke server pilot lokal.
        if ($this->app->environment('dusk-pilot') && class_exists(DuskServiceProvider::class)) {
            $this->app->register(DuskServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(RfqContract::class, RfqPolicy::class);
        Gate::policy(PurchaseOrder::class, PoPolicy::class);
        Gate::policy(DemandRequest::class, DemandPolicy::class);
        Gate::policy(ComplianceNote::class, ComplianceNotePolicy::class);

        PurchaseOrder::observe(PurchaseOrderImpactObserver::class);
    }
}
