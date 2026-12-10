<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Dialog;
use App\Repositories\Contracts\DialogRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class DialogRepository implements DialogRepositoryInterface
{
    public function paginateForList(int $perPage = 15): LengthAwarePaginator
    {
        return Dialog::query()
            ->with('manager:id,name')
            ->withMax('messages as last_message_at', 'sent_at')
            ->withCount([
                'events',
                'events as high_events_count' => fn ($query) => $query->where('severity', 'high'),
                'events as medium_events_count' => fn ($query) => $query->where('severity', 'medium'),
                'events as low_events_count' => fn ($query) => $query->where('severity', 'low'),
            ])
            ->orderByDesc('started_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForShow(int $id): Dialog
    {
        return Dialog::query()
            ->with('manager:id,name')
            ->with(['messages' => fn ($query) => $query->orderBy('sent_at')->orderBy('id')])
            ->with(['events' => fn ($query) => $query->orderByRaw("CASE severity WHEN 'high' THEN 0 WHEN 'medium' THEN 1 ELSE 2 END")->orderByDesc('created_at')])
            ->findOrFail($id);
    }
}
