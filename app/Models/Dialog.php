<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DialogResult;
use Database\Factories\DialogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dialog extends Model
{
    /** @use HasFactory<DialogFactory> */
    use HasFactory;

    protected $fillable = [
        'manager_id',
        'client_name',
        'client_phone',
        'result',
        'started_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'result' => DialogResult::class,
            'started_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /** @return HasMany<Message, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('sent_at')->orderBy('id');
    }

    /** @return HasMany<AnalysisEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(AnalysisEvent::class);
    }
}
