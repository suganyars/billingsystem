<div class="box status">
    <h3>System status (informational)</h3>
    <ul>
        <li>Plan pricing cache: {{ config('cache.default') }}, TTL 10m</li>
        <li>Dashboard cache: 5m</li>
        <li>Daily aggregation job: queued, chunked (500 customers/job)</li>
        <li>Usage endpoint: rate-limited, {{ config('billing.usage_rate_limit') }} req/min per API key</li>
    </ul>
</div>