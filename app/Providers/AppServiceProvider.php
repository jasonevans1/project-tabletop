<?php

namespace App\Providers;

use App\Listeners\ResolvePendingShares;
use App\Models\GroceryItem;
use App\Models\User;
use App\Observers\GroceryItemObserver;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Laravel\Pennant\Feature;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;
use Livewire\Livewire;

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
        GroceryItem::observe(GroceryItemObserver::class);

        Event::listen(Registered::class, ResolvePendingShares::class);

        Feature::define('v2', fn (User $user): bool => false);
        EnsureFeaturesAreActive::whenInactive(fn (): never => abort(404));
        Livewire::addPersistentMiddleware([EnsureFeaturesAreActive::class]);
    }
}
