<?php

declare(strict_types=1);

namespace App\DTO;

use App\Enums\Severity;

final readonly class RuleUpsertDTO
{
    public function __construct(
        public string $name,
        public string $description,
        public Severity $severity,
        public bool $isActive,
        public array $config,
        public ?string $handler = null,
    ) {}

    /** @param array{name: string, description?: ?string, severity: string, is_active?: bool, config?: ?array, handler?: ?string} $data */
    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'],
            description: (string) ($data['description'] ?? ''),
            severity: Severity::from($data['severity']),
            isActive: (bool) ($data['is_active'] ?? false),
            config: $data['config'] ?? [],
            handler: $data['handler'] ?? null,
        );
    }
}
