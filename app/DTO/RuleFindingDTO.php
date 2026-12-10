<?php

declare(strict_types=1);

namespace App\DTO;

use App\Enums\Severity;

/**
 * Результат работы одного правила: найденное событие до сохранения в БД.
 */
final readonly class RuleFindingDTO
{
    public function __construct(
        public string $ruleSlug,
        public string $ruleName,
        public Severity $severity,
        public string $title,
        public string $description,
        public ?int $referenceMessageId = null,
        public array $relatedMessageIds = [],
        public array $payload = [],
    ) {}

    public static function make(
        RuleContext $context,
        string $title,
        string $description,
        ?int $referenceMessageId = null,
        array $relatedMessageIds = [],
        array $payload = [],
    ): self {
        return new self(
            ruleSlug: $context->slug,
            ruleName: $context->name,
            severity: $context->severity,
            title: $title,
            description: $description,
            referenceMessageId: $referenceMessageId,
            relatedMessageIds: array_values(array_unique($relatedMessageIds)),
            payload: $payload,
        );
    }

    /** @return array<string, mixed> */
    public function toArray(int $dialogId, ?int $ruleId): array
    {
        $now = now();

        return [
            'dialog_id' => $dialogId,
            'rule_id' => $ruleId,
            'rule_slug' => $this->ruleSlug,
            'rule_name' => $this->ruleName,
            'severity' => $this->severity->value,
            'title' => $this->title,
            'description' => $this->description,
            'reference_message_id' => $this->referenceMessageId,
            'related_message_ids' => json_encode($this->relatedMessageIds),
            'payload' => json_encode($this->payload),
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
}
