<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Dialog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface DialogRepositoryInterface
{
    /**
     * Список диалогов для таблицы: с менеджером и счётчиками событий
     * по критичности, отсортированные от новых к старым.
     */
    public function paginateForList(int $perPage = 15): LengthAwarePaginator;

    /** Диалог с полной детальной выборкой (сообщения, события, менеджер). */
    public function findForShow(int $id): Dialog;
}
