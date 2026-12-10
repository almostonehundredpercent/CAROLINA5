<article class="ov-card overview-area-chart" data-ov-chart data-chart-module="{{ \Illuminate\Support\Facades\Vite::asset('resources/js/admin/carolina-area-chart.js') }}">
    <header class="ov-card-title">
        <span class="ov-icon" aria-hidden="true">▥</span>
        <div><h3>Booking activity</h3><p data-chart-period></p></div>
    </header>
    <div class="ov-chart-controls">
        <select class="ov-control" aria-label="Chart metric" data-chart-metric><option value="1">Bookings</option><option value="0">Net payments</option></select>
        <select class="ov-control" aria-label="Chart date range" data-chart-range><option value="month">This month</option><option value="week">Last 7 days</option></select>
    </div>
    <p data-chart-total></p>
    <div data-chart-skeleton class="ov-skeleton" role="status"><span class="ov-sr">Loading chart</span></div>
    <div data-chart-plot hidden></div>
    <p class="ov-empty" data-chart-empty hidden></p>
    <script type="application/json" data-chart-values>@json($overviewChart ?? [])</script>
</article>
