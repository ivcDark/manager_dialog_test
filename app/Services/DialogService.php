<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Dialog;
use App\Repositories\Contracts\DialogRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class DialogService
{
    public function __construct(
        private readonly DialogRepositoryInterface $dialogs,
    ) {}

    public function paginateForList(int $perPage = 15): LengthAwarePaginator
    {
        return $this->dialogs->paginateForList($perPage);
    }

    /** @throws ModelNotFoundException */
    public function findForShow(int $id): Dialog
    {
        return $this->dialogs->findForShow($id);
    }
}
