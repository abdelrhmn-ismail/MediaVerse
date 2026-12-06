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
        // See the "livewire-tmp" disk in config/filesystems.php.
        config(['livewire.temporary_file_upload.disk' => 'livewire-tmp']);
    }
}
