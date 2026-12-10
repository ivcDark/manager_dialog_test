<?php

declare(strict_types=1);

namespace App\Analysis;

use App\Analysis\Contracts\RuleHandlerInterface;
use InvalidArgumentException;

/**
 * Реестр доступных обработчиков правил.
 * Список обработчиков — в config/analysis.php, сам реестр — синглтон.
 */
final class RuleRegistry
{
    /** @param array<string, class-string<RuleHandlerInterface>> $handlers */
    public function __construct(
        private readonly array $handlers,
    ) {}

    /** @return array<int, string> */
    public function keys(): array
    {
        return array_keys($this->handlers);
    }

    public function has(string $key): bool
    {
        return isset($this->handlers[$key]);
    }

    /** @return class-string<RuleHandlerInterface> */
    public function classFor(string $key): string
    {
        if (! $this->has($key)) {
            throw new InvalidArgumentException("Обработчик правил [{$key}] не зарегистрирован.");
        }

        return $this->handlers[$key];
    }

    public function get(string $key): RuleHandlerInterface
    {
        return app($this->classFor($key));
    }

    /** @return array<string, RuleHandlerInterface> */
    public function all(): array
    {
        return collect($this->handlers)
            ->map(fn (string $class): RuleHandlerInterface => app($class))
            ->all();
    }
}
