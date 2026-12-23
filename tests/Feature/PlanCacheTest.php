<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Services\PlanCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlanCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_plan_is_cached_and_invalidated(): void
    {
        $m = DB::table('merchants')->insertGetId(['name' => 'Acme']);
        $plan = Plan::create([
            'merchant_id' => $m, 'name' => 'Basic', 'base_price' => 1000,
            'included_units' => 10000, 'overage_rate' => 0.10,
        ]);

        PlanCache::get($plan->id); // fills the cache

        // Query builder skips model events, so the old value stays.
        DB::table('plans')->where('id', $plan->id)->update(['name' => 'Changed']);
        $this->assertSame('Basic', PlanCache::get($plan->id)['name']);

        // An Eloquent save clears the cache.
        $plan->update(['name' => 'Pro']);
        $this->assertSame('Pro', PlanCache::get($plan->id)['name']);
    }
}