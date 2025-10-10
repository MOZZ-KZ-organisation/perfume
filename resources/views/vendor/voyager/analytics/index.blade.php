@extends('voyager::master')
@section('page_title', 'Аналитика')
@section('content')
<div class="page-content container-fluid px-4 py-3">
    {{-- Первая строка — KPI --}}
    <div class="row mb-4 g-3">
        <div class="col-md-3">
            <div class="card text-center shadow-sm p-4">
                <h6 class="text-muted mb-1">Выручка</h6>
                <h3 class="mb-0">{{ number_format($totalRevenue, 0, ',', ' ') }} ₸</h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center shadow-sm p-4">
                <h6 class="text-muted mb-1">Средний чек</h6>
                <h3 class="mb-0">{{ number_format($averageCheck, 0, ',', ' ') }} ₸</h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center shadow-sm p-4">
                <h6 class="text-muted mb-1">Количество заказов</h6>
                <h3 class="mb-0">{{ $totalOrders }}</h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center shadow-sm p-4">
                <h6 class="text-muted mb-1">Постоянные клиенты</h6>
                <h3 class="mb-0">{{ $repeatClients }}</h3>
            </div>
        </div>
    </div>
    {{-- Вторая строка — бонусы и сегменты --}}
    <div class="row g-3">
        <div class="col-md-4">
            <div class="card shadow-sm p-4 h-100">
                <h6 class="mb-3">Бонусы</h6>
                <p>Начислено: <strong>{{ number_format($bonusGiven, 0, ',', ' ') }} ₸</strong></p>
                <p>Списано: <strong>{{ number_format($bonusSpent, 0, ',', ' ') }} ₸</strong></p>
                <p>Активный баланс: <strong>{{ number_format($activeBalance, 0, ',', ' ') }} ₸</strong></p>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card shadow-sm p-4 h-100">
                <h6 class="mb-3">Сегменты клиентов</h6>
                <div style="height: 240px;">
                    <canvas id="segmentsChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('javascript')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('segmentsChart');
    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: {!! json_encode(array_keys($segments)) !!},
            datasets: [{
                data: {!! json_encode(array_values($segments)) !!},
                backgroundColor: ['#007bff', '#28a745', '#ffc107', '#dc3545', '#17a2b8'],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });
</script>
@endsection