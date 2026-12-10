<?php

declare(strict_types=1);

namespace App\Analysis\Rules;

use App\Analysis\Contracts\RuleHandlerInterface;
use App\DTO\RuleConfigFieldDTO;
use App\DTO\RuleContext;
use App\DTO\RuleFindingDTO;
use App\Models\Dialog;
use App\Models\Message;

/**
 * Долгий ответ менеджера: клиент написал, а менеджер ответил позже порога.
 */
final class SlowResponseRule implements RuleHandlerInterface
{
    public static function key(): string
    {
        return 'slow_response';
    }

    public static function typeName(): string
    {
        return 'Долгий ответ менеджера';
    }

    public static function typeDescription(): string
    {
        return 'Фиксирует случаи, когда менеджер отвечает клиенту позже заданного порога (в минутах) после сообщения клиента.';
    }

    public static function configFields(): array
    {
        return [
            new RuleConfigFieldDTO(
                key: 'threshold_minutes',
                label: 'Порог ответа, минут',
                type: RuleConfigFieldDTO::TYPE_NUMBER,
                default: 30,
                help: 'Максимально допустимое время ответа менеджера после сообщения клиента.',
            ),
        ];
    }

    public static function defaultConfig(): array
    {
        return ['threshold_minutes' => 30];
    }

    public static function configRules(): array
    {
        return [
            'threshold_minutes' => ['required', 'integer', 'min:1', 'max:10080'],
        ];
    }

    public function analyze(Dialog $dialog, RuleContext $context): array
    {
        $threshold = (int) ($context->config['threshold_minutes'] ?? 30);

        /** @var array<int, Message> $messages */
        $messages = $dialog->messages->values()->all();
        $findings = [];

        foreach ($messages as $index => $message) {
            if (! $message->sender->isClient()) {
                continue;
            }

            $response = $this->findNextManagerMessage($messages, $index);

            if ($response === null) {
                continue;
            }

            $minutes = (int) $message->sent_at->diffInMinutes($response->sent_at);

            if ($minutes <= $threshold) {
                continue;
            }

            $findings[] = RuleFindingDTO::make(
                context: $context,
                title: 'Долгий ответ менеджера',
                description: sprintf(
                    'Менеджер ответил через %d мин. после сообщения клиента №%d (порог — %d мин.).',
                    $minutes,
                    $index + 1,
                    $threshold,
                ),
                referenceMessageId: $response->id,
                relatedMessageIds: [$message->id, $response->id],
                payload: [
                    'minutes' => $minutes,
                    'threshold_minutes' => $threshold,
                    'client_message_number' => $index + 1,
                    'manager_message_number' => $this->indexOf($messages, $response) + 1,
                ],
            );
        }

        return $findings;
    }

    /**
     * Следующее сообщение менеджера после позиции $index,
     * пропуская подряд идущие сообщения клиента.
     *
     * @param  array<int, Message>  $messages
     */
    private function findNextManagerMessage(array $messages, int $index): ?Message
    {
        for ($i = $index + 1; $i < count($messages); $i++) {
            if (! $messages[$i]->sender->isClient()) {
                return $messages[$i];
            }
        }

        return null;
    }

    /** @param array<int, Message> $messages */
    private function indexOf(array $messages, Message $needle): int
    {
        foreach ($messages as $i => $message) {
            if ($message->id === $needle->id) {
                return $i;
            }
        }

        return -1;
    }
}
