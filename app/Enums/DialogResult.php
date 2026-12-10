<?php

declare(strict_types=1);

namespace App\Enums;

enum DialogResult: string
{
    case SALE = 'sale';
    case NO_SALE = 'no_sale';
    case ABANDONED = 'abandoned';

    public function label(): string
    {
        return match ($this) {
            self::SALE => 'Купил',
            self::NO_SALE => 'Не купил',
            self::ABANDONED => 'Общение прекращено',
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
