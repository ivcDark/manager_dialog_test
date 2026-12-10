<?php

declare(strict_types=1);

namespace App\DTO;

/**
 * Метаданные одного поля конфигурации правила.
 * Используется для автоматической отрисовки формы редактирования на фронтенде
 * и для документирования настроек правила.
 */
final readonly class RuleConfigFieldDTO
{
    public const TYPE_NUMBER = 'number';

    public const TYPE_TEXT = 'text';

    public const TYPE_LIST = 'list';

    public const TYPE_BOOLEAN = 'boolean';

    public function __construct(
        public string $key,
        public string $label,
        public string $type,
        public mixed $default,
        public string $help = '',
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'type' => $this->type,
            'default' => $this->default,
            'help' => $this->help,
        ];
    }
}
