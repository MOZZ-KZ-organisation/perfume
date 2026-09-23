{{-- Состав заказа — та же разметка, что и в модалке на странице "Заказы" --}}
<table class="table table-bordered">
    <thead>
    <tr>
        <th>Товар</th>
        <th>Кол-во</th>
        <th>Цена (без скидки)</th>
        <th>Скидка %</th>
        <th>Цена со скидкой</th>
        <th>Сумма</th>
    </tr>
    </thead>
    <tbody>
    @foreach($order->products as $item)
        <tr>
            <td>{{ $item->product->name ?? $item->product_name ?? 'Товар' }}</td>
            <td>{{ $item->quantity }}</td>
            <td>{{ number_format($item->original_price, 0, '.', ' ') }}</td>
            <td>{{ $item->discount_percent }}%</td>
            <td>{{ number_format($item->price, 0, '.', ' ') }}</td>
            <td>{{ number_format($item->price * $item->quantity, 0, '.', ' ') }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<hr>

<div>
    <p>Сумма: {{ number_format($order->total, 0, '.', ' ') }}</p>
    <p>Бонусы примененные: {{ number_format($order->bonus_used, 0, '.', ' ') }}</p>
    <p>Доставка: {{ number_format($order->delivery_price, 0, '.', ' ') }}</p>
    <hr>
    @if($order->status != 'paid')
        <p><b style="color:red">Оплата не завершена</b></p>
    @else
        <p><b>Оплачено (включая доставку): {{ number_format($order->paid_money + $order->delivery_price, 0, '.', ' ') }}</b></p>
    @endif
    <p>Кэшбэк: {{ number_format($order->cashback_earned, 0, '.', ' ') }}</p>
</div>