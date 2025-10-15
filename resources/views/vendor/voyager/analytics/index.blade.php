@extends('voyager::master')
@section('page_title', 'Аналитика')
@section('content')
<style>
    .analytics-container { padding: 20px 25px; }
    .analytics-card {
        background: #fff; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        padding: 20px; text-align: center; height: 100%;
    }
    .analytics-card h6 { color: #888; margin-bottom: 6px; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; }
    .analytics-card h3 { margin: 0; font-size: 22px; font-weight: 600; color: #333; }
    .bonus-card { text-align: left; }
    .bonus-card p { margin: 5px 0; font-size: 15px; }
    #segmentsChart { width: 100% !important; height: 220px !important; cursor: pointer; }
    .row-spacing { margin-bottom: 25px; }
</style>
<div class="page-content container-fluid analytics-container">
    {{-- KPI блок --}}
    <div class="row row-spacing">
        <div class="col-md-3 mb-3">
            <div class="analytics-card">
                <h6>Выручка</h6>
                <h3>{{ number_format($totalRevenue, 0, ',', ' ') }} ₸</h3>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="analytics-card">
                <h6>Средний чек</h6>
                <h3>{{ number_format($averageCheck, 0, ',', ' ') }} ₸</h3>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="analytics-card">
                <h6>Количество заказов</h6>
                <h3>{{ $totalOrders }}</h3>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="analytics-card">
                <h6>Постоянные клиенты</h6>
                <h3>{{ $repeatClients }}</h3>
            </div>
        </div>
    </div>
    {{-- Бонусы и сегменты --}}
    <div class="row">
        <div class="col-md-4 mb-3">
            <div class="analytics-card bonus-card">
                <h6>Бонусы</h6>
                <p>Начислено: <strong>{{ number_format($bonusGiven, 0, ',', ' ') }} ₸</strong></p>
                <p>Списано: <strong>{{ number_format($bonusSpent, 0, ',', ' ') }} ₸</strong></p>
                <p>Активный баланс: <strong>{{ number_format($activeBalance, 0, ',', ' ') }} ₸</strong></p>
            </div>
        </div>
        <div class="col-md-8 mb-3">
            <div class="analytics-card">
                <h6>Сегменты клиентов</h6>
                <canvas id="segmentsChart"></canvas>
            </div>
        </div>
    </div>
</div>
@endsection
@section('javascript')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const segments = {!! json_encode($segmentsData) !!};
    const ctx = document.getElementById('segmentsChart');

    const chart = new Chart(ctx, {
        type: 'pie',
        data: {
            labels: Object.keys(segments),
            datasets: [{
                data: Object.values(segments),
                backgroundColor: ['#007bff','#28a745','#ffc107','#dc3545','#17a2b8','#6f42c1'],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } },
            onClick: (e, item) => {
                if (item.length) {
                    const segmentName = chart.data.labels[item[0].index];
                    window.location.href = `/admin/segments?search=${encodeURIComponent(segmentName)}`;
                }
            }
        }
    });
</script>
@endsection