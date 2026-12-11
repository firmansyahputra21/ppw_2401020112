<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\User; 
use Illuminate\Support\Facades\Gate; 

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    public function boot(): void
    { 
        Gate::define('kelola-buku', function (User $user): bool { 
            return $user->role === 'admin'; 
        }); 
    } 
}
