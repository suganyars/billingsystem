<?php

namespace App\Services;

use App\Models\Plan;
use Illuminate\Support\Facades\Cache;

class PlanCache
{
    public static function get(int $id): array
    {
        return Cache::remember("plan:$id", 600, // 10 minutes
            fn () => Plan::findOrFail($id)->toArray());
    }

    public static function forget(int $id): void
    {
        Cache::forget("plan:$id");
    }
}