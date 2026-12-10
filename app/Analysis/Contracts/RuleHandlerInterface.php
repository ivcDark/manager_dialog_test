<?php

declare(strict_types=1);

namespace App\Analysis\Contracts;

use App\DTO\RuleConfigFieldDTO;
use App\DTO\RuleContext;
use App\DTO\RuleFindingDTO;
use App\Models\Dialog;

/**
 * Контракт обработчика правила анализа диалога.
 *
 * Новый тип правила добавляется без изменения остального кода:
 * 1. Создать класс, реализующий этот интерфейс, в app/Analysis/Rules.
 * 2. Зарегистрировать его в config/analysis.php.
 * 3. Создать запись в таблице analysis_rules (вручную или через раздел
 *    «Правила» в интерфейсе).
 *
 * Вся настройка (пороги, списки слов, критичность) — данные в БД,
 * поэтому обработчики не должны хардкодить параметры анализа.
 */
interface RuleHandlerInterface
{
    /** Уникальный ключ обработчика (используется в колонке handler). */
    public static function key(): string;

    /** Название типа правила (для формы создания правила). */
    public static function typeName(): string;

    /** Что детектирует правило (подсказка в интерфейсе). */
    public static function typeDescription(): string;

    /** @return array<int, RuleConfigFieldDTO> Метаданные полей конфигурации. */
    public static function configFields(): array;

    /** @return array<string, mixed> Значения конфигурации по умолчанию. */
    public static function defaultConfig(): array;

    /**
     * Правила валидации конфигурации (синтаксис Laravel Validator),
     * ключи — поля конфигурации.
     *
     * @return array<string, array<int, string>>
     */
    public static function configRules(): array;

    /**
     * Проанализировать диалог и вернуть найденные события.
     * Обработчик не должен обращаться к БД: все данные — в загруженных
     * связях диалога (messages), поэтому он легко тестируется в памяти.
     *
     * @return array<int, RuleFindingDTO>
     */
    public function analyze(Dialog $dialog, RuleContext $context): array;
}
