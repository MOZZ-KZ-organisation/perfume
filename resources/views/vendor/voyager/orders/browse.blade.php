@extends('voyager::master')

@section('content')

<div class="page-content browse container-fluid">

    <h1 class="page-title">
        <i class="voyager-basket"></i> Заказы
    </h1>

    <div class="panel panel-bordered">
        <div class="panel-body">

            <table class="table table-hover">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Клиент</th>
                    <th>Телефон</th>
                    <th>Сумма</th>
                    <th>Бонусы</th>
                    <th>Доставка</th>
                    <th>Оплачено</th>
                    <th>Кэшбэк</th>
                    <th>ПВЗ</th>
                    <th>Адрес</th>
                    <th>Статус</th>
                    <th>Дата</th>
                    <th>Товары</th>
                </tr>
                </thead>

                <tbody>
                @foreach($dataTypeContent as $order)
                    <tr>
                        <td>{{ $order->id }}</td>
                        <td>{{ $order->user->name ?? '-' }}</td>
                        <td>{{ $order->user->phone ?? '-' }}</td>

                        <td>{{ $order->total }}</td>
                        <td>{{ $order->bonus_used }}</td>
                        <td>{{ $order->delivery_price }}</td>
                        <td><b>{{ $order->paid_money }}</b></td>
                        <td>{{ $order->cashback_earned }}</td>
                        <td>
                            {{ $order->pickupPoint->name ?? 'Нет данных' }}
                        </td>
                        <td>
                            {{ $order->address->full_address ?? 'Нет данных' }}
                        </td>
                        <td>
                            <span class="label label-success">
                                {{ $order->status }}
                            </span>
                        </td>

                        <td>{{ $order->created_at }}</td>

                        <td>
                            <button
                                class="btn btn-primary btn-sm"
                                data-toggle="modal"
                                data-target="#productsModal{{ $order->id }}">
                                Товары
                            </button>
                        </td>
                    </tr>

                    {{-- МОДАЛКА --}}
                    <div class="modal fade" id="productsModal{{ $order->id }}">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">

                                <div class="modal-header">
                                    <h4>Заказ #{{ $order->id }}</h4>
                                </div>

                                <div class="modal-body">

                                    <table class="table table-bordered">
                                        <thead>
                                        <tr>
                                            <th>Товар</th>
                                            <th>Кол-во</th>
                                            <th>Цена</th>
                                            <th>Сумма</th>
                                        </tr>
                                        </thead>

                                        <tbody>
                                        @foreach($order->products as $item)
                                            <tr>
                                                <td>{{ $item->product->name ?? 'Товар' }}</td>
                                                <td>{{ $item->quantity }}</td>
                                                <td>{{ $item->price }}</td>
                                                <td>{{ $item->price * $item->quantity }}</td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>

                                    <hr>

                                    @php
                                        $discount = $order->total - ($order->paid_money + $order->bonus_used);
                                    @endphp

                                    <div style="font-size:16px;">
                                        <p>Сумма заказа: {{ $order->total }}</p>
                                        <p>Скидка: {{ $discount }}</p>
                                        <p>Бонусы: {{ $order->bonus_used }}</p>
                                        <p>Доставка: {{ $order->delivery_price }}</p>

                                        <hr>

                                        <p><b>Получено денег: {{ $order->paid_money }}</b></p>
                                    </div>

                                </div>

                                <div class="modal-footer">
                                    <button class="btn btn-default" data-dismiss="modal">
                                        Закрыть
                                    </button>
                                </div>

                            </div>
                        </div>
                    </div>

                @endforeach
                </tbody>

            </table>

        </div>
    </div>

</div>

@endsection