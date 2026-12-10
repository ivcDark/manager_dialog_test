<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Message */
final class MessageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->resource->getAttribute('number'),
            'sender' => $this->sender->value,
            'sender_label' => $this->sender->label(),
            'body' => $this->body,
            'sent_at' => $this->sent_at?->toISOString(),
            'sent_at_formatted' => $this->sent_at?->format('d.m.Y H:i'),
        ];
    }
}
