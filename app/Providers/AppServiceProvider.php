<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\AssetMovement;
use App\Models\AssetRecord;
use App\Models\Category;
use App\Models\Location;
use App\Models\Period;
use App\Models\StockOpname;
use App\Models\User;
use App\Policies\ActivityLogPolicy;
use App\Policies\AssetMovementPolicy;
use App\Policies\AssetPolicy;
use App\Policies\AssetRecordPolicy;
use App\Policies\CategoryPolicy;
use App\Policies\LocationPolicy;
use App\Policies\PeriodPolicy;
use App\Policies\StockOpnamePolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Location::class, LocationPolicy::class);
        Gate::policy(Period::class, PeriodPolicy::class);
        Gate::policy(Asset::class, AssetPolicy::class);
        Gate::policy(AssetRecord::class, AssetRecordPolicy::class);
        Gate::policy(StockOpname::class, StockOpnamePolicy::class);
        Gate::policy(AssetMovement::class, AssetMovementPolicy::class);
        Gate::policy(ActivityLog::class, ActivityLogPolicy::class);
    }
}
