<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MessageSender;
use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use HasFactory;

    protected $fillable = [
        'dialog_id',
        'sender',
        'body',
        'sent_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'sender' => MessageSender::class,
            'sent_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Dialog, $this> */
    public function dialog(): BelongsTo
    {
        return $this->belongsTo(Dialog::class);
    }
}
