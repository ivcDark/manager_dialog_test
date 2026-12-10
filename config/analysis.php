<?php

declare(strict_types=1);

use App\Analysis\Rules\ClientObjectionRule;
use App\Analysis\Rules\ClientSilenceRule;
use App\Analysis\Rules\NoNextStepRule;
use App\Analysis\Rules\SlowResponseRule;
use App\Analysis\Rules\UnansweredQuestionRule;

return [
    /*
     * Реестр обработчиков правил анализа диалогов.
     * Ключ — значение колонки analysis_rules.handler.
     * Чтобы добавить новый тип правила, достаточно создать класс
     * с интерфейсом RuleHandlerInterface и добавить его сюда —
     * дальше правило создаётся из интерфейса без правок кода.
     */
    'handlers' => [
        SlowResponseRule::key() => SlowResponseRule::class,
        ClientSilenceRule::key() => ClientSilenceRule::class,
        ClientObjectionRule::key() => ClientObjectionRule::class,
        UnansweredQuestionRule::key() => UnansweredQuestionRule::class,
        NoNextStepRule::key() => NoNextStepRule::class,
    ],
];
