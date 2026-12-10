<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Analysis\RuleRegistry;
use App\Models\AnalysisRule;
use Illuminate\Database\Seeder;

/**
 * Создаёт по одному правилу для каждого зарегистрированного обработчика.
 * Идемпотентно: существующие правила (возможно, отредактированные
 * пользователем) не трогает — заполняет только отсутствующие.
 */
final class RuleSeeder extends Seeder
{
    public function run(): void
    {
        /** @var RuleRegistry $registry */
        $registry = app(RuleRegistry::class);

        $defaults = [
            'slow_response' => ['severity' => 'medium'],
            'client_silence' => ['severity' => 'high'],
            'client_objection' => ['severity' => 'low'],
            'unanswered_question' => ['severity' => 'medium'],
            'no_next_step' => ['severity' => 'medium'],
        ];

        foreach ($registry->all() as $key => $handler) {
            if (AnalysisRule::query()->where('handler', $key)->exists()) {
                continue;
            }

            AnalysisRule::query()->create([
                'slug' => $key,
                'name' => $handler::typeName(),
                'description' => $handler::typeDescription(),
                'severity' => $defaults[$key]['severity'] ?? 'medium',
                'handler' => $key,
                'config' => $handler::defaultConfig(),
                'is_active' => true,
            ]);
        }
    }
}
