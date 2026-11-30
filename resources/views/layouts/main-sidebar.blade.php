@php
    /** Sidebar entry helper: active state by route-name patterns. */
    $active = fn (...$patterns) => request()->routeIs(...$patterns) ? 'active' : '';
    $user   = auth()->user();
@endphp
<div class="app-menu navbar-menu">
    <div class="navbar-brand-box">
        <a href="{{ route('dashbord.index') }}" class="logo logo-dark">
            <span class="logo-sm"><img src="{{ asset('assets/images/logo-sm.png') }}" alt="Wesal" height="22"></span>
            <span class="logo-lg"><img src="{{ asset('assets/images/logo-wesal.png') }}" alt="Wesal CRM" height="44"></span>
        </a>
        <a href="{{ route('dashbord.index') }}" class="logo logo-light">
            <span class="logo-sm"><img src="{{ asset('assets/images/logo-sm.png') }}" alt="Wesal" height="22"></span>
            <span class="logo-lg"><img src="{{ asset('assets/images/logo-wesal.png') }}" alt="Wesal CRM" height="44"></span>
        </a>
        <button type="button" class="btn btn-sm p-0 fs-20 header-item float-end btn-vertical-sm-hover" id="vertical-hover">
            <i class="ri-record-circle-line"></i>
        </button>
    </div>

    <div id="scrollbar">
        <div class="container-fluid">
            <div id="two-column-menu"></div>
            <ul class="navbar-nav" id="navbar-nav">

                @can('Dashboard')
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $active('dashbord.*') }}" href="{{ route('dashbord.index') }}">
                            <i class="mdi mdi-view-dashboard-outline"></i> <span>{{ __('main_trans.dashboard') }}</span>
                        </a>
                    </li>
                @endcan

                {{-- ================= CRM ================= --}}
                @if ($user?->canany(['clients', 'projects', 'offers', 'contracts']))
                    <li class="menu-title"><span>{{ __('main_trans.crm') }}</span></li>
                @endif
                @can('clients')
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $active('clients.*') }}" href="{{ route('clients.index') }}">
                            <i class="mdi mdi-account-group-outline"></i> <span>{{ __('main_trans.clients') }}</span>
                        </a>
                    </li>
                @endcan
                @can('projects')
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $active('projects.*') }}" href="{{ route('projects.index') }}">
                            <i class="mdi mdi-briefcase-outline"></i> <span>{{ __('main_trans.projects') }}</span>
                        </a>
                    </li>
                @endcan
                @can('offers')
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $active('offers.*') }}" href="{{ route('offers.index') }}">
                            <i class="mdi mdi-tag-multiple-outline"></i> <span>{{ __('main_trans.offers') }}</span>
                        </a>
                    </li>
                @endcan
                @can('contracts')
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $active('contracts.*') }}" href="{{ route('contracts.index') }}">
                            <i class="mdi mdi-file-sign"></i> <span>{{ __('main_trans.contracts') }}</span>
                        </a>
                    </li>
                @endcan

                {{-- ================= Finance ================= --}}
                @can('finance')
                    <li class="menu-title"><span>{{ __('main_trans.finance') }}</span></li>
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $active('finance.index', 'finance.transactions.*') }}" href="{{ route('finance.transactions.index') }}">
                            <i class="mdi mdi-swap-horizontal-bold"></i> <span>{{ __('main_trans.transactions') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $active('finance.accounts.*') }}" href="{{ route('finance.accounts.manage') }}">
                            <i class="mdi mdi-bank-outline"></i> <span>{{ __('main_trans.accounts') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $active('finance.items.*') }}" href="{{ route('finance.items.index') }}">
                            <i class="mdi mdi-format-list-bulleted-type"></i> <span>{{ __('main_trans.items') }}</span>
                        </a>
                    </li>
                @endcan

                {{-- ================= HR ================= --}}
                @if ($user?->canany(['employees', 'attendance', 'leaves']))
                    <li class="menu-title"><span>{{ __('main_trans.hr') }}</span></li>
                @endif
                @can('employees')
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $active('employees.index', 'employees.create', 'employees.edit', 'employees.show') }}" href="{{ route('employees.index') }}">
                            <i class="mdi mdi-account-tie-outline"></i> <span>{{ __('main_trans.employees') }}</span>
                        </a>
                    </li>
                    @can('employee-salary')
                        <li class="nav-item">
                            <a class="nav-link menu-link {{ $active('employees.salaries', 'salaries.*') }}" href="{{ route('employees.salaries') }}">
                                <i class="mdi mdi-cash-multiple"></i> <span>{{ __('main_trans.salaries') }}</span>
                            </a>
                        </li>
                    @endcan
                    @can('employee-shift')
                        <li class="nav-item">
                            <a class="nav-link menu-link {{ $active('shifts.*') }}" href="{{ route('shifts.manage') }}">
                                <i class="mdi mdi-calendar-clock"></i> <span>{{ __('main_trans.shifts') }}</span>
                            </a>
                        </li>
                    @endcan
                @endcan
                @can('leaves')
                    <li class="nav-item">
                        {{-- One entry for the whole leaves module (requests, apply, balances tabs) --}}
                        <a class="nav-link menu-link {{ $active('employees.leaves', 'leaves.*', 'leave-balances.*') }}" href="{{ route('employees.leaves') }}">
                            <i class="ri-calendar-event-line"></i> <span>{{ __('main_trans.leaves') }}</span>
                        </a>
                    </li>
                @endcan
                @can('attendance')
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $active('attendance.check') }}" href="{{ route('attendance.check') }}">
                            <i class="mdi mdi-clock-outline"></i> <span>{{ __('main_trans.attendance_check') }}</span>
                        </a>
                    </li>
                    @can('attendance-list')
                        <li class="nav-item">
                            <a class="nav-link menu-link {{ $active('attendance.manage', 'attendance.attendanceedit') }}" href="{{ route('attendance.manage') }}">
                                <i class="mdi mdi-clipboard-text-clock-outline"></i> <span>{{ __('main_trans.attendance_manage') }}</span>
                            </a>
                        </li>
                    @endcan
                @endcan

                {{-- ================= System ================= --}}
                @if ($user?->canany(['users', 'notifications', 'settings']))
                    <li class="menu-title"><span>{{ __('main_trans.system') }}</span></li>
                @endif
                @can('users')
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $active('users.*') }}" href="{{ route('users.index') }}">
                            <i class="mdi mdi-account-lock-outline"></i> <span>{{ __('main_trans.users') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $active('roles.*') }}" href="{{ route('roles.index') }}">
                            <i class="mdi mdi-shield-account-outline"></i> <span>{{ __('main_trans.role_management') }}</span>
                        </a>
                    </li>
                @endcan
                <li class="nav-item">
                    <a class="nav-link menu-link {{ $active('notifications.*') }}" href="{{ route('notifications.index') }}">
                        <i class="mdi mdi-bell-outline"></i> <span>{{ __('main_trans.notifications') }}</span>
                    </a>
                </li>
                @can('settings')
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $active('settings.*', 'countries.*', 'government.*', 'city.*', 'area.*', 'currencies.*', 'nationalities_settings.*') }}" href="{{ route('settings.index') }}">
                            <i class="mdi mdi-cog-outline"></i> <span>{{ __('main_trans.settings') }}</span>
                        </a>
                    </li>
                @endcan
            </ul>
        </div>
    </div>
    <div class="sidebar-background"></div>
</div>
<div class="vertical-overlay"></div>
