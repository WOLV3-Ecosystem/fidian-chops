<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\Branch;
use App\Models\Order;
use App\Models\User;
use App\Policies\BranchPolicy;
use App\Policies\OrderPolicy;
use App\Policies\UserPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;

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
        ResetPassword::createUrlUsing(fn ($user, string $token) => route('admin.password.reset', ['token' => $token, 'email' => $user->email]));

        // Everything the public layout needs on every page.
        View::composer('components.layouts.site', function ($view) {
            $current = \App\Support\CurrentBranch::get();
            $view->with([
                'currentBranch' => $current,
                'allBranches' => \App\Models\Branch::orderBy('id')->get(),
                'cartCount' => $current ? (new \App\Support\Cart($current))->count() : 0,
            ]);
        });

        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(Branch::class, BranchPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        // Every permission is also a Gate (e.g. Gate::allows('menu.global')) so screens and routes can check it.
        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user) => $user->hasPermission($permission));
        }

        //
    }
}
