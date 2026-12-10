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
 * Клиент перестал отвечать: последнее сообщение — от менеджера,
 * а с него прошло больше порога часов.
 */
final class ClientSilenceRule implements RuleHandlerInterface
{
    public static function key(): string
    {
        return 'client_silence';
    }

    public static function typeName(): string
    {
        return 'Клиент перестал отвечать';
    }

    public static function typeDescription(): string
    {
        return 'Фиксирует диалоги, завершившиеся сообщением менеджера, на которое клиент не ответил дольше заданного срока. По таким диалогам стоит перезванивать первым.';
    }

    public static function configFields(): array
    {
        return [
            new RuleConfigFieldDTO(
                key: 'hours_after',
                label: 'Порог молчания, часов',
                type: RuleConfigFieldDTO::TYPE_NUMBER,
                default: 4,
                help: 'Сколько часов после последнего сообщения менеджера без ответа считать клиента пропавшим.',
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
        return ['hours_after' => 4, 'only_unresolved' => true];
    }

    public static function configRules(): array
    {
        return [
            'hours_after' => ['required', 'integer', 'min:1', 'max:720'],
            'only_unresolved' => ['required', 'boolean'],
        ];
    }

    public function analyze(Dialog $dialog, RuleContext $context): array
    {
        $hours = (int) ($context->config['hours_after'] ?? 4);
        $onlyUnresolved = (bool) ($context->config['only_unresolved'] ?? true);

        if ($onlyUnresolved && $dialog->result === DialogResult::SALE) {
            return [];
        }

        /** @var Message|null $last */
        $last = $dialog->messages->last();

        if ($last === null || $last->sender->isClient()) {
            return [];
        }

        $silentHours = (int) $last->sent_at->diffInHours(now());

        if ($silentHours < $hours) {
            return [];
        }

        $number = $dialog->messages->count();

        return [
            RuleFindingDTO::make(
                context: $context,
                title: 'Клиент перестал отвечать',
                description: sprintf(
                    'Последнее сообщение — от менеджера (№%d), после него прошло больше %d ч. без ответа клиента.',
                    $number,
                    $hours,
                ),
                referenceMessageId: $last->id,
                relatedMessageIds: [$last->id],
                payload: [
                    'hours_silent' => $silentHours,
                    'threshold_hours' => $hours,
                    'last_message_number' => $number,
                ],
            ),
        ];
    }
}
