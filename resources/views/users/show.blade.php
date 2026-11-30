@extends('layouts.master')

@section('title', __('user_management_trans.user_show'))

@section('content')
    <div class="page-title-box d-flex align-items-center justify-content-between">
        <h4 class="mb-0">{{ __('user_management_trans.user_show') }}</h4>
        <a class="btn btn-sm btn-light" href="{{ route('users.index') }}">
            <i class="mdi mdi-arrow-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}"></i> {{ __('user_management_trans.back') }}
        </a>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="d-flex align-items-center gap-3 mb-4">
                <span class="avatar-md"><span class="avatar-title rounded-circle soft-primary fs-3 fw-bold">{{ mb_substr($user->name, 0, 1) }}</span></span>
                <div>
                    <h5 class="mb-1">{{ $user->name }}</h5>
                    <span class="badge {{ $user->Status === 'Enabled' ? 'soft-success' : 'soft-danger' }}">
                        {{ __('user_management_trans.' . ($user->Status === 'Enabled' ? 'Enabled' : 'not_Enabled')) }}
                    </span>
                </div>
            </div>

            <dl class="row mb-0">
                <dt class="col-sm-3 text-muted">{{ __('user_management_trans.email') }}</dt>
                <dd class="col-sm-9">{{ $user->email }}</dd>

                <dt class="col-sm-3 text-muted">{{ __('user_management_trans.employee') }}</dt>
                <dd class="col-sm-9">{{ $user->employee?->full_name ?? '-' }}</dd>

                <dt class="col-sm-3 text-muted">{{ __('user_management_trans.role') }}</dt>
                <dd class="col-sm-9">
                    @forelse ($user->getRoleNames() as $role)
                        <span class="badge soft-primary me-1">{{ $role }}</span>
                    @empty
                        -
                    @endforelse
                </dd>
            </dl>
        </div>
    </div>
@endsection
