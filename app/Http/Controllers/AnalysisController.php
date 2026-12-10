<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Dialog;
use App\Services\AnalysisService;
use Illuminate\Http\RedirectResponse;

final class AnalysisController extends Controller
{
    public function __construct(
        private readonly AnalysisService $analysis,
    ) {}

    /** Перезапустить анализ одного диалога. */
    public function analyzeDialog(Dialog $dialog): RedirectResponse
    {
        $findings = $this->analysis->analyze($dialog);

        return back()->with('success', sprintf(
            'Анализ диалога #%d перезапущен: найдено %d событий.',
            $dialog->id,
            count($findings),
        ));
    }

    /** Перезапустить анализ всех диалогов. */
    public function analyzeAll(): RedirectResponse
    {
        $result = $this->analysis->analyzeAll();

        return back()->with('success', sprintf(
            'Проанализировано диалогов: %d, найдено событий: %d.',
            $result['dialogs'],
            $result['events'],
        ));
    }
}
