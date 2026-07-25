<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>Заказы самовывоза</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #eef4f4; color: #1c1c1e; min-height: 100vh; }

        /* Header */
        .header { background: #eef4f4; padding: 16px 20px 8px; display: flex; align-items: center; justify-content: center; position: sticky; top: 0; z-index: 10; }
        .header h1 { font-size: 17px; font-weight: 600; color: #1c1c1e; }

        /* Tabs */
        .tabs { display: flex; margin: 0 16px 12px; background: #dde9e9; border-radius: 10px; padding: 3px; gap: 3px; }
        .tab { flex: 1; text-align: center; padding: 8px; font-size: 14px; font-weight: 500; color: #5a7a7a; border-radius: 8px; text-decoration: none; transition: all .2s; }
        .tab.active { background: #fff; color: #1c1c1e; font-weight: 600; box-shadow: 0 1px 3px rgba(0,0,0,.1); }

        /* List */
        .list { padding: 0 16px 24px; display: flex; flex-direction: column; gap: 10px; }

        /* Card — точная копия скрина */
        .card { background: #fff; border-radius: 16px; padding: 16px; text-decoration: none; color: inherit; display: block; }
        .card-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 4px; }
        .order-num { font-size: 16px; font-weight: 700; color: #1c1c1e; }
        .order-sum { font-size: 16px; font-weight: 700; color: #1c1c1e; }
        .arrow { color: #c7c7cc; font-size: 20px; margin-left: 4px; }

        .card-status { margin: 4px 0 6px; }
        .badge { display: inline-block; padding: 3px 12px; border-radius: 20px; font-size: 13px; font-weight: 500; }
        .badge-awaiting { background: #e8f5f0; color: #3aaa85; }
        .badge-paid     { background: #e8f5f0; color: #3aaa85; }
        .badge-cancelled{ background: #fde8e8; color: #c0392b; }
        .badge-returned { background: #f0f0f0; color: #666; }

        .card-meta { font-size: 13px; color: #8a9a9a; }
        .card-meta-row { display: flex; justify-content: space-between; align-items: center; margin-top: 4px; }

        .timer { font-size: 13px; font-weight: 600; color: #c0392b; }
        .timer.ok { color: #3aaa85; }

        /* Empty */
        .empty { text-align: center; padding: 80px 20px; color: #8a9a9a; }
        .empty-icon { font-size: 44px; margin-bottom: 12px; }
        .empty-text { font-size: 15px; }

        /* Flash */
        .flash { margin: 0 16px 10px; padding: 12px 16px; border-radius: 12px; font-size: 14px; }
        .flash-success { background: #e8f5f0; color: #1a7a55; }
        .flash-error   { background: #fde8e8; color: #c0392b; }

        @media (min-width: 600px) {
            .list, .tabs, .flash { max-width: 480px; margin-left: auto; margin-right: auto; }
        }
    </style>
</head>
<body>

<div class="header">
    <h1>Мои заказы</h1>
    <form method="POST" action="/admin/offline/logout" style="margin:0">
        @csrf
        <button type="submit" style="background:none;border:none;font-size:13px;color:#8a9a9a;cursor:pointer;padding:4px 0;">Выйти</button>
    </form>
</div>

<div class="tabs">
    <a href="?tab=active"  class="tab {{ $tab === 'active'  ? 'active' : '' }}">Актуальные</a>
    <a href="?tab=history" class="tab {{ $tab === 'history' ? 'active' : '' }}">История</a>
</div>

@if (session('success'))
    <div class="flash flash-success">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="flash flash-error">{{ session('error') }}</div>
@endif

<div class="list">

@if ($orders->isEmpty())
    <div class="empty">
        <div class="empty-icon">📭</div>
        <div class="empty-text">Нет заказов</div>
    </div>
@else

@foreach ($orders as $order)
<a href="{{ url('/admin/offline/' . $order->id) }}" class="card">
    <div class="card-top">
        <span class="order-num">Заказ #{{ $order->id }}</span>
        <div style="display:flex;align-items:center">
            <span class="order-sum">{{ number_format($order->paid_money, 0, '.', ' ') }} ₸</span>
            <span class="arrow">›</span>
        </div>
    </div>

    <div class="card-status">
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

    <div class="card-meta">{{ $order->user->name ?? '' }}  •  {{ $order->user->phone ?? '' }}</div>

    <div class="card-meta-row">
        <span class="card-meta">{{ $order->created_at->format('d.m.Y') }}</span>
        @if ($order->status === 'awaiting_pickup' && $order->pickup_expires_at)
            @php
                $secsLeft = max(0, now()->diffInSeconds($order->pickup_expires_at, false));
                $h = floor($secsLeft / 3600);
                $m = floor(($secsLeft % 3600) / 60);
            @endphp
            <span class="timer {{ $secsLeft > 3600 ? 'ok' : '' }}"
                  data-expires="{{ $order->pickup_expires_at->timestamp }}">
                ⏱ {{ $h }}ч {{ $m }}м
            </span>
        @endif
        @if ($order->bonus_used > 0)
            <span class="card-meta">Бонус: −{{ number_format($order->bonus_used, 0, '.', ' ') }} ₸</span>
        @endif
    </div>
</a>
@endforeach

@endif
</div>

<script>
function updateTimers() {
    document.querySelectorAll('[data-expires]').forEach(el => {
        const left = Math.max(0, parseInt(el.dataset.expires) * 1000 - Date.now());
        const h = Math.floor(left / 3600000);
        const m = Math.floor((left % 3600000) / 60000);
        el.textContent = left > 0 ? `⏱ ${h}ч ${m}м` : '⏱ Истёк';
        el.className   = 'timer' + (left > 3600000 ? ' ok' : '');
    });
}
setInterval(updateTimers, 60000);
</script>
</body>
</html>