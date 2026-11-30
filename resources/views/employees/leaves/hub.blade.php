@extends('layouts.master')

@section('title', __('leaves_trans.module'))

@php
    $u    = auth()->user();
    $tabs = array_filter([
        'requests' => ($u->can('viewAny', \App\Models\Leave::class) || $u->employee_id)
            ? ['route' => 'employees.leaves', 'icon' => 'ri-file-list-3-line', 'label' => __('leaves_trans.tab_requests')] : null,
        'apply'    => $u->can('create', \App\Models\Leave::class)
            ? ['route' => 'leaves.create', 'icon' => 'ri-add-circle-line', 'label' => __('leaves_trans.tab_apply')] : null,
        'balances' => $u->can('viewAny', \App\Models\LeaveBalance::class)
            ? ['route' => 'leave-balances.manage', 'icon' => 'ri-scales-3-line', 'label' => __('leaves_trans.tab_balances')] : null,
    ]);
@endphp

@section('content')
<div class="lv">
    <div class="page-title-box d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-3">
            <span class="lv-icon lv-tone-primary"><i class="ri-calendar-event-line"></i></span>
            <div>
                <h4 class="mb-1">{{ __('leaves_trans.module') }}</h4>
                <p class="text-muted mb-0 small">{{ __('leaves_trans.module_hint') }}</p>
            </div>
        </div>
        @if ($tab !== 'apply' && isset($tabs['apply']))
            <a href="{{ route('leaves.create') }}" class="btn btn-primary">
                <i class="ri-add-line align-middle"></i> {{ __('leaves_trans.new') }}
            </a>
        @endif
    </div>

    <nav class="lv-tabs" aria-label="{{ __('leaves_trans.module') }}">
        @foreach ($tabs as $key => $t)
            <a href="{{ route($t['route']) }}" class="{{ $tab === $key ? 'active' : '' }}" @if ($tab === $key) aria-current="page" @endif>
                <i class="{{ $t['icon'] }}"></i> {{ $t['label'] }}
            </a>
        @endforeach
    </nav>

    @if ($tab === 'apply')
        @livewire('employees.leaves.create')
    @elseif ($tab === 'balances')
        @livewire('leave-balances.manage')
    @else
        @livewire('employees.leaves.index')
    @endif
</div>
@endsection
