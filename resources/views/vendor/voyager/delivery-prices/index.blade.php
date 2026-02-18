@extends('voyager::master')
@section('page_title', 'Тарифы доставки')
@section('content')
@php
    $zoneNames = [
        'standard'   => 'Стандарт',
        'small_city' => 'Малые города',
        'remote'     => 'Отдаленные',
    ];
@endphp
<div class="page-content container-fluid">
    <div class="row">
        <h1 class="page-title">
            <i class="voyager-truck"></i>
            Тарифы доставки
        </h1>
    </div>
    <form method="POST" action="{{ route('admin.delivery-prices.update') }}">
        @csrf
        <div class="panel panel-bordered">
            <div class="panel-body">
                <table class="table table-bordered text-center align-middle">
                    <thead>
                        <tr>
                            <th class="text-center align-middle" style="width: 220px;">
                                Сумма заказа
                            </th>
                            @foreach ($zones as $zone)
                                <th class="text-center align-middle">
                                    <strong>
                                        {{ $zoneNames[$zone->code] ?? $zone->code }}
                                    </strong>
                                    <div class="d-flex gap-1 mt-2">
                                        <input
                                            type="number"
                                            class="form-control input-sm text-center"
                                            name="zones[{{ $zone->id }}][min_sum]"
                                            value="{{ $zone->min_sum }}"
                                            placeholder="от"
                                        >
                                        <input
                                            type="number"
                                            class="form-control input-sm text-center"
                                            name="zones[{{ $zone->id }}][max_sum]"
                                            value="{{ $zone->max_sum }}"
                                            placeholder="до"
                                        >
                                    </div>
                                    <small class="text-muted">
                                        пороги CDEK
                                    </small>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($intervals as $interval)
                            <tr>
                                <td class="align-middle">
                                    <div class="d-flex gap-1">
                                        <input
                                            type="number"
                                            class="form-control text-center"
                                            name="intervals[{{ $interval->id }}][min_order_sum]"
                                            value="{{ $interval->min_order_sum }}"
                                            placeholder="от"
                                        >
                                        <input
                                            type="number"
                                            class="form-control text-center"
                                            name="intervals[{{ $interval->id }}][max_order_sum]"
                                            value="{{ $interval->max_order_sum }}"
                                            placeholder="до"
                                        >
                                    </div>
                                    <small class="text-muted">
                                        диапазон заказа
                                    </small>
                                </td>
                                @foreach ($zones as $zone)
                                    @php
                                        $key = $interval->id . '_' . $zone->id;
                                        $value = $prices[$key]->delivery_price ?? '';
                                    @endphp
                                    <td class="align-middle">
                                        <input
                                            type="number"
                                            class="form-control text-center"
                                            name="prices[{{ $interval->id }}][{{ $zone->id }}]"
                                            value="{{ $value }}"
                                            placeholder="₸"
                                        >
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="text-right">
                    <button type="submit" class="btn btn-primary">
                        <i class="voyager-check"></i>
                        Сохранить
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection