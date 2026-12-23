<h2>Top 5 Customers by Usage (this cycle)</h2>
<table>
    <tr><th>Customer</th><th class="num">Usage</th><th class="num">% of Allowance</th></tr>
    @forelse ($customers as $c)
        <tr>
            <td>{{ $c['customer'] }}</td>
            <td class="num">{{ number_format($c['usage']) }}</td>
            <td class="num">{{ $c['percent_of_allowance'] !== null ? round($c['percent_of_allowance']).'%' : '—' }}</td>
        </tr>
    @empty
        <tr><td colspan="3" class="muted">No usage yet this month.</td></tr>
    @endforelse
</table>
<p class="muted" style="font-size:12px">… (top 5, sorted desc.)</p>