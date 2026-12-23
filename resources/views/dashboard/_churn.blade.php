<div class="box churn">
    <h3>⚠ Churn Risk (usage ↓ &gt;50% MoM)</h3>
    @if (count($risk))
        <ul>
            @foreach ($risk as $c)
                <li>{{ $c['customer'] }} — {{ round($c['drop_percent']) }}% drop</li>
            @endforeach
        </ul>
    @else
        <span>No customers at risk.</span>
    @endif
</div>