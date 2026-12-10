<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

interface AnalysisEventRepositoryInterface
{
    /** Удалить все события диалога перед повторным анализом. */
    public function deleteForDialog(int $dialogId): void;

    /**
     * Массово сохранить события (строки уже собраны сервисом анализа).
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function insertMany(array $rows): void;
}
