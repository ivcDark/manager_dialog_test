<?php

declare(strict_types=1);

namespace App\Providers;

use App\Analysis\RuleRegistry;
use App\Repositories\Contracts\AnalysisEventRepositoryInterface;
use App\Repositories\Contracts\DialogRepositoryInterface;
use App\Repositories\Contracts\RuleRepositoryInterface;
use App\Repositories\Eloquent\AnalysisEventRepository;
use App\Repositories\Eloquent\DialogRepository;
use App\Repositories\Eloquent\RuleRepository;
use Carbon\CarbonImmutable;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DialogRepositoryInterface::class, DialogRepository::class);
        $this->app->singleton(RuleRepositoryInterface::class, RuleRepository::class);
        $this->app->singleton(AnalysisEventRepositoryInterface::class, AnalysisEventRepository::class);

        $this->app->singleton(RuleRegistry::class, static fn ($app): RuleRegistry => new RuleRegistry(
            $app['config']->get('analysis.handlers', []),
        ));
    }

    public function boot(): void
    {
        Date::use(CarbonImmutable::class);

        // JsonResource'ы передаются в Inertia как props без обёртки "data".
        JsonResource::withoutWrapping();
    }
}
