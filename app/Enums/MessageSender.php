<?php

declare(strict_types=1);

namespace App\Enums;

enum MessageSender: string
{
    case CLIENT = 'client';
    case MANAGER = 'manager';

    public function isClient(): bool
    {
        return $this === self::CLIENT;
    }

    public function label(): string
    {
        return match ($this) {
            self::CLIENT => 'Клиент',
            self::MANAGER => 'Менеджер',
        };
    }
}
