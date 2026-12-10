<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Severity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalysisEvent extends Model
{
    protected $fillable = [
        'dialog_id',
        'rule_id',
        'rule_slug',
        'rule_name',
        'severity',
        'title',
        'description',
        'reference_message_id',
        'related_message_ids',
        'payload',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'severity' => Severity::class,
            'related_message_ids' => 'array',
            'payload' => 'array',
        ];
    }

    /** @return BelongsTo<Dialog, $this> */
    public function dialog(): BelongsTo
    {
        return $this->belongsTo(Dialog::class);
    }

    /** @return BelongsTo<AnalysisRule, $this> */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(AnalysisRule::class, 'rule_id');
    }
}
