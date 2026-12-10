<?php

declare(strict_types=1);

namespace Tests\Unit\Analysis;

use App\Analysis\Rules\ClientObjectionRule;
use App\Analysis\Rules\ClientSilenceRule;
use App\Analysis\Rules\NoNextStepRule;
use App\Analysis\Rules\SlowResponseRule;
use App\Analysis\Rules\UnansweredQuestionRule;
use App\DTO\RuleContext;
use App\Enums\DialogResult;
use App\Enums\MessageSender;
use App\Enums\Severity;
use App\Models\Dialog;
use App\Models\Message;
use Carbon\CarbonInterface;
use Tests\TestCase;

/**
 * Тесты обработчиков правил: модели создаются в памяти без БД,
 * обработчики работают только с загруженной коллекцией сообщений.
 */
final class RulesTest extends TestCase
{
    public function test_slow_response_flags_reply_above_threshold(): void
    {
        $dialog = $this->makeDialog([
            $this->makeMessage(MessageSender::CLIENT, now()->subMinutes(60), 'Вопрос клиента'),
            $this->makeMessage(MessageSender::MANAGER, now()->subMinutes(20), 'Ответ через 40 минут'),
        ]);

        $findings = (new SlowResponseRule)->analyze($dialog, $this->context([
            'threshold_minutes' => 30,
        ]));

        $this->assertCount(1, $findings);
        $this->assertSame(40, $findings[0]->payload['minutes']);
        $this->assertSame($dialog->messages->last()->id, $findings[0]->referenceMessageId);
    }

    public function test_slow_response_ignores_fast_replies(): void
    {
        $dialog = $this->makeDialog([
            $this->makeMessage(MessageSender::CLIENT, now()->subMinutes(10), 'Вопрос'),
            $this->makeMessage(MessageSender::MANAGER, now()->subMinutes(8), 'Быстрый ответ'),
        ]);

        $findings = (new SlowResponseRule)->analyze($dialog, $this->context([
            'threshold_minutes' => 30,
        ]));

        $this->assertCount(0, $findings);
    }

    public function test_client_silence_flags_unresolved_dialog_ending_with_manager(): void
    {
        $dialog = $this->makeDialog([
            $this->makeMessage(MessageSender::CLIENT, now()->subHours(30), 'Здравствуйте!'),
            $this->makeMessage(MessageSender::MANAGER, now()->subHours(26), 'Последнее сообщение'),
        ], DialogResult::NO_SALE);

        $findings = (new ClientSilenceRule)->analyze($dialog, $this->context([
            'hours_after' => 4,
            'only_unresolved' => true,
        ]));

        $this->assertCount(1, $findings);
    }

    public function test_client_silence_skips_sales_and_active_dialogs(): void
    {
        $sold = $this->makeDialog([
            $this->makeMessage(MessageSender::MANAGER, now()->subHours(26), 'Договор отправлен'),
        ], DialogResult::SALE);

        $this->assertCount(0, (new ClientSilenceRule)->analyze($sold, $this->context([
            'hours_after' => 4, 'only_unresolved' => true,
        ])));

        $active = $this->makeDialog([
            $this->makeMessage(MessageSender::MANAGER, now()->subHour(), 'Недавний ответ'),
        ], DialogResult::NO_SALE);

        $this->assertCount(0, (new ClientSilenceRule)->analyze($active, $this->context([
            'hours_after' => 4, 'only_unresolved' => true,
        ])));
    }

    public function test_objection_detection_matches_keywords_and_respects_cap(): void
    {
        $dialog = $this->makeDialog([
            $this->makeMessage(MessageSender::CLIENT, now()->subMinutes(50), 'Это очень дорого для нас.'),
            $this->makeMessage(MessageSender::MANAGER, now()->subMinutes(49), 'Поясню стоимость.'),
            $this->makeMessage(MessageSender::CLIENT, now()->subMinutes(40), 'Подумаю, дорого и подешевле нет?'),
        ]);

        $findings = (new ClientObjectionRule)->analyze($dialog, $this->context([
            'keywords' => ['дорого', 'подумаю'],
            'max_findings' => 1,
        ]));

        $this->assertCount(1, $findings);
        $this->assertSame('дорого', $findings[0]->payload['keyword']);
    }

    public function test_unanswered_question_flags_counter_question(): void
    {
        $dialog = $this->makeDialog([
            $this->makeMessage(MessageSender::CLIENT, now()->subMinutes(10), 'А сколько стоит доставка?'),
            $this->makeMessage(MessageSender::MANAGER, now()->subMinutes(9), 'А вам на какой адрес?'),
        ]);

        $findings = (new UnansweredQuestionRule)->analyze($dialog, $this->context(['max_findings' => 5]));

        $this->assertCount(1, $findings);
    }

    public function test_unanswered_question_passes_direct_answer(): void
    {
        $dialog = $this->makeDialog([
            $this->makeMessage(MessageSender::CLIENT, now()->subMinutes(10), 'Сколько стоит доставка?'),
            $this->makeMessage(MessageSender::MANAGER, now()->subMinutes(9), 'Доставка бесплатная.'),
        ]);

        $findings = (new UnansweredQuestionRule)->analyze($dialog, $this->context(['max_findings' => 5]));

        $this->assertCount(0, $findings);
    }

    public function test_no_next_step_flags_dialog_without_follow_up(): void
    {
        $dialog = $this->makeDialog([
            $this->makeMessage(MessageSender::MANAGER, now()->subHour(), 'Ну тогда как хотите.'),
        ], DialogResult::NO_SALE);

        $findings = (new NoNextStepRule)->analyze($dialog, $this->context([
            'next_step_keywords' => ['перезвоню', 'встреч'],
            'only_unresolved' => true,
        ]));

        $this->assertCount(1, $findings);
    }

    public function test_no_next_step_passes_when_follow_up_planned(): void
    {
        $dialog = $this->makeDialog([
            $this->makeMessage(MessageSender::MANAGER, now()->subHour(), 'Перезвоню вам завтра в 11:00.'),
        ], DialogResult::NO_SALE);

        $findings = (new NoNextStepRule)->analyze($dialog, $this->context([
            'next_step_keywords' => ['перезвоню', 'встреч'],
            'only_unresolved' => true,
        ]));

        $this->assertCount(0, $findings);
    }

    /**
     * @param  array<int, Message>  $messages
     */
    private function makeDialog(array $messages, DialogResult $result = DialogResult::NO_SALE): Dialog
    {
        $dialog = new Dialog([
            'client_name' => 'Тест',
            'result' => $result->value,
            'started_at' => now()->subDay(),
        ]);
        $dialog->setRelation('messages', collect($messages)->values());

        return $dialog;
    }

    private function makeMessage(MessageSender $sender, CarbonInterface $sentAt, string $body): Message
    {
        static $nextId = 0;

        $message = new Message([
            'sender' => $sender->value,
            'body' => $body,
            'sent_at' => $sentAt,
        ]);
        $message->id = ++$nextId;

        return $message;
    }

    /** @param array<string, mixed> $config */
    private function context(array $config): RuleContext
    {
        return new RuleContext('test_rule', 'Тестовое правило', Severity::MEDIUM, $config);
    }
}
