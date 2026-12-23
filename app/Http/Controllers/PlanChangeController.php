<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\CarbonImmutable;
use App\Services\PlanCache;
class PlanChangeController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, int $customer)
    {
        $data = $request->validate(['plan_id' => 'required|integer']);
        $merchantId = $request->attributes->get('merchant_id');

        abort_unless(DB::table('customers')
            ->where('id', $customer)->where('merchant_id', $merchantId)
            ->exists(), 404, 'Customer not found.');

        $plan = PlanCache::get($data['plan_id']);
        abort_unless($plan['merchant_id'] == $merchantId, 404, 'Plan not found.');

        return DB::transaction(function () use ($customer, $plan) {
            $now = now();

            $sub = DB::table('subscriptions')
                ->where('customer_id', $customer)->whereNull('ends_on')
                ->lockForUpdate()->first();
            abort_unless($sub, 404, 'No active subscription.');

            $current = DB::table('subscription_segments')
                ->where('subscription_id', $sub->id)->whereNull('ends_at')->first();

            if ($current->plan_id == $plan['id']) {
                return response()->json(['status' => 'unchanged']);
            }

            DB::table('subscription_segments')->where('id', $current->id)->update([
                'ends_on' => $now->toDateString(),
                'ends_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('subscription_segments')->insert([
                'subscription_id' => $sub->id,
                'plan_id' => $plan['id'],
                'starts_on' => $now->toDateString(),
                'starts_at' => $now,
                'base_price' => $plan['base_price'],
                'included_units' => $plan['included_units'],
                'overage_rate' => $plan['overage_rate'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return response()->json(['status' => 'changed', 'effective_at' => $now->toDateTimeString()]);
        });
    }
}
