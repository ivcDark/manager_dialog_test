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
 * Возражение клиента: в сообщении клиента встречается маркер возражения
 * («дорого», «подумаю», «конкуренты» и т.п.).
 */
final class ClientObjectionRule implements RuleHandlerInterface
{
    public const DEFAULT_KEYWORDS = [
        'дорого', 'дороговато', 'подумаю', 'нет денег', 'не интересно',
        'не надо', 'не хочу', 'жалко', 'конкурент', 'подешевле',
        'бесплатно', 'не готов', 'откажусь', 'нет смысла', 'дороже',
    ];

    public static function key(): string
    {
        return 'client_objection';
    }

    public static function typeName(): string
    {
        return 'Возражение клиента';
    }

    public static function typeDescription(): string
    {
        return 'Ищет в сообщениях клиента маркеры возражений (цена, сомнения, сравнение с конкурентами). Список слов настраивается.';
    }

    public static function configFields(): array
    {
        return [
            new RuleConfigFieldDTO(
                key: 'keywords',
                label: 'Маркеры возражений',
                type: RuleConfigFieldDTO::TYPE_LIST,
                default: self::DEFAULT_KEYWORDS,
                help: 'Слова или фразы (в нижнем регистре), каждое с новой строки.',
            ),
            new RuleConfigFieldDTO(
                key: 'max_findings',
                label: 'Максимум событий на диалог',
                type: RuleConfigFieldDTO::TYPE_NUMBER,
                default: 5,
                help: 'Ограничение, чтобы болтливые диалогы не порождали сотни событий.',
            ),
        ];
    }

    public static function defaultConfig(): array
    {
        return ['keywords' => self::DEFAULT_KEYWORDS, 'max_findings' => 5];
    }

    public static function configRules(): array
    {
        return [
            'keywords' => ['required', 'array', 'min:1'],
            'keywords.*' => ['required', 'string', 'min:2', 'max:100'],
            'max_findings' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }

    public function analyze(Dialog $dialog, RuleContext $context): array
    {
        $keywords = array_map(
            static fn (mixed $word): string => mb_strtolower((string) $word),
            $context->config['keywords'] ?? self::DEFAULT_KEYWORDS,
        );
        $maxFindings = (int) ($context->config['max_findings'] ?? 5);

        $findings = [];

        /** @var Message $message */
        foreach ($dialog->messages->values() as $index => $message) {
            if (count($findings) >= $maxFindings) {
                break;
            }

            if (! $message->sender->isClient()) {
                continue;
            }

            $matched = $this->matchKeyword($message->body, $keywords);

            if ($matched === null) {
                continue;
            }

            $findings[] = RuleFindingDTO::make(
                context: $context,
                title: 'Возможное возражение клиента',
                description: sprintf(
                    'В сообщении клиента №%d обнаружен маркер «%s»: «%s».',
                    $index + 1,
                    $matched,
                    $this->excerpt($message->body),
                ),
                referenceMessageId: $message->id,
                relatedMessageIds: [$message->id],
                payload: [
                    'keyword' => $matched,
                    'message_number' => $index + 1,
                    'message_excerpt' => $this->excerpt($message->body, 120),
                ],
            );
        }

        return $findings;
    }

    /** @param array<int, string> $keywords */
    private function matchKeyword(string $body, array $keywords): ?string
    {
        $haystack = mb_strtolower($body);

        foreach ($keywords as $keyword) {
            if (mb_strpos($haystack, $keyword) !== false) {
                return $keyword;
            }
        }

        return null;
    }

    private function excerpt(string $body, int $limit = 80): string
    {
        $body = trim(preg_replace('/\s+/u', ' ', $body) ?? $body);

        if (mb_strlen($body) <= $limit) {
            return $body;
        }

        return mb_substr($body, 0, $limit - 1).'…';
    }
}
