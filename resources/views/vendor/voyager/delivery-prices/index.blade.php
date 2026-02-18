@extends('voyager::master')
@section('page_title', 'Тарифы доставки')
@section('content')
@php
    $zoneNames = [
        'standard' => 'Стандарт',
        'small_city' => 'Малые города',
        'remote' => 'Отдаленные',
    ];
@endphp
<div class="page-content container-fluid">
    <div class="row">
        <div class="col-md-12">
            <h1 class="page-title">
                <i class="voyager-truck"></i>
                Тарифы доставки
            </h1>
        </div>
    </div>
    <form method="POST" action="{{ route('admin.delivery-prices.update') }}">
        @csrf
        <div class="panel panel-bordered">
            <div class="panel-body">
                <table class="table table-bordered text-center">
                    <thead>
                        <tr>
                            <th class="text-center align-middle">Сумма заказа</th>
                            @foreach ($zones as $zone)
                                <th>
                                    {{ $zoneNames[$zone->code] ?? $zone->code }}
                                    <br>
                                    <small>
                                        {{ $zone->min_sum }} – {{ $zone->max_sum ?? '∞' }} тг
                                    </small>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($intervals as $interval)
                            <tr>
                                <td>
                                    {{ $interval->min_order_sum }}
                                    –
                                    {{ $interval->max_order_sum ?? '∞' }} тг
                                </td>
                                @foreach ($zones as $zone)
                                    @php
                                        $key = $interval->id . '_' . $zone->id;
                                        $value = $prices[$key]->delivery_price ?? '';
                                    @endphp
                                    <td>
                                        <input
                                            type="number"
                                            class="form-control text-center"
                                            name="prices[{{ $interval->id }}][{{ $zone->id }}]"
                                            value="{{ $value }}"
                                        >
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <button class="btn btn-primary">
                    Сохранить
                </button>
            </div>
        </div>
    </form>
</div>
@endsection