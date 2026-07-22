<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>Заказ #{{ $order->id }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #f5f5f7; color: #1c1c1e; }

        .header { background: #fff; border-bottom: 1px solid #e5e5ea; padding: 12px 16px; display: flex; align-items: center; gap: 12px; position: sticky; top: 0; z-index: 10; }
        .back { font-size: 24px; text-decoration: none; color: #1c1c1e; line-height: 1; }
        .header h1 { font-size: 17px; font-weight: 600; }

        .content { padding: 12px; display: flex; flex-direction: column; gap: 12px; max-width: 600px; margin: 0 auto; }

        .section { background: #fff; border-radius: 14px; padding: 16px; box-shadow: 0 1px 4px rgba(0,0,0,.06); }
        .section-title { font-size: 12px; text-transform: uppercase; color: #888; letter-spacing: .05em; margin-bottom: 12px; }

        .row { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #f2f2f7; }
        .row:last-child { border-bottom: none; }
        .row-label { font-size: 14px; color: #555; }
        .row-value { font-size: 14px; font-weight: 500; }
        .row-value.green { color: #27ae60; }
        .row-value.red   { color: #c0392b; }

        .product-item { padding: 10px 0; border-bottom: 1px solid #f2f2f7; }
        .product-item:last-child { border-bottom: none; }
        .product-name { font-size: 15px; font-weight: 500; }
        .product-meta { font-size: 13px; color: #888; margin-top: 2px; }

        .badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 13px; font-weight: 500; }
        .badge-awaiting { background: #fff3cd; color: #856404; }
        .badge-paid     { background: #d1e7dd; color: #0f5132; }
        .badge-cancelled{ background: #f8d7da; color: #842029; }
        .badge-returned { background: #e2e3e5; color: #41464b; }

        .timer-block { background: #fff3cd; border-radius: 10px; padding: 12px 16px; display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 600; color: #856404; }
        .timer-expired { background: #f8d7da; color: #842029; }

        .btn { display: block; width: 100%; padding: 14px; border: none; border-radius: 12px; font-size: 16px; font-weight: 600; cursor: pointer; text-align: center; margin-top: 8px; }
        .btn-confirm { background: #1c1c1e; color: #fff; }
        .btn-refund  { background: #f8d7da; color: #842029; }
        .btn-disabled{ background: #e5e5ea; color: #888; cursor: not-allowed; }

        .alert { padding: 12px 16px; border-radius: 10px; font-size: 14px; margin-bottom: 4px; }
        .alert-success { background: #d1e7dd; color: #0f5132; }
        .alert-error   { background: #f8d7da; color: #842029; }

        .confirm-dialog { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 100; align-items: flex-end; }
        .confirm-dialog.open { display: flex; }
        .confirm-sheet { background: #fff; border-radius: 20px 20px 0 0; padding: 24px 20px 32px; width: 100%; }
        .confirm-title { font-size: 17px; font-weight: 600; margin-bottom: 8px; }
        .confirm-text  { font-size: 14px; color: #555; margin-bottom: 20px; }
        .confirm-btns  { display: flex; gap: 10px; }
        .confirm-btns .btn { margin: 0; flex: 1; }
        .btn-cancel-dialog { background: #f2f2f7; color: #1c1c1e; }
    </style>
</head>
<body>

<div class="header">
    <a href="/admin/offline" class="back">‹</a>
    <h1>Заказ #{{ $order->id }}</h1>
</div>

<div class="content">

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-error">{{ session('error') }}</div>
@endif

{{-- Таймер --}}
@if ($order->status === 'awaiting_pickup' && $order->pickup_expires_at)
    @php
        $secsLeft = max(0, now()->diffInSeconds($order->pickup_expires_at, false));
        $hLeft = floor($secsLeft / 3600);
        $mLeft = floor(($secsLeft % 3600) / 60);
    @endphp
    <div class="timer-block {{ $secsLeft === 0 ? 'timer-expired' : '' }}"
         data-expires="{{ $order->pickup_expires_at->timestamp }}">
        ⏱ <span id="timer-text">{{ $secsLeft > 0 ? "{$hLeft}ч {$mLeft}м до истечения" : 'Время истекло' }}</span>
    </div>
@endif

{{-- Клиент --}}
<div class="section">
    <div class="section-title">Клиент</div>
    <div class="row">
        <span class="row-label">Имя</span>
        <span class="row-value">{{ $order->user->name ?? '—' }}</span>
    </div>
    <div class="row">
        <span class="row-label">Телефон</span>
        <span class="row-value">{{ $order->user->phone ?? '—' }}</span>
    </div>
    <div class="row">
        <span class="row-label">Статус</span>
        @php
            $badgeClass = match($order->status) {
                'awaiting_pickup' => 'badge-awaiting',
                'paid'            => 'badge-paid',
                'cancelled'       => 'badge-cancelled',
                'returned'        => 'badge-returned',
                default           => 'badge-awaiting',
            };
            $badgeLabel = match($order->status) {
                'awaiting_pickup' => 'Ждёт забора',
                'paid'            => 'Оплачен',
                'cancelled'       => 'Отменён',
                'returned'        => 'Возвращён',
                default           => $order->status,
            };
        @endphp
        <span class="badge {{ $badgeClass }}">{{ $badgeLabel }}</span>
    </div>
</div>

{{-- Товары --}}
<div class="section">
    <div class="section-title">Состав заказа</div>
    @foreach ($order->products as $op)
    <div class="product-item">
        <div class="product-name">{{ $op->product_name }}</div>
        <div class="product-meta">
            {{ $op->quantity }} шт × {{ number_format($op->price, 0, '.', ' ') }} ₸
            = {{ number_format($op->price * $op->quantity, 0, '.', ' ') }} ₸
        </div>
    </div>
    @endforeach
</div>

{{-- Финансы --}}
<div class="section">
    <div class="section-title">Расчёт</div>
    <div class="row">
        <span class="row-label">Сумма товаров</span>
        <span class="row-value">{{ number_format($order->total, 0, '.', ' ') }} ₸</span>
    </div>
    @if ($order->bonus_used > 0)
    <div class="row">
        <span class="row-label">Бонусная скидка</span>
        <span class="row-value red">−{{ number_format($order->bonus_used, 0, '.', ' ') }} ₸</span>
    </div>
    @endif
    <div class="row">
        <span class="row-label" style="font-weight:600">К оплате на кассе</span>
        <span class="row-value" style="font-size:18px;font-weight:700">{{ number_format($order->paid_money, 0, '.', ' ') }} ₸</span>
    </div>
    @if ($order->status === 'paid' && $order->cashback_earned > 0)
    <div class="row">
        <span class="row-label">Кэшбэк начислен</span>
        <span class="row-value green">+{{ number_format($order->cashback_earned, 0, '.', ' ') }} ₸</span>
    </div>
    @endif
</div>

{{-- Кнопки действий --}}
@if ($order->status === 'awaiting_pickup')
<button class="btn btn-confirm" onclick="openConfirm()">
    ✓ Оплата принята
</button>
@endif

@if ($order->status === 'paid')
<button class="btn btn-refund" onclick="openRefund()">
    ↩ Сделать возврат
</button>
@endif

</div>{{-- end content --}}

{{-- Диалог: подтверждение оплаты --}}
<div class="confirm-dialog" id="dialog-confirm">
    <div class="confirm-sheet">
        <div class="confirm-title">Подтвердить оплату?</div>
        <div class="confirm-text">
            Клиент оплатил <strong>{{ number_format($order->paid_money, 0, '.', ' ') }} ₸</strong> на кассе.
            @if ($order->bonus_used > 0)
                Бонусы ({{ number_format($order->bonus_used, 0, '.', ' ') }} ₸) будут списаны, кэшбэк начислен.
            @endif
        </div>
        <div class="confirm-btns">
            <button class="btn btn-cancel-dialog" onclick="closeDialog('dialog-confirm')">Отмена</button>
            <form method="POST" action="{{ url('/admin/offline/' . $order->id . '/confirm') }}" style="flex:1">
                @csrf
                <button class="btn btn-confirm" type="submit">Подтвердить</button>
            </form>
        </div>
    </div>
</div>

{{-- Диалог: возврат --}}
<div class="confirm-dialog" id="dialog-refund">
    <div class="confirm-sheet">
        <div class="confirm-title">Оформить возврат?</div>
        <div class="confirm-text">
            Кэшбэк будет отменён. Потраченные бонусы возвращены (если промо ещё активно).
        </div>
        <div class="confirm-btns">
            <button class="btn btn-cancel-dialog" onclick="closeDialog('dialog-refund')">Отмена</button>
            <form method="POST" action="{{ url('/admin/offline/' . $order->id . '/refund') }}" style="flex:1">
                @csrf
                <button class="btn btn-refund" type="submit">Возврат</button>
            </form>
        </div>
    </div>
</div>

<script>
function openConfirm() { document.getElementById('dialog-confirm').classList.add('open'); }
function openRefund()  { document.getElementById('dialog-refund').classList.add('open'); }
function closeDialog(id) { document.getElementById(id).classList.remove('open'); }

// Таймер
const timerEl = document.getElementById('timer-text');
const expiresEl = document.querySelector('[data-expires]');
if (timerEl && expiresEl) {
    function tick() {
        const left = Math.max(0, parseInt(expiresEl.dataset.expires) * 1000 - Date.now());
        const h = Math.floor(left / 3600000);
        const m = Math.floor((left % 3600000) / 60000);
        timerEl.textContent = left > 0 ? `${h}ч ${m}м до истечения` : 'Время истекло';
    }
    setInterval(tick, 30000);
    tick();
}
</script>
</body>
</html>