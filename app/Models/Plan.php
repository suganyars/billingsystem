<?php

namespace App\Models;

use App\Services\PlanCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Plan extends Model
{
    protected $guarded = []; // validate input before saving

    protected static function booted(): void
    {
        $forget = fn (Plan $plan) => DB::afterCommit(fn () => PlanCache::forget($plan->id));

        static::saved($forget);
        static::deleted($forget);
    }
}