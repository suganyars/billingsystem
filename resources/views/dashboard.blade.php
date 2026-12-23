@extends('layouts.app')

@section('title', 'Merchant Dashboard — '.$d['merchant'])

@section('content')
    <div class="head">
        <h1>Merchant Dashboard — {{ $d['merchant'] }}</h1>
        <small>Updated every 5 minutes</small>
    </div>

    @include('dashboard._cards', ['d' => $d])

    <div class="grid">
        <div>
            @include('dashboard._top-customers', ['customers' => $d['top_customers']])
            @include('dashboard._trend', ['trend' => $d['trend']])
        </div>

        <div>
            @include('dashboard._churn', ['risk' => $d['churn_risk']])
            @include('dashboard._status')
        </div>
    </div>
@endsection