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

                        <td>{{ number_format($order->total, 0, '.', ' ') }}</td>
                        <td>{{ number_format($order->bonus_used, 0, '.', ' ') }}</td>
                        <td>{{ number_format($order->delivery_price, 0, '.', ' ') }}</td>
                        <td><b>{{ number_format($order->paid_money, 0, '.', ' ') }}</b></td>
                        <td>{{ number_format($order->cashback_earned, 0, '.', ' ') }}</td>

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
                @endforeach
                </tbody>
            </table>

            {{-- Пагинация --}}
            <div class="text-center">
                {{ $dataTypeContent->appends(request()->query())->links() ?? '' }}
            </div>

        </div>
    </div>

</div>


{{-- 🔥 ВСЕ МОДАЛКИ ВНЕ ТАБЛИЦЫ --}}
@foreach($dataTypeContent as $order)
<div class="modal fade" id="productsModal{{ $order->id }}" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="modal-header">
                <h4>Заказ #{{ $order->id }}</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>

            <div class="modal-body">

                {{-- Товары --}}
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
                    @forelse($order->products as $item)
                        <tr>
                            <td>
                                {{ $item->product->name ?? $item->product_name ?? 'Товар' }}
                            </td>
                            <td>{{ $item->quantity }}</td>
                            <td>{{ number_format($item->price, 0, '.', ' ') }}</td>
                            <td>{{ number_format($item->price * $item->quantity, 0, '.', ' ') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center">Нет товаров</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>

                <hr>

                {{-- Финансы --}}
                @php
                    $discount = $order->total - ($order->paid_money + $order->bonus_used);
                @endphp

                <div style="font-size:15px;">
                    <p>Сумма заказа: {{ number_format($order->total, 0, '.', ' ') }}</p>
                    <p>Скидка: {{ number_format($discount, 0, '.', ' ') }}</p>
                    <p>Бонусы: {{ number_format($order->bonus_used, 0, '.', ' ') }}</p>
                    <p>Доставка: {{ number_format($order->delivery_price, 0, '.', ' ') }}</p>

                    <hr>

                    <p><b>Получено денег: {{ number_format($order->paid_money, 0, '.', ' ') }}</b></p>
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

@endsection