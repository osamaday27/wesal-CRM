@php
    $authUser    = auth()->user();
    $unreadCount = $authUser ? $authUser->unreadNotifications()->count() : 0;
    $latest      = $authUser ? $authUser->notifications()->latest()->limit(5)->get() : collect();
    $isAr        = app()->getLocale() === 'ar';
@endphp
<header id="page-topbar">
    <div class="layout-width">
        <div class="navbar-header">
            <div class="d-flex align-items-center">
                <div class="navbar-brand-box horizontal-logo">
                    <a href="{{ route('dashbord.index') }}" class="logo logo-dark">
                        <span class="logo-sm"><img src="{{ asset('assets/images/logo-sm.png') }}" alt="Wesal" height="22"></span>
                        <span class="logo-lg"><img src="{{ asset('assets/images/logo-wesal.png') }}" alt="Wesal CRM" height="40"></span>
                    </a>
                </div>

                <button type="button" class="btn btn-sm px-3 fs-16 header-item vertical-menu-btn topnav-hamburger shadow-none"
                        id="topnav-hamburger-icon" aria-label="{{ __('main_trans.toggle_menu') }}">
                    <span class="hamburger-icon"><span></span><span></span><span></span></span>
                </button>

                <h6 class="mb-0 ms-2 d-none d-md-block text-muted fw-semibold">@yield('title')</h6>
            </div>

            <div class="d-flex align-items-center gap-1">
                {{-- Language --}}
                <div class="dropdown topbar-head-dropdown header-item">
                    <button type="button" class="btn btn-icon btn-topbar btn-ghost-secondary rounded-circle shadow-none"
                            data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('main_trans.language') }}">
                        <img src="{{ asset($isAr ? 'assets/images/flags/eg.svg' : 'assets/images/flags/us.svg') }}" alt="" height="20" class="rounded">
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                        @foreach (LaravelLocalization::getSupportedLocales() as $code => $props)
                            <a class="dropdown-item py-2 {{ app()->getLocale() === $code ? 'active' : '' }}" rel="alternate" hreflang="{{ $code }}"
                               href="{{ LaravelLocalization::getLocalizedURL($code, null, [], true) }}">
                                <img src="{{ asset($code === 'ar' ? 'assets/images/flags/eg.svg' : 'assets/images/flags/us.svg') }}" alt="" class="me-2 rounded" height="16">
                                <span class="align-middle">{{ $props['native'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                {{-- Fullscreen --}}
                <div class="header-item d-none d-sm-flex">
                    <button type="button" class="btn btn-icon btn-topbar btn-ghost-secondary rounded-circle shadow-none"
                            data-toggle="fullscreen" aria-label="{{ __('main_trans.fullscreen') }}">
                        <i class="bx bx-fullscreen fs-22"></i>
                    </button>
                </div>

                {{-- Notifications --}}
                <div class="dropdown topbar-head-dropdown header-item">
                    <button type="button" class="btn btn-icon btn-topbar btn-ghost-secondary rounded-circle shadow-none position-relative"
                            data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('main_trans.notifications') }}">
                        <i class="bx bx-bell fs-22"></i>
                        @if ($unreadCount)
                            <span class="position-absolute topbar-badge translate-middle badge rounded-pill bg-danger">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                        @endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end p-0">
                        <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center">
                            <h6 class="m-0 fw-semibold">{{ __('main_trans.notifications') }}</h6>
                            @if ($unreadCount)
                                <span class="badge soft-danger">{{ $unreadCount }} {{ __('main_trans.new') }}</span>
                            @endif
                        </div>
                        <div style="max-height: 300px; overflow-y: auto;">
                            @forelse ($latest as $n)
                                <a href="{{ $n->data['url'] ?? route('notifications.index') }}" class="dropdown-item py-2 border-bottom {{ $n->read_at ? '' : 'bg-light' }}">
                                    <div class="fw-semibold small">{{ $n->data['title'] ?? __('main_trans.notification') }}</div>
                                    <small class="text-muted">{{ $n->created_at?->diffForHumans() }}</small>
                                </a>
                            @empty
                                <p class="text-muted text-center small my-3">{{ __('main_trans.no_notifications') }}</p>
                            @endforelse
                        </div>
                        <div class="p-2 text-center">
                            <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-soft-primary w-100">{{ __('main_trans.view_all') }}</a>
                        </div>
                    </div>
                </div>

                {{-- User --}}
                <div class="dropdown ms-sm-2 header-item topbar-user">
                    <button type="button" class="btn shadow-none" id="page-header-user-dropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="d-flex align-items-center">
                            <span class="avatar-xs">
                                <span class="avatar-title rounded-circle soft-primary fw-bold">{{ mb_substr($authUser?->name ?? '?', 0, 1) }}</span>
                            </span>
                            <span class="text-start ms-xl-2">
                                <span class="d-none d-xl-inline-block ms-1 fw-semibold user-name-text">{{ $authUser?->name }}</span>
                                <span class="d-none d-xl-block ms-1 fs-12 text-muted user-name-sub-text">{{ $authUser?->getRoleNames()->first() }}</span>
                            </span>
                        </span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                        <h6 class="dropdown-header">{{ __('main_trans.Welcome') }} {{ $authUser?->name }}</h6>
                        <a class="dropdown-item" href="{{ route('dashbord.index') }}"><i class="mdi mdi-view-dashboard-outline text-muted fs-16 align-middle me-1"></i> {{ __('main_trans.dashboard') }}</a>
                        <a class="dropdown-item" href="{{ route('notifications.index') }}"><i class="mdi mdi-bell-outline text-muted fs-16 align-middle me-1"></i> {{ __('main_trans.notifications') }}</a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item text-danger" href="{{ route('logout') }}"
                           onclick="event.preventDefault();document.getElementById('logout-form').submit();">
                            <i class="mdi mdi-logout fs-16 align-middle me-1"></i> {{ __('main_trans.logout') }}
                        </a>
                        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
