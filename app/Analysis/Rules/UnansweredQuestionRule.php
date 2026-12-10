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
 * Вопрос клиента остался без прямого ответа: клиент задал вопрос,
 * а менеджер ответил встречным вопросом.
 */
final class UnansweredQuestionRule implements RuleHandlerInterface
{
    public static function key(): string
    {
        return 'unanswered_question';
    }

    public static function typeName(): string
    {
        return 'Вопрос без прямого ответа';
    }

    public static function typeDescription(): string
    {
        return 'Фиксирует ситуации, когда клиент задаёт вопрос, а менеджер вместо ответа задаёт свой вопрос. Прямая эвристика: оба сообщения содержат знак вопроса.';
    }

    public static function configFields(): array
    {
        return [
            new RuleConfigFieldDTO(
                key: 'max_findings',
                label: 'Максимум событий на диалог',
                type: RuleConfigFieldDTO::TYPE_NUMBER,
                default: 5,
                help: 'Ограничение на количество событий от этого правила в одном диалоге.',
            ),
        ];
    }

    public static function defaultConfig(): array
    {
        return ['max_findings' => 5];
    }

    public static function configRules(): array
    {
        return [
            'max_findings' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }

    public function analyze(Dialog $dialog, RuleContext $context): array
    {
        $maxFindings = (int) ($context->config['max_findings'] ?? 5);

        /** @var array<int, Message> $messages */
        $messages = $dialog->messages->values()->all();
        $findings = [];

        foreach ($messages as $index => $message) {
            if (count($findings) >= $maxFindings) {
                break;
            }

            $next = $messages[$index + 1] ?? null;

            if (
                $message->sender->isClient()
                && $next !== null
                && ! $next->sender->isClient()
                && $this->isQuestion($message->body)
                && $this->isQuestion($next->body)
            ) {
                $findings[] = RuleFindingDTO::make(
                    context: $context,
                    title: 'Вопрос клиента без прямого ответа',
                    description: sprintf(
                        'Клиент задал вопрос (сообщение №%d), но менеджер ответил встречным вопросом (сообщение №%d).',
                        $index + 1,
                        $index + 2,
                    ),
                    referenceMessageId: $next->id,
                    relatedMessageIds: [$message->id, $next->id],
                    payload: [
                        'client_message_number' => $index + 1,
                        'manager_message_number' => $index + 2,
                        'question_excerpt' => $this->excerpt($message->body, 120),
                    ],
                );
            }
        }

        return $findings;
    }

    private function isQuestion(string $body): bool
    {
        return mb_strpos($body, '?') !== false;
    }

    private function excerpt(string $body, int $limit = 120): string
    {
        $body = trim(preg_replace('/\s+/u', ' ', $body) ?? $body);

        if (mb_strlen($body) <= $limit) {
            return $body;
        }

        return mb_substr($body, 0, $limit - 1).'…';
    }
}
