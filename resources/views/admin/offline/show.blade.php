<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>Заказ #{{ $order->id }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #eef4f4; color: #1c1c1e; min-height: 100vh; }

        /* Header */
        .header { background: #eef4f4; padding: 16px 20px 8px; display: flex; align-items: center; position: sticky; top: 0; z-index: 10; }
        .back { font-size: 26px; color: #1c1c1e; text-decoration: none; margin-right: 12px; line-height: 1; }
        .header h1 { font-size: 17px; font-weight: 600; }

        /* Content */
        .content { padding: 8px 16px 100px; display: flex; flex-direction: column; gap: 12px; max-width: 480px; margin: 0 auto; }

        /* Section card */
        .section { background: #fff; border-radius: 16px; padding: 16px; }
        .section-head { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; }
        .section-icon { width: 36px; height: 36px; border-radius: 10px; background: #e8f5f0; display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; }
        .section-title { font-size: 16px; font-weight: 600; }

        /* Rows */
        .row { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #f2f2f7; }
        .row:last-child { border-bottom: none; }
        .row-label { font-size: 14px; color: #8a9a9a; }
        .row-value { font-size: 14px; font-weight: 500; color: #1c1c1e; text-align: right; }
        .row-value.green { color: #3aaa85; }
        .row-value.red   { color: #c0392b; }
        .row-value.big   { font-size: 17px; font-weight: 700; }

        /* Badge */
        .badge { display: inline-block; padding: 3px 12px; border-radius: 20px; font-size: 13px; font-weight: 500; }
        .badge-awaiting { background: #e8f5f0; color: #3aaa85; }
        .badge-paid     { background: #e8f5f0; color: #3aaa85; }
        .badge-cancelled{ background: #fde8e8; color: #c0392b; }
        .badge-returned { background: #f0f0f0; color: #666; }

        /* Product card — серая карточка как на скрине */
        .product-card { background: #f2f4f4; border-radius: 12px; padding: 12px 14px; margin-bottom: 8px; display: flex; justify-content: space-between; align-items: flex-start; }
        .product-card:last-child { margin-bottom: 0; }
        .product-card-left .product-name { font-size: 15px; font-weight: 500; color: #1c1c1e; margin-bottom: 3px; }
        .product-card-left .product-sub  { font-size: 13px; color: #8a9a9a; }
        .product-card-right { font-size: 15px; font-weight: 600; color: #1c1c1e; white-space: nowrap; margin-left: 12px; }

        /* Timer banner */
        .timer-banner { background: #fff; border-radius: 16px; padding: 14px 16px; display: flex; align-items: center; gap: 12px; }
        .timer-banner.urgent { background: #fde8e8; }
        .timer-circle { width: 40px; height: 40px; border-radius: 50%; background: #e8f5f0; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
        .timer-circle.urgent { background: #fde8e8; }
        .timer-label { font-size: 12px; color: #8a9a9a; }
        .timer-value { font-size: 16px; font-weight: 700; color: #3aaa85; }
        .timer-value.urgent { color: #c0392b; }

        /* Buttons */
        .btn-wrap { position: fixed; bottom: 0; left: 0; right: 0; padding: 12px 16px 28px; background: #eef4f4; display: flex; flex-direction: column; gap: 8px; max-width: 480px; margin: 0 auto; }
        .btn { width: 100%; padding: 15px; border: none; border-radius: 14px; font-size: 16px; font-weight: 600; cursor: pointer; text-align: center; }
        .btn-confirm { background: #1c1c1e; color: #fff; }
        .btn-refund  { background: #fde8e8; color: #c0392b; }

        /* Flash */
        .flash { padding: 12px 16px; border-radius: 12px; font-size: 14px; }
        .flash-success { background: #e8f5f0; color: #1a7a55; }
        .flash-error   { background: #fde8e8; color: #c0392b; }

        /* PIN input */
        .pin-wrap { margin-bottom: 18px; }
        .pin-label { font-size: 13px; color: #8a9a9a; margin-bottom: 6px; }
        .pin-input { width: 100%; padding: 13px 14px; border: 1.5px solid #e5e5ea; border-radius: 12px; font-size: 20px; letter-spacing: 6px; text-align: center; outline: none; -webkit-text-security: disc; }
        .pin-input:focus { border-color: #3aaa85; }
        .dialog-overlay.open { display: flex; }
        .dialog-sheet { background: #fff; border-radius: 24px 24px 0 0; padding: 24px 20px 36px; width: 100%; max-width: 480px; }
        .dialog-title { font-size: 17px; font-weight: 700; margin-bottom: 8px; }
        .dialog-text  { font-size: 14px; color: #555; margin-bottom: 22px; line-height: 1.5; }
        .dialog-btns  { display: flex; gap: 10px; }
        .dialog-btns .btn { flex: 1; padding: 13px; font-size: 15px; }
        .btn-cancel { background: #f2f2f7; color: #1c1c1e; }
    </style>
</head>
<body>

<div class="header">
    <a href="/admin/offline" class="back">‹</a>
    <h1>Заказ #{{ $order->id }}</h1>
</div>

<div class="content">

@if (session('success'))
    <div class="flash flash-success">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="flash flash-error">{{ session('error') }}</div>
@endif

{{-- Таймер --}}
@if ($order->status === 'awaiting_pickup' && $order->pickup_expires_at)
    @php
        $secsLeft = max(0, now()->diffInSeconds($order->pickup_expires_at, false));
        $h = floor($secsLeft / 3600);
        $m = floor(($secsLeft % 3600) / 60);
        $urgent = $secsLeft < 3600;
    @endphp
    <div class="timer-banner {{ $urgent ? 'urgent' : '' }}">
        <div class="timer-circle {{ $urgent ? 'urgent' : '' }}">⏱</div>
        <div>
            <div class="timer-label">До истечения заказа</div>
            <div class="timer-value {{ $urgent ? 'urgent' : '' }}"
                 id="timer-value"
                 data-expires="{{ $order->pickup_expires_at->timestamp }}">
                {{ $secsLeft > 0 ? "{$h}ч {$m}м" : 'Время истекло' }}
            </div>
        </div>
    </div>
@endif

{{-- Статус заявки --}}
<div class="section">
    <div class="section-head">
        <div class="section-icon">🕐</div>
        <span class="section-title">Статус заявки</span>
    </div>
    <div class="row-label" style="margin-bottom:8px">Текущий статус</div>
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

    <div class="row" style="margin-top:12px">
        <span class="row-label">Клиент</span>
        <span class="row-value">{{ $order->user->name ?? '—' }}</span>
    </div>
    <div class="row">
        <span class="row-label">Телефон</span>
        <span class="row-value">{{ $order->user->phone ?? '—' }}</span>
    </div>
    <div class="row">
        <span class="row-label">Дата</span>
        <span class="row-value">{{ $order->created_at->format('d.m.Y H:i') }}</span>
    </div>
</div>

{{-- Товары --}}
<div class="section">
    <div class="section-head">
        <div class="section-icon">🛍</div>
        <span class="section-title">Товары</span>
    </div>
    @foreach ($order->products as $op)
    @php
        // Логируем что реально приходит из БД
        \Illuminate\Support\Facades\Log::debug('PickupAdmin show product', [
            'order_product_id' => $op->id,
            'product_id'       => $op->product_id,
            'product_relation' => $op->product?->toArray(),
            'price'            => $op->price,
            'quantity'         => $op->quantity,
        ]);
    @endphp
    <div class="product-card">
        <div class="product-card-left">
            <div class="product-name">{{ $op->product->name ?? '— нет названия (product_id: ' . $op->product_id . ')' }}</div>
            <div class="product-sub">{{ number_format($op->price, 0, '.', ' ') }} ₸ × {{ $op->quantity }}</div>
        </div>
        <div class="product-card-right">{{ number_format($op->price * $op->quantity, 0, '.', ' ') }} ₸</div>
    </div>
    @endforeach
</div>

{{-- Итого --}}
<div class="section">
    <div class="section-head">
        <div class="section-icon">🧾</div>
        <span class="section-title">Итого</span>
    </div>

    <div class="row">
        <span class="row-label">Статус оплаты</span>
        <span class="row-value {{ in_array($order->status, ['paid']) ? 'green' : '' }}">
            {{ $order->status === 'paid' ? 'Оплачен' : 'Ожидает оплаты' }}
        </span>
    </div>
    <div class="row">
        <span class="row-label">Стоимость товаров</span>
        <span class="row-value">{{ number_format($order->total, 0, '.', ' ') }} ₸</span>
    </div>
    @if ($order->bonus_used > 0)
    <div class="row">
        <span class="row-label">Бонусная скидка</span>
        <span class="row-value red">−{{ number_format($order->bonus_used, 0, '.', ' ') }} ₸</span>
    </div>
    @endif
    @if ($order->status === 'paid' && $order->cashback_earned > 0)
    <div class="row">
        <span class="row-label">Начислен кэшбэк</span>
        <span class="row-value green">+{{ number_format($order->cashback_earned, 0, '.', ' ') }} ₸</span>
    </div>
    @endif
    <div class="row">
        <span class="row-label">К оплате</span>
        <span class="row-value big">{{ number_format($order->paid_money, 0, '.', ' ') }} ₸</span>
    </div>
</div>

</div>{{-- end content --}}

{{-- Кнопки --}}
@if ($order->status === 'awaiting_pickup' || $order->status === 'paid')
<div class="btn-wrap">
    @if ($order->status === 'awaiting_pickup')
        <button class="btn btn-confirm" onclick="openDialog('dialog-confirm')">Оплата принята</button>
    @endif
    @if ($order->status === 'paid')
        <button class="btn btn-refund" onclick="openDialog('dialog-refund')">Сделать возврат</button>
    @endif
</div>
@endif

{{-- Диалог: подтверждение --}}
<div class="dialog-overlay" id="dialog-confirm">
    <div class="dialog-sheet">
        <div class="dialog-title">Подтвердить оплату?</div>
        <div class="dialog-text">
            Клиент оплатил <strong>{{ number_format($order->paid_money, 0, '.', ' ') }} ₸</strong> на кассе.
            @if ($order->bonus_used > 0)
                <br>Бонусы <strong>{{ number_format($order->bonus_used, 0, '.', ' ') }} ₸</strong> будут списаны, кэшбэк начислен.
            @endif
        </div>
        <div class="dialog-btns">
            <button class="btn btn-cancel" onclick="closeDialog('dialog-confirm')">Отмена</button>
            <form method="POST" action="{{ url('/admin/offline/' . $order->id . '/confirm') }}" style="flex:1">
                @csrf
                <button class="btn btn-confirm" type="submit" style="width:100%">Подтвердить</button>
            </form>
        </div>
    </div>
</div>

{{-- Диалог: возврат --}}
<div class="dialog-overlay" id="dialog-refund">
    <div class="dialog-sheet">
        <div class="dialog-title">Оформить возврат?</div>
        <div class="dialog-text">
            Кэшбэк будет отменён.
            @if ($order->bonus_used > 0)
                Бонусы <strong>{{ number_format($order->bonus_used, 0, '.', ' ') }} ₸</strong> будут возвращены клиенту (если срок промо не истёк).
            @endif
        </div>
        <div class="dialog-btns">
            <button class="btn btn-cancel" onclick="closeDialog('dialog-refund')">Отмена</button>
            <form method="POST" action="{{ url('/admin/offline/' . $order->id . '/refund') }}" style="flex:1">
                @csrf
                <button class="btn btn-refund" type="submit" style="width:100%">Возврат</button>
            </form>
        </div>
    </div>
</div>

<script>
function openDialog(id)  { document.getElementById(id).classList.add('open'); }
function closeDialog(id) { document.getElementById(id).classList.remove('open'); }

// Живой таймер
const timerEl = document.getElementById('timer-value');
if (timerEl) {
    function tick() {
        const left = Math.max(0, parseInt(timerEl.dataset.expires) * 1000 - Date.now());
        const h = Math.floor(left / 3600000);
        const m = Math.floor((left % 3600000) / 60000);
        timerEl.textContent = left > 0 ? `${h}ч ${m}м` : 'Время истекло';
        timerEl.className = 'timer-value' + (left < 3600000 ? ' urgent' : '');
    }
    setInterval(tick, 30000);
}
</script>
</body>
</html>