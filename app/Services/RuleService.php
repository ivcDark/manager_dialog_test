<?php

declare(strict_types=1);

namespace App\Services;

use App\Analysis\Contracts\RuleHandlerInterface;
use App\Analysis\RuleRegistry;
use App\DTO\RuleConfigFieldDTO;
use App\DTO\RuleUpsertDTO;
use App\Enums\Severity;
use App\Models\AnalysisRule;
use App\Repositories\Contracts\RuleRepositoryInterface;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Управление правилами анализа: список, создание, редактирование,
 * включение/выключение. Конфигурация правил валидируется правилами,
 * которые объявляет сам обработчик (configRules()).
 */
final class RuleService
{
    public function __construct(
        private readonly RuleRepositoryInterface $rules,
        private readonly RuleRegistry $registry,
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function list(): array
    {
        return $this->rules->all()
            ->map(fn (AnalysisRule $rule): array => $this->toArray($rule))
            ->values()
            ->all();
    }

    /** Данные одного правила для формы редактирования / списка. */
    public function toArray(AnalysisRule $rule): array
    {
        $handler = $this->registry->has($rule->handler) ? $this->registry->get($rule->handler) : null;

        return [
            'id' => $rule->id,
            'slug' => $rule->slug,
            'name' => $rule->name,
            'description' => $rule->description,
            'severity' => $rule->severity->value,
            'severity_label' => $rule->severity->label(),
            'is_active' => $rule->is_active,
            'handler' => $rule->handler,
            'handler_available' => $handler !== null,
            'handler_type_name' => $handler?->typeName(),
            'handler_type_description' => $handler?->typeDescription(),
            'config' => $rule->config ?? [],
            'config_fields' => $handler !== null
                ? array_map(static fn (RuleConfigFieldDTO $field): array => $field->toArray(), $handler::configFields())
                : [],
            'updated_at' => $rule->updated_at?->toISOString(),
        ];
    }

    /**
     * Обработчики, по которым ещё не создано правило
     * (для формы «Добавить правило»).
     *
     * @return array<int, array<string, mixed>>
     */
    public function availableHandlers(): array
    {
        $used = $this->rules->usedHandlers();

        return collect($this->registry->keys())
            ->reject(static fn (string $key): bool => in_array($key, $used, true))
            ->map(function (string $key): array {
                /** @var RuleHandlerInterface $handler */
                $handler = $this->registry->get($key);

                return [
                    'key' => $key,
                    'type_name' => $handler::typeName(),
                    'type_description' => $handler::typeDescription(),
                    'config_fields' => array_map(
                        static fn (RuleConfigFieldDTO $field): array => $field->toArray(),
                        $handler::configFields(),
                    ),
                    'default_config' => $handler::defaultConfig(),
                ];
            })
            ->values()
            ->all();
    }

    public function create(RuleUpsertDTO $dto): AnalysisRule
    {
        if ($dto->handler === null || ! $this->registry->has($dto->handler)) {
            throw ValidationException::withMessages([
                'handler' => 'Выберите тип правила из списка доступных обработчиков.',
            ]);
        }

        /** @var RuleHandlerInterface $handler */
        $handler = $this->registry->get($dto->handler);

        $config = $this->validatedConfig($handler, $dto->config);
        $slug = $this->uniqueSlug($handler::key());

        return $this->rules->create(new RuleUpsertDTO(
            name: $dto->name,
            description: $dto->description,
            severity: $dto->severity,
            isActive: $dto->isActive,
            config: $config,
            handler: $dto->handler,
        ), $slug);
    }

    public function update(AnalysisRule $rule, RuleUpsertDTO $dto): AnalysisRule
    {
        if (! $this->registry->has($rule->handler)) {
            throw ValidationException::withMessages([
                'config' => 'Обработчик этого правила недоступен, конфигурацию изменить нельзя.',
            ]);
        }

        $handler = $this->registry->get($rule->handler);

        return $this->rules->update($rule, new RuleUpsertDTO(
            name: $dto->name,
            description: $dto->description,
            severity: $dto->severity,
            isActive: $dto->isActive,
            config: $this->validatedConfig($handler, $dto->config),
            handler: $rule->handler,
        ));
    }

    public function toggle(AnalysisRule $rule, bool $isActive): AnalysisRule
    {
        return $this->rules->setActive($rule, $isActive);
    }

    /** @return array<string, string> */
    public function severityOptions(): array
    {
        return Severity::options();
    }

    /**
     * Проверить конфигурацию правилами обработчика.
     * Ошибки привязываются к полю config формы.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed> валидная конфигурация (полный набор ключей)
     */
    private function validatedConfig(RuleHandlerInterface $handler, array $config): array
    {
        $config = array_merge($handler::defaultConfig(), $config);

        $validator = Validator::make($config, $handler::configRules());

        if ($validator->fails()) {
            throw ValidationException::withMessages(collect($validator->errors()->messages())
                ->mapWithKeys(static fn (array $messages, string $key): array => ["config.{$key}" => $messages])
                ->all());
        }

        return $validator->validated();
    }

    private function uniqueSlug(string $base): string
    {
        $slug = $base;
        $counter = 2;

        while ($this->rules->findBySlug($slug) !== null) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
