<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Severity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnalysisRule extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'description',
        'severity',
        'handler',
        'config',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'config' => 'array',
            'is_active' => 'boolean',
            'severity' => Severity::class,
        ];
    }

    /** @param Builder<static> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** @return HasMany<AnalysisEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(AnalysisEvent::class, 'rule_id');
    }
}
