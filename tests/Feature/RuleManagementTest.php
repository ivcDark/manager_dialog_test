<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AnalysisRule;
use App\Models\User;
use Database\Seeders\RuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class RuleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new RuleSeeder)->run();

        $this->actingAs(User::factory()->create());
    }

    public function test_rules_index_renders_with_seeded_rules(): void
    {
        $this->get('/rules')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Rules/Index')
                ->has('rules', 5)
                ->has('available_handlers', 0) // все обработчики заняты сидами
            );
    }

    public function test_rule_can_be_toggled(): void
    {
        $rule = AnalysisRule::query()->where('handler', 'slow_response')->firstOrFail();

        $this->patch("/rules/{$rule->id}/toggle", ['is_active' => false])
            ->assertRedirect();

        $this->assertFalse($rule->refresh()->is_active);
    }

    public function test_rule_can_be_updated_with_valid_config(): void
    {
        $rule = AnalysisRule::query()->where('handler', 'slow_response')->firstOrFail();

        $this->put("/rules/{$rule->id}", [
            'name' => 'Контроль скорости ответа',
            'description' => 'Порог 15 минут',
            'severity' => 'high',
            'is_active' => true,
            'config' => ['threshold_minutes' => 15],
        ])->assertSessionDoesntHaveErrors();

        $rule->refresh();
        $this->assertSame('Контроль скорости ответа', $rule->name);
        $this->assertSame('high', $rule->severity->value);
        $this->assertSame(15, $rule->config['threshold_minutes']);
    }

    public function test_rule_update_rejects_invalid_config(): void
    {
        $rule = AnalysisRule::query()->where('handler', 'slow_response')->firstOrFail();

        $this->put("/rules/{$rule->id}", [
            'name' => $rule->name,
            'description' => $rule->description,
            'severity' => $rule->severity->value,
            'is_active' => true,
            'config' => ['threshold_minutes' => 0],
        ])->assertSessionHasErrors('config.threshold_minutes');
    }

    public function test_new_rule_can_be_created_from_registered_handler(): void
    {
        // Освобождаем обработчик: удаляем сидированное правило.
        AnalysisRule::query()->where('handler', 'client_objection')->delete();

        $this->get('/rules/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Rules/Form')
                ->has('handlers', 1)
                ->where('handlers.0.key', 'client_objection')
            );

        $this->post('/rules', [
            'handler' => 'client_objection',
            'name' => 'Жёсткие возражения',
            'description' => 'Только цена.',
            'severity' => 'medium',
            'is_active' => true,
            'config' => ['keywords' => ['дорого', 'скидк'], 'max_findings' => 3],
        ])->assertRedirect(route('rules.index'));

        $rule = AnalysisRule::query()->where('handler', 'client_objection')->firstOrFail();
        $this->assertSame(['дорого', 'скидк'], $rule->config['keywords']);
        $this->assertSame('client_objection', $rule->slug);
    }

    public function test_create_rejects_unknown_handler(): void
    {
        $this->post('/rules', [
            'handler' => 'unknown_handler',
            'name' => 'Несуществующее',
            'severity' => 'low',
        ])->assertSessionHasErrors('handler');
    }
}
