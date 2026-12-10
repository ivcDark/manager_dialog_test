<?php

declare(strict_types=1);

namespace App\Services;

use App\Analysis\RuleRegistry;
use App\DTO\RuleContext;
use App\DTO\RuleFindingDTO;
use App\Models\Dialog;
use App\Repositories\Contracts\AnalysisEventRepositoryInterface;
use App\Repositories\Contracts\DialogRepositoryInterface;
use App\Repositories\Contracts\RuleRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Оркестратор анализа диалогов: гоняет активные правила по диалогу
 * и атомарно пересоздаёт его события.
 *
 * События — производные данные: их можно безопасно пересоздавать,
 * поэтому повторный анализ идемпотентен (delete + insert в транзакции).
 */
final class AnalysisService
{
    public function __construct(
        private readonly RuleRepositoryInterface $rules,
        private readonly AnalysisEventRepositoryInterface $events,
        private readonly DialogRepositoryInterface $dialogs,
        private readonly RuleRegistry $registry,
    ) {}

    /**
     * Проанализировать один диалог.
     *
     * @return array<int, RuleFindingDTO> найденные события
     */
    public function analyze(Dialog $dialog): array
    {
        return DB::transaction(function () use ($dialog): array {
            $dialog->loadMissing(['messages' => fn ($query) => $query->orderBy('sent_at')->orderBy('id')]);

            $this->events->deleteForDialog($dialog->id);

            $rows = [];
            $findings = [];

            foreach ($this->rules->active() as $rule) {
                if (! $this->registry->has($rule->handler)) {
                    // Правило ссылается на удалённый обработчик — пропускаем,
                    // чтобы один «битый» тип не ломал анализ остальных.
                    continue;
                }

                $context = RuleContext::fromRule($rule);

                foreach ($this->registry->get($rule->handler)->analyze($dialog, $context) as $finding) {
                    $findings[] = $finding;
                    $rows[] = $finding->toArray($dialog->id, $rule->id);
                }
            }

            $this->events->insertMany($rows);

            return $findings;
        });
    }

    /**
     * Проанализировать все диалоги.
     *
     * @return array{dialogs: int, events: int}
     */
    public function analyzeAll(): array
    {
        $dialogs = 0;
        $events = 0;

        foreach ($this->allDialogs() as $dialog) {
            try {
                $events += count($this->analyze($dialog));
                $dialogs++;
            } catch (Throwable $exception) {
                report($exception);
                // Один проблемный диалог не должен останавливать анализ остальных.
            }
        }

        return ['dialogs' => $dialogs, 'events' => $events];
    }

    /** @return iterable<Dialog> */
    private function allDialogs(): iterable
    {
        return Dialog::query()->orderBy('id')->cursor();
    }
}
