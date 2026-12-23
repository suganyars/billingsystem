<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UsageController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'customer_id' => ['required', 'integer'],
            'idempotency_key' => ['required', 'string', 'max:64'],
            'units' => ['required', 'integer', 'min:1', 'max:1000000'],
            // Current month (UTC) only, so closed cycles stay unchanged.
            'used_on' => [
                'sometimes',
                'date_format:Y-m-d',
                'after_or_equal:' . now()->startOfMonth()->toDateString(),
                'before_or_equal:' . now()->toDateString()
            ],
        ]);

        $merchantId = $request->attributes->get('merchant_id');

        $owns = DB::table('customers')
            ->where('id', $data['customer_id'])
            ->where('merchant_id', $merchantId)
            ->exists();

        abort_unless($owns, 404, 'Customer not found.');

        $usageDate = $data['used_on'] ?? now()->toDateString();

        $inserted = DB::transaction(function () use ($merchantId, $data, $usageDate) {
            $inserted = DB::table('usage_events')->insertOrIgnore([
                'merchant_id' => $merchantId,
                'customer_id' => $data['customer_id'],
                'idempotency_key' => $data['idempotency_key'],
                'units' => $data['units'],
                'usage_date' => $usageDate,
            ]);

            // Only a new event adds to the daily total, so a retry never double-counts
            if ($inserted) {
                DB::table('daily_usage')->upsert(
                    [
                        [
                            'merchant_id' => $merchantId,
                            'customer_id' => $data['customer_id'],
                            'usage_date' => $usageDate,
                            'units' => $data['units'],
                        ]
                    ],
                    ['customer_id', 'usage_date'],
                    ['units' => DB::raw('daily_usage.units + ' . (int) $data['units'])]
                );
            }

            return $inserted;
        });

        if ($inserted) {
            return response()->json(['status' => 'recorded'], 201);
        }

        $original = DB::table('usage_events')
            ->where('merchant_id', $merchantId)
            ->where('idempotency_key', $data['idempotency_key'])
            ->first();

        // Same key with different data is a client bug, not a retry.
        $same = $original
            && (int) $original->customer_id === (int) $data['customer_id']
            && (int) $original->units === (int) $data['units']
            && (!isset($data['used_on']) || str_starts_with($original->usage_date, $data['used_on']));

        abort_unless($same, 409, 'Idempotency key already used with different data.');


        return response()->json(['status' => 'duplicate']);
    }
}
