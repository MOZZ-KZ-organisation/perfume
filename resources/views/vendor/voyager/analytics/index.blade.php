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
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
<script>
    const segmentLabels = {!! json_encode(array_keys($segmentsData)) !!};
    const segmentValues = {!! json_encode(array_values($segmentsData)) !!};

    const totalUsers = segmentValues.reduce((a, b) => a + b, 0);
    const segmentPercents = segmentValues.map(v => ((v / totalUsers) * 100).toFixed(1));

    const ctx = document.getElementById('segmentsChart');

    // Фиксируем круг (соотношение сторон 1:1)
    ctx.style.width = '100%';
    ctx.style.height = '300px';
    ctx.style.maxWidth = '300px';
    ctx.style.margin = '0 auto';
    ctx.style.display = 'block';

    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: segmentLabels,
            datasets: [{
                data: segmentValues,
                backgroundColor: ['#007bff', '#28a745', '#ffc107', '#dc3545', '#17a2b8', '#6f42c1'],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            aspectRatio: 1,
            plugins: {
                datalabels: {
                    color: '#fff',
                    font: { weight: 'bold', size: 13 },
                    formatter: (value) => {
                        const percent = (value / totalUsers * 100).toFixed(1);
                        return percent + '%';
                    }
                },
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.parsed;
                            const percent = (value / totalUsers * 100).toFixed(1);
                            return `${label}: ${value} (${percent}%)`;
                        }
                    }
                }
            }
        },
        plugins: [ChartDataLabels]
    });

    // Легенда — в столбик по центру
    const legendContainer = document.createElement('div');
    legendContainer.style.marginTop = '15px';
    legendContainer.style.display = 'flex';
    legendContainer.style.flexDirection = 'column';
    legendContainer.style.alignItems = 'center';
    legendContainer.style.gap = '8px';

    const colors = ['#007bff', '#28a745', '#ffc107', '#dc3545', '#17a2b8', '#6f42c1'];

    segmentLabels.forEach((label, i) => {
        const div = document.createElement('div');
        div.style.display = 'flex';
        div.style.alignItems = 'center';
        div.style.gap = '8px';
        div.innerHTML = `
            <div style="width:14px; height:14px; border-radius:3px; background:${colors[i]};"></div>
            <span style="font-size:14px;">
                <strong>${label}</strong> — ${segmentValues[i]} (${segmentPercents[i]}%)
            </span>
        `;
        legendContainer.appendChild(div);
    });

    ctx.parentNode.appendChild(legendContainer);
</script>
@endsection