<?php

declare(strict_types=1);

namespace App\DTO;

use App\Enums\Severity;
use App\Models\AnalysisRule;

/**
 * Контекст запуска правила: данные строки правила из БД + актуальная конфигурация.
 * Handler'ы не работают с моделью AnalysisRule напрямую — только с этим DTO.
 */
final readonly class RuleContext
{
    /** @param array<string, mixed> $config */
    public function __construct(
        public string $slug,
        public string $name,
        public Severity $severity,
        public array $config,
    ) {}

    public static function fromRule(AnalysisRule $rule): self
    {
        return new self(
            slug: $rule->slug,
            name: $rule->name,
            severity: $rule->severity,
            config: $rule->config ?? [],
        );
    }
}
