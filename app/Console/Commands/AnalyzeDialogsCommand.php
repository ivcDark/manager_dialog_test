<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Dialog;
use App\Services\AnalysisService;
use Illuminate\Console\Command;

final class AnalyzeDialogsCommand extends Command
{
    protected $signature = 'dialogs:analyze {dialog? : ID конкретного диалога}';

    protected $description = 'Запустить анализ диалогов по активным правилам';

    public function handle(AnalysisService $analysis): int
    {
        $dialogId = $this->argument('dialog');

        if ($dialogId !== null) {
            $dialog = Dialog::query()->findOrFail((int) $dialogId);
            $findings = $analysis->analyze($dialog);

            $this->info(sprintf('Диалог #%d: найдено %d событий.', $dialog->id, count($findings)));

            return self::SUCCESS;
        }

        $result = $analysis->analyzeAll();

        $this->info(sprintf(
            'Проанализировано диалогов: %d, найдено событий: %d.',
            $result['dialogs'],
            $result['events'],
        ));

        return self::SUCCESS;
    }
}
