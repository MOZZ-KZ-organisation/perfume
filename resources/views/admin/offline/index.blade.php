<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>Parfum De Vie — Заказы самовывоза</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #f5f5f7; color: #1c1c1e; }

        .header { background: #fff; border-bottom: 1px solid #e5e5ea; padding: 12px 16px; position: sticky; top: 0; z-index: 10; display: flex; align-items: center; justify-content: space-between; }
        .header h1 { font-size: 17px; font-weight: 600; }
        .header-logout { font-size: 13px; color: #888; text-decoration: none; }

        .tabs { display: flex; background: #fff; border-bottom: 1px solid #e5e5ea; }
        .tab { flex: 1; text-align: center; padding: 12px; font-size: 14px; font-weight: 500; color: #888; border-bottom: 2px solid transparent; text-decoration: none; }
        .tab.active { color: #1c1c1e; border-bottom-color: #1c1c1e; }

        .list { padding: 12px; display: flex; flex-direction: column; gap: 10px; }

        .card { background: #fff; border-radius: 14px; padding: 16px; box-shadow: 0 1px 4px rgba(0,0,0,.06); }
        .card-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px; }
        .order-num { font-size: 16px; font-weight: 600; }
        .order-total { font-size: 16px; font-weight: 600; }

        .badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500; }
        .badge-awaiting { background: #fff3cd; color: #856404; }
        .badge-paid     { background: #d1e7dd; color: #0f5132; }
        .badge-cancelled{ background: #f8d7da; color: #842029; }
        .badge-returned { background: #e2e3e5; color: #41464b; }

        .card-meta { font-size: 13px; color: #666; margin-top: 4px; }
        .card-meta span { margin-right: 10px; }

        .timer { font-size: 13px; font-weight: 600; color: #c0392b; margin-top: 6px; }
        .timer.ok { color: #27ae60; }

        .card-link { display: block; text-decoration: none; color: inherit; }
        .card-arrow { color: #c7c7cc; font-size: 18px; margin-top: 2px; }

        .empty { text-align: center; padding: 60px 20px; color: #888; }
        .empty-icon { font-size: 48px; margin-bottom: 12px; }

        @media (min-width: 600px) {
            .list { max-width: 600px; margin: 0 auto; }
        }
    </style>
</head>
<body>

<div class="header">
    <h1>Заказы самовывоза</h1>
    <a href="/admin/logout" class="header-logout">Выйти</a>
</div>

<div class="tabs">
    <a href="?tab=active"  class="tab {{ $tab === 'active'  ? 'active' : '' }}">Актуальные</a>
    <a href="?tab=history" class="tab {{ $tab === 'history' ? 'active' : '' }}">История</a>
</div>

@if (session('success'))
    <div style="background:#d1e7dd;color:#0f5132;padding:12px 16px;font-size:14px;">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div style="background:#f8d7da;color:#842029;padding:12px 16px;font-size:14px;">{{ session('error') }}</div>
@endif

<div class="list">

@if ($orders->isEmpty())
    <div class="empty">
        <div class="empty-icon">📭</div>
        <div>Нет заказов</div>
    </div>
@else

@foreach ($orders as $order)
<a href="{{ url('/admin/offline/' . $order->id) }}" class="card-link">
<div class="card">
    <div class="card-header">
        <div>
            <div class="order-num">Заказ #{{ $order->id }}</div>
            <div class="card-meta">
                <span>{{ $order->user->name ?? 'Клиент' }}</span>
                <span>{{ $order->user->phone ?? '' }}</span>
            </div>
        </div>
        <div style="text-align:right">
            <div class="order-total">{{ number_format($order->paid_money, 0, '.', ' ') }} ₸</div>
            <span class="card-arrow">›</span>
        </div>
    </div>

    <div class="card-meta">
        @if ($order->bonus_used > 0)
            <span>Бонус: −{{ number_format($order->bonus_used, 0, '.', ' ') }} ₸</span>
        @endif
        <span>{{ $order->created_at->format('d.m.Y H:i') }}</span>
    </div>

    <div style="margin-top:8px; display:flex; justify-content:space-between; align-items:center;">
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

        @if ($order->status === 'awaiting_pickup' && $order->pickup_expires_at)
            @php
                $secsLeft = max(0, now()->diffInSeconds($order->pickup_expires_at, false));
                $hLeft = floor($secsLeft / 3600);
                $mLeft = floor(($secsLeft % 3600) / 60);
            @endphp
            <div class="timer {{ $secsLeft > 3600 ? 'ok' : '' }}"
                 data-expires="{{ $order->pickup_expires_at->timestamp }}">
                ⏱ {{ $hLeft }}ч {{ $mLeft }}м
            </div>
        @endif
    </div>
</div>
</a>
@endforeach

@endif

</div>

<script>
// Обновляем таймеры каждую минуту
function updateTimers() {
    document.querySelectorAll('[data-expires]').forEach(el => {
        const exp = parseInt(el.dataset.expires) * 1000;
        const left = Math.max(0, exp - Date.now());
        const h = Math.floor(left / 3600000);
        const m = Math.floor((left % 3600000) / 60000);
        el.textContent = left > 0 ? `⏱ ${h}ч ${m}м` : '⏱ Истёк';
        el.className = 'timer' + (left > 3600000 ? ' ok' : '');
    });
}
setInterval(updateTimers, 60000);
updateTimers();
</script>
</body>
</html>