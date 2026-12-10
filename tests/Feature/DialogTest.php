<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DialogResult;
use App\Enums\MessageSender;
use App\Models\Dialog;
use App\Models\Message;
use App\Models\User;
use App\Services\AnalysisService;
use Database\Seeders\RuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class DialogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new RuleSeeder)->run();
    }

    public function test_dialogs_page_shows_seeded_dialogs(): void
    {
        $manager = User::factory()->create();
        $dialog = Dialog::factory()->create([
            'manager_id' => $manager->id,
            'client_name' => 'Тестовый Клиент',
        ]);

        $this->actingAs($manager)
            ->get('/dialogs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dialogs/Index')
                ->has('dialogs.data', 1)
                ->where('dialogs.data.0.client_name', $dialog->client_name)
            );
    }

    public function test_dialog_page_shows_messages_events_and_numbers(): void
    {
        $manager = User::factory()->create();
        $dialog = Dialog::factory()->create([
            'manager_id' => $manager->id,
            'result' => DialogResult::NO_SALE,
        ]);

        Message::factory()->for($dialog)->create([
            'sender' => MessageSender::CLIENT,
            'body' => 'Первое сообщение',
            'sent_at' => now()->subHour(),
        ]);
        Message::factory()->for($dialog)->create([
            'sender' => MessageSender::MANAGER,
            'body' => 'Ответ менеджера',
            'sent_at' => now()->subHour()->addMinutes(45), // slow_response > 30 мин
        ]);

        app(AnalysisService::class)->analyze($dialog);

        $this->actingAs($manager)
            ->get("/dialogs/{$dialog->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dialogs/Show')
                ->where('dialog.messages', fn ($messages): bool => $messages->count() === 2
                    && $messages[0]['number'] === 1
                    && $messages[1]['number'] === 2
                    && $messages[1]['sender'] === 'manager')
                ->where('dialog.events', fn ($events): bool => $events->count() > 0)
                ->where('dialog.events_count', fn (int $count): bool => $count > 0)
            );
    }

    public function test_unknown_dialog_returns_404(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/dialogs/9999')
            ->assertNotFound();
    }
}
