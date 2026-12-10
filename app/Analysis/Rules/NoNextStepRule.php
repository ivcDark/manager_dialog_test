<?php

declare(strict_types=1);

namespace App\Analysis\Rules;

use App\Analysis\Contracts\RuleHandlerInterface;
use App\DTO\RuleConfigFieldDTO;
use App\DTO\RuleContext;
use App\DTO\RuleFindingDTO;
use App\Enums\DialogResult;
use App\Models\Dialog;
use App\Models\Message;

/**
 * В незавершённом диалоге менеджер не предложил следующий шаг
 * (звонок, встречу, повторный контакт).
 */
final class NoNextStepRule implements RuleHandlerInterface
{
    public const DEFAULT_KEYWORDS = [
        'перезвоню', 'созвон', 'встреч', 'звонок', 'напомню',
        'напишу вам', 'вернусь', 'уточню', 'жду от вас', 'договоримся',
        'демо', 'счёт', 'подключу',
    ];

    public static function key(): string
    {
        return 'no_next_step';
    }

    public static function typeName(): string
    {
        return 'Следующий шаг не запланирован';
    }

    public static function typeDescription(): string
    {
        return 'Проверяет, что в незавершённом диалоге менеджер предложил конкретный следующий шаг (звонок, встречу, демо, счёт). Если ни одного маркера нет — лид «повисает» без плана.';
    }

    public static function configFields(): array
    {
        return [
            new RuleConfigFieldDTO(
                key: 'next_step_keywords',
                label: 'Маркеры следующего шага',
                type: RuleConfigFieldDTO::TYPE_LIST,
                default: self::DEFAULT_KEYWORDS,
                help: 'Слова или фразы из реплик менеджера (в нижнем регистре), каждое с новой строки.',
            ),
            new RuleConfigFieldDTO(
                key: 'only_unresolved',
                label: 'Только незавершённые сделки',
                type: RuleConfigFieldDTO::TYPE_BOOLEAN,
                default: true,
                help: 'Не применять правило к диалогам с результатом «Купил».',
            ),
        ];
    }

    public static function defaultConfig(): array
    {
        return [
            'next_step_keywords' => self::DEFAULT_KEYWORDS,
            'only_unresolved' => true,
        ];
    }

    public static function configRules(): array
    {
        return [
            'next_step_keywords' => ['required', 'array', 'min:1'],
            'next_step_keywords.*' => ['required', 'string', 'min:2', 'max:100'],
            'only_unresolved' => ['required', 'boolean'],
        ];
    }

    public function analyze(Dialog $dialog, RuleContext $context): array
    {
        $onlyUnresolved = (bool) ($context->config['only_unresolved'] ?? true);

        if ($onlyUnresolved && $dialog->result === DialogResult::SALE) {
            return [];
        }

        $keywords = array_map(
            static fn (mixed $word): string => mb_strtolower((string) $word),
            $context->config['next_step_keywords'] ?? self::DEFAULT_KEYWORDS,
        );

        $managerMessages = $dialog->messages
            ->filter(static fn (Message $message): bool => ! $message->sender->isClient())
            ->values();

        foreach ($managerMessages as $message) {
            $haystack = mb_strtolower($message->body);

            foreach ($keywords as $keyword) {
                if (mb_strpos($haystack, $keyword) !== false) {
                    return [];
                }
            }
        }

        if ($managerMessages->isEmpty()) {
            return [];
        }

        $last = $managerMessages->last();

        return [
            RuleFindingDTO::make(
                context: $context,
                title: 'Следующий шаг не запланирован',
                description: 'В диалоге нет предложения следующего шага: ни звонка, ни встречи, ни повторного контакта. Лид может быть потерян.',
                referenceMessageId: $last->id,
                relatedMessageIds: $managerMessages->take(-3)->pluck('id')->all(),
                payload: [
                    'manager_messages' => $managerMessages->count(),
                    'checked_keywords' => $keywords,
                ],
            ),
        ];
    }
}
