@extends('layouts.master')

@section('title', __('dashbord_trans.title'))

@php
    $cur    = __('dashbord_trans.currency');
    $money  = fn ($v) => number_format((float) $v, 0) . ' ' . $cur;
    $label  = fn ($s) => __('dashbord_trans.status_labels.' . $s) !== 'dashbord_trans.status_labels.' . $s ? __('dashbord_trans.status_labels.' . $s) : $s;
    $trend  = function ($v) {
        if ($v === null) return '';
        $up = $v >= 0;
        return '<span class="' . ($up ? 'kpi-trend-up' : 'kpi-trend-down') . ' fw-semibold"><i class="mdi mdi-arrow-' . ($up ? 'up' : 'down') . '"></i>' . e(abs($v)) . '%</span>';
    };
    $u = auth()->user();
@endphp

@section('content')
    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
        <div>
            <h4 class="mb-1">{{ __('dashbord_trans.title') }}</h4>
            <p class="text-muted mb-0 small">{{ __('dashbord_trans.subtitle') }}</p>
        </div>
        <div class="d-flex align-items-center gap-2 mt-2 mt-sm-0">
            <small class="text-muted">{{ __('dashbord_trans.updated') }}: {{ $d['generated_at']->format('H:i') }}</small>
            <a href="{{ route('dashbord.index', ['refresh' => 1]) }}" class="btn btn-sm btn-soft-primary">
                <i class="mdi mdi-refresh"></i> {{ __('dashbord_trans.refresh') }}
            </a>
        </div>
    </div>

    {{-- ===================== Headline KPIs ===================== --}}
    <div class="row g-3">
        @can('clients')
        <div class="col-xxl-3 col-md-6">
            <div class="card kpi-card h-100 mb-0"><div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">{{ __('dashbord_trans.clients') }}</div>
                        <div class="kpi-value mt-1">{{ number_format($d['clients']['total']) }}</div>
                    </div>
                    <span class="kpi-icon soft-primary"><i class="mdi mdi-account-group-outline"></i></span>
                </div>
                <div class="kpi-sub mt-2">
                    +{{ $d['clients']['this_month'] }} {{ __('dashbord_trans.clients_new') }} {!! $trend($d['clients']['trend']) !!}
                </div>
                <div class="kpi-sub">{{ number_format($d['clients']['active']) }} {{ __('dashbord_trans.clients_active') }}</div>
            </div></div>
        </div>
        @endcan

        @can('offers')
        <div class="col-xxl-3 col-md-6">
            <div class="card kpi-card h-100 mb-0"><div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">{{ __('dashbord_trans.open_offers_value') }}</div>
                        <div class="kpi-value mt-1">{{ $money($d['offers']['open_value']) }}</div>
                    </div>
                    <span class="kpi-icon soft-warning"><i class="mdi mdi-tag-multiple-outline"></i></span>
                </div>
                <div class="kpi-sub mt-2">{{ $d['offers']['open'] }} {{ __('dashbord_trans.open_offers') }}</div>
                <div class="d-flex justify-content-between kpi-sub mt-1">
                    <span>{{ __('dashbord_trans.win_rate') }}</span><span class="fw-bold">{{ $d['offers']['win_rate'] }}%</span>
                </div>
                <div class="progress mt-1"><div class="progress-bar bg-warning" style="width: {{ $d['offers']['win_rate'] }}%"></div></div>
            </div></div>
        </div>
        @endcan

        @can('contracts')
        <div class="col-xxl-3 col-md-6">
            <div class="card kpi-card h-100 mb-0"><div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">{{ __('dashbord_trans.contracts_value') }}</div>
                        <div class="kpi-value mt-1">{{ $money($d['contracts']['value']) }}</div>
                    </div>
                    <span class="kpi-icon soft-success"><i class="mdi mdi-file-sign"></i></span>
                </div>
                <div class="kpi-sub mt-2">{{ $d['contracts']['active'] }} {{ __('dashbord_trans.active_contracts') }}</div>
                <div class="d-flex justify-content-between kpi-sub mt-1">
                    <span>{{ __('dashbord_trans.collection_rate') }}</span><span class="fw-bold">{{ $d['contracts']['collection_rate'] }}%</span>
                </div>
                <div class="progress mt-1"><div class="progress-bar bg-success" style="width: {{ $d['contracts']['collection_rate'] }}%"></div></div>
            </div></div>
        </div>
        @endcan

        @can('finance')
        <div class="col-xxl-3 col-md-6">
            <div class="card kpi-card h-100 mb-0"><div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">{{ __('dashbord_trans.cash_balance') }}</div>
                        <div class="kpi-value mt-1">{{ $money($d['finance']['balance']) }}</div>
                    </div>
                    <span class="kpi-icon soft-info"><i class="mdi mdi-bank-outline"></i></span>
                </div>
                <div class="kpi-sub mt-2">{{ $d['finance']['accounts'] }} {{ __('dashbord_trans.accounts_count') }}</div>
                <div class="kpi-sub">{{ __('dashbord_trans.month_net') }}:
                    <span class="fw-bold {{ $d['finance']['net'] >= 0 ? 'text-success' : 'text-danger' }}">{{ $money($d['finance']['net']) }}</span>
                </div>
            </div></div>
        </div>
        @endcan
    </div>

    {{-- ===================== Secondary KPIs ===================== --}}
    <div class="row g-3 mt-0">
        @can('finance')
            <div class="col-xl-2 col-md-4 col-6">
                <div class="card kpi-card h-100 mb-0"><div class="card-body py-3">
                    <div class="kpi-label">{{ __('dashbord_trans.month_income') }}</div>
                    <div class="fs-5 fw-bold text-success mt-1">{{ $money($d['finance']['income']) }}</div>
                    <div class="kpi-sub">{!! $trend($d['finance']['income_trend']) !!} {{ __('dashbord_trans.vs_last_month') }}</div>
                </div></div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="card kpi-card h-100 mb-0"><div class="card-body py-3">
                    <div class="kpi-label">{{ __('dashbord_trans.month_expense') }}</div>
                    <div class="fs-5 fw-bold text-danger mt-1">{{ $money($d['finance']['expense']) }}</div>
                    <div class="kpi-sub">{!! $trend($d['finance']['expense_trend']) !!} {{ __('dashbord_trans.vs_last_month') }}</div>
                </div></div>
            </div>
        @endcan
        @can('contracts')
            <div class="col-xl-2 col-md-4 col-6">
                <div class="card kpi-card h-100 mb-0"><div class="card-body py-3">
                    <div class="kpi-label">{{ __('dashbord_trans.outstanding') }}</div>
                    <div class="fs-5 fw-bold mt-1">{{ $money($d['contracts']['outstanding']) }}</div>
                    <div class="kpi-sub text-danger">{{ $d['contracts']['overdue_count'] }} {{ __('dashbord_trans.overdue_payments') }}</div>
                </div></div>
            </div>
        @endcan
        @can('projects')
            <div class="col-xl-2 col-md-4 col-6">
                <div class="card kpi-card h-100 mb-0"><div class="card-body py-3">
                    <div class="kpi-label">{{ __('dashbord_trans.projects') }}</div>
                    <div class="fs-5 fw-bold mt-1">{{ $d['projects']['total'] }}</div>
                    <div class="kpi-sub">{{ $d['projects']['in_progress'] }} {{ __('dashbord_trans.projects_in_progress') }} ·
                        <span class="text-danger">{{ $d['projects']['overdue'] }} {{ __('dashbord_trans.projects_overdue') }}</span></div>
                </div></div>
            </div>
        @endcan
        @can('employees')
            <div class="col-xl-2 col-md-4 col-6">
                <div class="card kpi-card h-100 mb-0"><div class="card-body py-3">
                    <div class="kpi-label">{{ __('dashbord_trans.attendance_rate') }}</div>
                    <div class="fs-5 fw-bold mt-1">{{ $d['hr']['attendance_rate'] }}%</div>
                    <div class="kpi-sub">{{ $d['hr']['present_today'] }}/{{ $d['hr']['employees'] }} {{ __('dashbord_trans.present_today') }}</div>
                </div></div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="card kpi-card h-100 mb-0"><div class="card-body py-3">
                    <div class="kpi-label">{{ __('dashbord_trans.payroll_month') }}</div>
                    <div class="fs-5 fw-bold mt-1">{{ $money($d['hr']['payroll_month']) }}</div>
                    <div class="kpi-sub">{{ $d['hr']['on_leave_today'] }} {{ __('dashbord_trans.on_leave_today') }} · {{ $d['hr']['pending_leaves'] }} {{ __('dashbord_trans.pending_leaves') }}</div>
                </div></div>
            </div>
        @endcan
    </div>

    {{-- ===================== Charts ===================== --}}
    <div class="row g-3 mt-0">
        @can('finance')
            <div class="col-xl-8">
                <div class="card h-100 mb-0">
                    <div class="card-header"><h6 class="card-title mb-0">{{ __('dashbord_trans.cashflow') }}</h6></div>
                    <div class="card-body"><div id="chart-cashflow" class="chart-box"></div></div>
                </div>
            </div>
        @endcan
        @can('offers')
            <div class="col-xl-4">
                <div class="card h-100 mb-0">
                    <div class="card-header"><h6 class="card-title mb-0">{{ __('dashbord_trans.offers_pipeline') }}</h6></div>
                    <div class="card-body"><div id="chart-offers" class="chart-box"></div></div>
                </div>
            </div>
        @endcan
        @can('contracts')
            <div class="col-xl-4 col-md-6">
                <div class="card h-100 mb-0">
                    <div class="card-header"><h6 class="card-title mb-0">{{ __('dashbord_trans.contracts_by_type') }}</h6></div>
                    <div class="card-body"><div id="chart-contracts" class="chart-box"></div></div>
                </div>
            </div>
        @endcan
        @can('projects')
            <div class="col-xl-4 col-md-6">
                <div class="card h-100 mb-0">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="card-title mb-0">{{ __('dashbord_trans.projects_status') }}</h6>
                        <span class="badge soft-success">{{ __('dashbord_trans.completion_rate') }} {{ $d['projects']['completion_rate'] }}%</span>
                    </div>
                    <div class="card-body"><div id="chart-projects" class="chart-box"></div></div>
                </div>
            </div>
        @endcan
        @can('clients')
            <div class="col-xl-4">
                <div class="card h-100 mb-0">
                    <div class="card-header"><h6 class="card-title mb-0">{{ __('dashbord_trans.clients_growth') }}</h6></div>
                    <div class="card-body"><div id="chart-clients" class="chart-box"></div></div>
                </div>
            </div>
        @endcan
    </div>

    {{-- ===================== Action lists ===================== --}}
    <div class="row g-3 mt-0">
        @can('contracts')
            <div class="col-xl-6">
                <div class="card h-100 mb-0">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="card-title mb-0">{{ __('dashbord_trans.upcoming_payments') }}</h6>
                        <a href="{{ route('contracts.index') }}" class="small">{{ __('dashbord_trans.view_all') }}</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead><tr><th>{{ __('dashbord_trans.client') }}</th><th>{{ __('dashbord_trans.amount') }}</th><th>{{ __('dashbord_trans.due_date') }}</th><th>{{ __('dashbord_trans.status') }}</th></tr></thead>
                            <tbody>
                            @forelse ($d['lists']['upcoming_payments'] as $p)
                                <tr>
                                    <td><a href="{{ route('contracts.show', $p->contract_id) }}">{{ $p->contract?->client?->name ?? '-' }}</a>
                                        <div class="small text-muted">{{ $p->title }}</div></td>
                                    <td class="fw-semibold">{{ $money($p->amount) }}</td>
                                    <td>{{ $p->due_date?->format('Y-m-d') }}</td>
                                    <td>
                                        @if ($p->due_date?->isPast())
                                            <span class="badge soft-danger">{{ __('dashbord_trans.overdue') }}</span>
                                        @else
                                            <span class="badge soft-warning">{{ __('dashbord_trans.due_soon') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">{{ __('dashbord_trans.no_data') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endcan

        @can('offers')
            <div class="col-xl-6">
                <div class="card h-100 mb-0">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="card-title mb-0">{{ __('dashbord_trans.latest_offers') }}</h6>
                        <a href="{{ route('offers.index') }}" class="small">{{ __('dashbord_trans.view_all') }}</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead><tr><th>{{ __('dashbord_trans.client') }}</th><th>{{ __('dashbord_trans.amount') }}</th><th>{{ __('dashbord_trans.status') }}</th></tr></thead>
                            <tbody>
                            @forelse ($d['lists']['latest_offers'] as $o)
                                <tr>
                                    <td><a href="{{ route('offers.show', $o->id) }}">{{ $o->client?->name ?? '-' }}</a>
                                        <div class="small text-muted">{{ $o->created_at?->diffForHumans() }}</div></td>
                                    <td class="fw-semibold">{{ $money($o->amount) }}</td>
                                    <td><span class="badge soft-primary">{{ $label($o->status) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-4">{{ __('dashbord_trans.no_data') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endcan

        @can('leaves')
            <div class="col-xl-6">
                <div class="card h-100 mb-0">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="card-title mb-0">{{ __('dashbord_trans.pending_leave_list') }}</h6>
                        <a href="{{ route('employees.leaves') }}" class="small">{{ __('dashbord_trans.view_all') }}</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead><tr><th>{{ __('dashbord_trans.employee') }}</th><th>{{ __('dashbord_trans.period') }}</th><th>{{ __('dashbord_trans.days') }}</th></tr></thead>
                            <tbody>
                            @forelse ($d['lists']['pending_leaves'] as $l)
                                <tr>
                                    <td>{{ $l->employee?->full_name ?? '-' }}</td>
                                    <td>{{ $l->start_date?->format('Y-m-d') }} → {{ $l->end_date?->format('Y-m-d') }}</td>
                                    <td>{{ $l->days_count }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-4">{{ __('dashbord_trans.no_data') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endcan

        @can('finance')
            <div class="col-xl-6">
                <div class="card h-100 mb-0">
                    <div class="card-header"><h6 class="card-title mb-0">{{ __('dashbord_trans.top_clients') }}</h6></div>
                    <div class="card-body">
                        @php $max = max(1, (float) ($d['lists']['top_clients']->max('total') ?? 1)); @endphp
                        @forelse ($d['lists']['top_clients'] as $row)
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="fw-semibold">{{ $row->client?->name ?? '-' }}</span>
                                    <span>{{ $money($row->total) }}</span>
                                </div>
                                <div class="progress"><div class="progress-bar" style="width: {{ round(((float) $row->total / $max) * 100) }}%"></div></div>
                            </div>
                        @empty
                            <p class="text-center text-muted my-4">{{ __('dashbord_trans.no_data') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @endcan
    </div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof ApexCharts === 'undefined') return;

    const rtl     = document.documentElement.dir === 'rtl';
    const font    = 'Cairo, sans-serif';
    const palette = ['#405189', '#0ab39c', '#f7b84b', '#f06548', '#299cdb', '#3577f1', '#878a99', '#6559cc'];
    const base    = { chart: { fontFamily: font, toolbar: { show: false }, parentHeightOffset: 0 }, colors: palette, legend: { position: 'bottom', fontFamily: font }, dataLabels: { enabled: false } };
    const money   = v => Number(v).toLocaleString() + ' ' + @json(__('dashbord_trans.currency'));
    const render  = (id, opts) => { const el = document.getElementById(id); if (el) new ApexCharts(el, Object.assign({}, base, opts)).render(); };
    const empty   = { text: @json(__('dashbord_trans.no_data')), style: { fontFamily: font, color: '#878a99' } };
    const labels  = @json(__('dashbord_trans.status_labels'));
    const tr      = keys => keys.map(k => labels[k] || k);

    const cash = @json($d['charts']['cashflow']);
    render('chart-cashflow', {
        chart: Object.assign({}, base.chart, { type: 'area', height: 320 }),
        series: [{ name: @json(__('dashbord_trans.income')), data: cash.income }, { name: @json(__('dashbord_trans.expense')), data: cash.expense }],
        colors: ['#0ab39c', '#f06548'],
        stroke: { curve: 'smooth', width: 2 },
        fill: { type: 'gradient', gradient: { opacityFrom: .35, opacityTo: .05 } },
        xaxis: { categories: cash.labels, labels: { rotate: -45 } },
        yaxis: { opposite: rtl, labels: { formatter: v => Number(v).toLocaleString() } },
        tooltip: { y: { formatter: money } }, noData: empty,
    });

    const offers = @json($d['charts']['offers_status']);
    render('chart-offers', {
        chart: Object.assign({}, base.chart, { type: 'donut', height: 320 }),
        series: Object.values(offers), labels: tr(Object.keys(offers)), noData: empty,
        plotOptions: { pie: { donut: { size: '68%', labels: { show: true, total: { show: true, label: @json(__('dashbord_trans.open_offers')), formatter: () => {{ (int) $d['offers']['open'] }} } } } } },
    });

    const contracts = @json($d['charts']['contracts_type']);
    const typeNames = @json($contractTypes);
    render('chart-contracts', {
        chart: Object.assign({}, base.chart, { type: 'bar', height: 300 }),
        series: [{ name: @json(__('dashbord_trans.amount')), data: Object.values(contracts) }],
        xaxis: { categories: Object.keys(contracts).map(k => typeNames[k] || k), labels: { formatter: v => Number(v).toLocaleString() } },
        plotOptions: { bar: { horizontal: true, borderRadius: 3, distributed: true } }, legend: { show: false },
        tooltip: { y: { formatter: money } }, noData: empty,
    });

    const projects = @json($d['charts']['projects_status']);
    render('chart-projects', {
        chart: Object.assign({}, base.chart, { type: 'pie', height: 300 }),
        series: Object.values(projects), labels: tr(Object.keys(projects)), noData: empty,
    });

    const growth = @json($d['charts']['clients_growth']);
    render('chart-clients', {
        chart: Object.assign({}, base.chart, { type: 'bar', height: 300 }),
        series: [{ name: @json(__('dashbord_trans.clients')), data: growth.values }],
        xaxis: { categories: growth.labels }, yaxis: { opposite: rtl },
        plotOptions: { bar: { borderRadius: 3, columnWidth: '45%' } }, noData: empty,
    });
});
</script>
@endsection
