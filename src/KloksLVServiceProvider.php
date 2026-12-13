<?php

declare(strict_types=1);

namespace KloksLV;

use Illuminate\Support\ServiceProvider;
use KrnlLV\KernelRegistry;

final class KloksLVServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            CapabilityRegistry::class,
            static fn ($app): CapabilityRegistry => new CapabilityRegistry($app->make(KernelRegistry::class))
        );
    }

    public function boot(): void
    {
    }
}
