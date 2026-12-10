<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTO\RuleUpsertDTO;
use App\Models\AnalysisRule;
use Illuminate\Support\Collection;

interface RuleRepositoryInterface
{
    /** @return Collection<int, AnalysisRule> Все правила. */
    public function all(): Collection;

    /** @return Collection<int, AnalysisRule> Только активные. */
    public function active(): Collection;

    public function find(int $id): AnalysisRule;

    public function findBySlug(string $slug): ?AnalysisRule;

    public function create(RuleUpsertDTO $dto, string $slug): AnalysisRule;

    public function update(AnalysisRule $rule, RuleUpsertDTO $dto): AnalysisRule;

    public function setActive(AnalysisRule $rule, bool $isActive): AnalysisRule;

    /** @return array<int, string> Ключи обработчиков, уже используемые правилами. */
    public function usedHandlers(): array;
}
