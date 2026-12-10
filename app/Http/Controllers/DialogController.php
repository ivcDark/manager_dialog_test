<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\DialogListResource;
use App\Http\Resources\DialogResource;
use App\Services\DialogService;
use Inertia\Inertia;
use Inertia\Response;

final class DialogController extends Controller
{
    public function __construct(
        private readonly DialogService $dialogs,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Dialogs/Index', [
            'dialogs' => DialogListResource::collection(
                $this->dialogs->paginateForList(),
            ),
        ]);
    }

    public function show(int $id): Response
    {
        return Inertia::render('Dialogs/Show', [
            'dialog' => new DialogResource($this->dialogs->findForShow($id)),
        ]);
    }
}
