<?php

namespace App\Providers;

use App\Contracts\CltImportContract;
use App\Services\CltImportService;
use Illuminate\Support\ServiceProvider;

class CltServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CltImportContract::class, CltImportService::class);
    }

    public function boot(): void {}
}
