<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UsageTest extends TestCase
{
    use RefreshDatabase;

    public function test_retry_is_not_counted_twice(): void
    {
        $m = DB::table('merchants')->insertGetId(['name' => 'Acme']);
        DB::table('api_keys')->insert(['merchant_id' => $m, 'key_hash' => hash('sha256', 'secret123')]);
        $c = DB::table('customers')->insertGetId(['merchant_id' => $m, 'name' => 'Beta']);

        $body = ['customer_id' => $c, 'idempotency_key' => 'evt-001', 'units' => 5];

        $this->withToken('secret123')->postJson('/api/usage', $body)->assertCreated();
        $this->withToken('secret123')->postJson('/api/usage', $body)->assertOk();

        $this->assertDatabaseCount('usage_events', 1);
    }
}