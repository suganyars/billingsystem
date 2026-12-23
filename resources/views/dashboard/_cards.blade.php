<div class="cards">
    <div class="card blue">
        <small>Current Cycle Usage</small>
        <strong>{{ number_format($d['summary']['used']) }} / {{ number_format($d['summary']['allowance']) }} units</strong>
    </div>
    <div class="card orange">
        <small>Projected Overage Revenue</small>
        <strong>₹ {{ number_format((float) $d['projected_overage_revenue'], 2) }}</strong>
    </div>
    <div class="card green">
        <small>Active Plan</small>
        <strong>{{ $d['plan'] }}</strong>
    </div>
</div>