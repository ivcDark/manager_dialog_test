<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Repositories\Contracts\AnalysisEventRepositoryInterface;
use Illuminate\Support\Facades\DB;

final class AnalysisEventRepository implements AnalysisEventRepositoryInterface
{
    public function deleteForDialog(int $dialogId): void
    {
        DB::table('analysis_events')->where('dialog_id', $dialogId)->delete();
    }

    public function insertMany(array $rows): void
    {
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('analysis_events')->insert($chunk);
        }
    }
}
