<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\AnalysisEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AnalysisEvent */
final class EventResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'severity' => $this->severity->value,
            'severity_label' => $this->severity->label(),
            'rule' => [
                'slug' => $this->rule_slug,
                'name' => $this->rule_name,
            ],
            'reference_message_id' => $this->reference_message_id,
            'related_message_ids' => $this->related_message_ids ?? [],
            'payload' => $this->payload ?? [],
        ];
    }
}
