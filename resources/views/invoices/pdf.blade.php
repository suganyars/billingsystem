<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #222;
        }

        h1 {
            margin: 0 0 4px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }

        th,
        td {
            border: 1px solid #ccc;
            padding: 6px;
            text-align: left;
        }

        th {
            background: #f0f0f0;
        }

        .right {
            text-align: right;
        }

        .total td {
            font-size: 13px;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <h1>Invoice #{{ $inv->id }}</h1>
    <p>
        <strong>{{ $inv->merchant }}</strong><br>
        Billed to: {{ $inv->customer }}<br>
        Period: {{ $inv->period_start }} to {{ $inv->period_end }}
    </p>

 <table>
    <tr>
        <th>Plan</th>
        <th>Period</th>
        <th>Charge</th>
        <th class="right">Units used</th>
        <th class="right">Included</th>
        <th class="right">Extra units</th>
        <th class="right">Rate (₹/unit)</th>
        <th class="right">Amount (₹)</th>
    </tr>
    @foreach ($lines->groupBy('subscription_segment_id') as $group)
        @php
            $base = $group->firstWhere('type', 'base');
            $extra = $group->firstWhere('type', 'extra_base');
            $over = $group->firstWhere('type', 'overage');
            $unitPrice = $base->included_units > 0 ? $base->amount / $base->included_units : 0;
        @endphp
        <tr>
            <td><strong>{{ $base->description }}</strong></td>
            <td>{{ $base->period_start }} to {{ $base->period_end }}</td>
            <td>Plan price</td>
            <td class="right">{{ number_format($base->units_used) }}</td>
            <td class="right">{{ number_format($base->included_units) }}</td>
            <td class="right"></td>
            <td class="right"></td>
            <td class="right">{{ number_format((float) $base->amount, 2) }}</td>
        </tr>
        <tr>
            <td></td>
            <td></td>
            <td>Extra units (base)</td>
            <td class="right"></td>
            <td class="right"></td>
            <td class="right">{{ number_format($extra->units ?? 0) }}</td>
            <td class="right">{{ number_format((float) $unitPrice, 2) }}</td>
            <td class="right">{{ number_format((float) ($extra->amount ?? 0), 2) }}</td>
        </tr>
        <tr>
            <td></td>
            <td></td>
            <td>Extra units (overage)</td>
            <td class="right"></td>
            <td class="right"></td>
            <td class="right">{{ number_format($over->units) }}</td>
            <td class="right">{{ number_format((float) ($base->overage_rate ?? 0), 2) }}</td>
            <td class="right">{{ number_format((float) $over->amount, 2) }}</td>
        </tr>
    @endforeach
    <tr class="total">
        <td colspan="7" class="right">Total</td>
        <td class="right">{{ number_format((float) $inv->total, 2) }}</td>
    </tr>
</table>
</body>

</html>