<?php

declare(strict_types=1);

namespace App\Enums;

enum Severity: string
{
    case LOW = 'low';
    case MEDIUM = 'medium';
    case HIGH = 'high';

    public function label(): string
    {
        return match ($this) {
            self::LOW => 'LOW',
            self::MEDIUM => 'MEDIUM',
            self::HIGH => 'HIGH',
        };
    }

    /** Порядок сортировки: наиболее критичные первыми. */
    public function rank(): int
    {
        return match ($this) {
            self::HIGH => 0,
            self::MEDIUM => 1,
            self::LOW => 2,
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])
            ->all();
    }
}
