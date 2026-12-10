<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MessageSender;
use App\Models\AnalysisEvent;
use App\Models\AnalysisRule;
use App\Models\Dialog;
use App\Models\Message;
use App\Models\User;
use App\Services\AnalysisService;
use Database\Seeders\RuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AnalysisServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new RuleSeeder)->run();
    }

    public function test_analysis_creates_events_and_is_idempotent(): void
    {
        $dialog = $this->makeSlowDialog();

        /** @var AnalysisService $analysis */
        $analysis = app(AnalysisService::class);
        $first = $analysis->analyze($dialog);
        $countAfterFirst = AnalysisEvent::query()->where('dialog_id', $dialog->id)->count();

        $second = $analysis->analyze($dialog);
        $countAfterSecond = AnalysisEvent::query()->where('dialog_id', $dialog->id)->count();

        $this->assertGreaterThan(0, count($first));
        $this->assertCount(count($first), $second);
        $this->assertSame($countAfterFirst, $countAfterSecond);
        $this->assertContains(
            'slow_response',
            AnalysisEvent::query()->where('dialog_id', $dialog->id)->pluck('rule_slug')->all(),
        );
    }

    public function test_disabled_rule_does_not_produce_events(): void
    {
        AnalysisRule::query()->where('handler', 'slow_response')->update(['is_active' => false]);

        $dialog = $this->makeSlowDialog();

        app(AnalysisService::class)->analyze($dialog);

        $this->assertSame(0, AnalysisEvent::query()
            ->where('dialog_id', $dialog->id)
            ->where('rule_slug', 'slow_response')
            ->count());
    }

    public function test_rule_config_threshold_is_respected(): void
    {
        AnalysisRule::query()->where('handler', 'slow_response')->update([
            'config' => ['threshold_minutes' => 120],
        ]);

        $dialog = $this->makeSlowDialog(); // ответ через 45 минут

        app(AnalysisService::class)->analyze($dialog);

        $this->assertSame(0, AnalysisEvent::query()
            ->where('dialog_id', $dialog->id)
            ->where('rule_slug', 'slow_response')
            ->count());
    }

    public function test_rule_with_unknown_handler_is_skipped_gracefully(): void
    {
        AnalysisRule::query()->where('handler', 'client_objection')->update(['handler' => 'ghost_handler']);

        $dialog = $this->makeSlowDialog();

        app(AnalysisService::class)->analyze($dialog);

        // Анализ прошёл, события от других правил на месте.
        $this->assertGreaterThan(0, AnalysisEvent::query()->where('dialog_id', $dialog->id)->count());
    }

    private function makeSlowDialog(): Dialog
    {
        $dialog = Dialog::factory()->create([
            'manager_id' => User::factory()->create()->id,
        ]);

        Message::factory()->for($dialog)->create([
            'sender' => MessageSender::CLIENT,
            'sent_at' => now()->subHour(),
        ]);
        Message::factory()->for($dialog)->create([
            'sender' => MessageSender::MANAGER,
            'sent_at' => now()->subMinutes(15), // ответ через 45 минут
        ]);

        return $dialog;
    }
}
