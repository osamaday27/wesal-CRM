@extends('layouts.master')

@section('title', __('settings_trans.settings'))

@php
    $groups = [
        __('settings_trans.location_settings_group') => [
            ['key' => 'countries',     'route' => 'countries.index',              'icon' => 'mdi-earth',               'tone' => 'soft-primary',   'label' => __('settings_trans.countries'),     'can' => 'settings'],
            ['key' => 'government',    'route' => 'government.index',             'icon' => 'mdi-map-outline',         'tone' => 'soft-info',      'label' => __('settings_trans.governorate'),   'can' => 'settings'],
            ['key' => 'city',          'route' => 'city.index',                   'icon' => 'mdi-city-variant-outline','tone' => 'soft-secondary', 'label' => __('settings_trans.city'),          'can' => 'settings'],
            ['key' => 'area',          'route' => 'area.index',                   'icon' => 'mdi-map-marker-radius',   'tone' => 'soft-success',   'label' => __('settings_trans.area'),          'can' => 'settings'],
            ['key' => 'nationalities', 'route' => 'nationalities_settings.index', 'icon' => 'mdi-passport',            'tone' => 'soft-warning',   'label' => __('settings_trans.nationalities'), 'can' => 'settings'],
        ],
        __('settings_trans.finance_settings_group') => [
            ['key' => 'currencies', 'route' => 'currencies.index',        'icon' => 'mdi-currency-usd',           'tone' => 'soft-success', 'label' => __('settings_trans.currencies'), 'can' => 'settings'],
            ['key' => 'accounts',   'route' => 'finance.accounts.manage', 'icon' => 'mdi-bank-outline',           'tone' => 'soft-primary', 'label' => __('settings_trans.accounts'),   'can' => 'finance-list'],
            ['key' => 'items',      'route' => 'finance.items.index',     'icon' => 'mdi-format-list-bulleted',   'tone' => 'soft-info',    'label' => __('settings_trans.items'),      'can' => 'finance-list'],
        ],
        __('settings_trans.hr_settings_group') => [
            ['key' => 'shifts',         'route' => 'shifts.manage',         'icon' => 'mdi-calendar-clock', 'tone' => 'soft-warning', 'label' => __('settings_trans.shifts'),         'can' => 'employee-shift'],
            ['key' => 'leave_balances', 'route' => 'leave-balances.manage', 'icon' => 'mdi-scale-balance',  'tone' => 'soft-success', 'label' => __('settings_trans.leave_balances'), 'can' => 'leaves-list'],
        ],
        __('settings_trans.security_settings_group') => [
            ['key' => 'roles', 'route' => 'roles.index', 'icon' => 'mdi-shield-account-outline', 'tone' => 'soft-danger',  'label' => __('settings_trans.roles'), 'can' => 'role-list'],
            ['key' => 'users', 'route' => 'users.index', 'icon' => 'mdi-account-lock-outline',   'tone' => 'soft-primary', 'label' => __('settings_trans.users'), 'can' => 'users-list'],
        ],
    ];
@endphp

@section('content')
    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
        <div>
            <h4 class="mb-1">{{ __('settings_trans.settings') }}</h4>
            <p class="text-muted mb-0 small">{{ __('settings_trans.settings_hub_hint') }}</p>
        </div>
        <ol class="breadcrumb m-0">
            <li class="breadcrumb-item"><a href="{{ route('dashbord.index') }}">{{ __('main_trans.dashboard') }}</a></li>
            <li class="breadcrumb-item active">{{ __('settings_trans.system_settings') }}</li>
        </ol>
    </div>

    @foreach ($groups as $title => $cards)
        @php $visible = array_filter($cards, fn ($c) => auth()->user()->can($c['can'])); @endphp
        @continue(empty($visible))

        <h6 class="text-uppercase text-muted fw-bold small mt-2 mb-3">{{ $title }}</h6>
        <div class="row g-3 mb-3">
            @foreach ($visible as $card)
                <div class="col-xxl-3 col-lg-4 col-sm-6">
                    <a href="{{ route($card['route']) }}" class="card settings-card h-100 mb-0 text-reset">
                        <div class="card-body d-flex align-items-center gap-3">
                            <span class="settings-icon {{ $card['tone'] }}"><i class="mdi {{ $card['icon'] }}"></i></span>
                            <div class="flex-grow-1">
                                <h6 class="mb-1 fw-bold">{{ $card['label'] }}</h6>
                                <small class="text-muted">{{ number_format($counts[$card['key']] ?? 0) }} {{ __('settings_trans.records') }}</small>
                            </div>
                            <i class="mdi {{ app()->getLocale() === 'ar' ? 'mdi-chevron-left' : 'mdi-chevron-right' }} fs-4 text-muted"></i>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    @endforeach
@endsection
