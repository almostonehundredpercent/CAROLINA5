<section class="panel carol-report-insight" aria-labelledby="carol-report-title">
    <div class="panel-heading">
        <div>
            <p class="admin-kicker">CAROL · REPORT INSIGHT</p>
            <h2 id="carol-report-title">{{ $carolReportInsight['title'] }}</h2>
        </div>
    </div>
    <p>{{ $carolReportInsight['evidence'] }}</p>
    <small><strong>Rule:</strong> {{ $carolReportInsight['rule'] }}</small>
    @if($metric === 'payments')
        <button class="dss-action dss-action-button" type="button" data-report-breakdown-open="net" aria-haspopup="dialog" aria-controls="report-payment-breakdown">{{ $carolReportInsight['action_label'] }} <span aria-hidden="true">→</span></button>
    @elseif($metric === 'bookings')
        <button class="dss-action dss-action-button" type="button" data-report-breakdown-open="booking-total" aria-haspopup="dialog" aria-controls="report-booking-guest-breakdown">{{ $carolReportInsight['action_label'] }} <span aria-hidden="true">→</span></button>
    @elseif($metric === 'guests')
        <button class="dss-action dss-action-button" type="button" data-report-breakdown-open="guest-all" aria-haspopup="dialog" aria-controls="report-booking-guest-breakdown">{{ $carolReportInsight['action_label'] }} <span aria-hidden="true">→</span></button>
    @else
        <a class="dss-action" href="{{ $carolReportInsight['action_url'] }}">{{ $carolReportInsight['action_label'] }} <span aria-hidden="true">→</span></a>
    @endif
</section>
