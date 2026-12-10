<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Dialog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Dialog */
final class DialogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $messages = $this->messages->values();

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
            'messages' => $messages
                ->map(fn ($message, $index) => tap($message, static function ($message) use ($index): void {
                    $message->setAttribute('number', $index + 1);
                }))
                ->pipe(static fn ($messages) => MessageResource::collection($messages)),
            'events' => EventResource::collection($this->events),
            'events_count' => $this->events->count(),
        ];
    }
}
