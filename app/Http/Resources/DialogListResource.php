<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Dialog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/** @mixin Dialog */
final class DialogListResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_name' => $this->client_name,
            'client_phone' => $this->client_phone,
            'result' => [
                'value' => $this->result->value,
                'label' => $this->result->label(),
            ],
            'manager' => [
                'id' => $this->manager->id,
                'name' => $this->manager->name,
            ],
            'started_at' => $this->started_at?->toISOString(),
            'started_at_formatted' => $this->started_at?->format('d.m.Y H:i'),
            'last_message_at' => $this->whenHas(
                'last_message_at',
                fn (): string => Carbon::parse((string) $this->last_message_at)->format('d.m.Y H:i'),
            ),
            'events_count' => $this->events_count,
            'events' => [
                'high' => $this->high_events_count,
                'medium' => $this->medium_events_count,
                'low' => $this->low_events_count,
            ],
        ];
    }
}
