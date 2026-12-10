<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTO\RuleUpsertDTO;
use App\Http\Requests\Rules\StoreRuleRequest;
use App\Http\Requests\Rules\ToggleRuleRequest;
use App\Http\Requests\Rules\UpdateRuleRequest;
use App\Models\AnalysisRule;
use App\Services\RuleService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class RuleController extends Controller
{
    public function __construct(
        private readonly RuleService $rules,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Rules/Index', [
            'rules' => $this->rules->list(),
            'available_handlers' => $this->rules->availableHandlers(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Rules/Form', [
            'mode' => 'create',
            'rule' => null,
            'handlers' => $this->rules->availableHandlers(),
            'severities' => $this->rules->severityOptions(),
        ]);
    }

    public function store(StoreRuleRequest $request): RedirectResponse
    {
        $this->rules->create(RuleUpsertDTO::fromArray($request->validated()));

        return redirect()->route('rules.index')->with('success', 'Правило создано.');
    }

    public function edit(AnalysisRule $rule): Response
    {
        return Inertia::render('Rules/Form', [
            'mode' => 'edit',
            'rule' => $this->rules->toArray($rule),
            'handlers' => [],
            'severities' => $this->rules->severityOptions(),
        ]);
    }

    public function update(UpdateRuleRequest $request, AnalysisRule $rule): RedirectResponse
    {
        $this->rules->update($rule, RuleUpsertDTO::fromArray($request->validated()));

        return back()->with('success', 'Правило обновлено. Перезапустите анализ диалогов, чтобы применить изменения.');
    }

    public function toggle(ToggleRuleRequest $request, AnalysisRule $rule): RedirectResponse
    {
        $this->rules->toggle($rule, (bool) $request->validated('is_active'));

        return back()->with('success', sprintf(
            'Правило «%s» %s.',
            $rule->name,
            $rule->is_active ? 'включено' : 'выключено',
        ));
    }
}
