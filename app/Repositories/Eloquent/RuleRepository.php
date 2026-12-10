<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTO\RuleUpsertDTO;
use App\Models\AnalysisRule;
use App\Repositories\Contracts\RuleRepositoryInterface;
use Illuminate\Support\Collection;

final class RuleRepository implements RuleRepositoryInterface
{
    public function all(): Collection
    {
        return AnalysisRule::query()->orderBy('id')->get();
    }

    public function active(): Collection
    {
        return AnalysisRule::query()->active()->orderBy('id')->get();
    }

    public function find(int $id): AnalysisRule
    {
        return AnalysisRule::query()->findOrFail($id);
    }

    public function findBySlug(string $slug): ?AnalysisRule
    {
        return AnalysisRule::query()->where('slug', $slug)->first();
    }

    public function create(RuleUpsertDTO $dto, string $slug): AnalysisRule
    {
        return AnalysisRule::query()->create([
            'slug' => $slug,
            'name' => $dto->name,
            'description' => $dto->description,
            'severity' => $dto->severity->value,
            'handler' => $dto->handler,
            'config' => $dto->config,
            'is_active' => $dto->isActive,
        ]);
    }

    public function update(AnalysisRule $rule, RuleUpsertDTO $dto): AnalysisRule
    {
        $rule->update([
            'name' => $dto->name,
            'description' => $dto->description,
            'severity' => $dto->severity->value,
            'config' => $dto->config,
            'is_active' => $dto->isActive,
        ]);

        return $rule->refresh();
    }

    public function setActive(AnalysisRule $rule, bool $isActive): AnalysisRule
    {
        $rule->update(['is_active' => $isActive]);

        return $rule->refresh();
    }

    public function usedHandlers(): array
    {
        return AnalysisRule::query()->distinct()->pluck('handler')->all();
    }
}
