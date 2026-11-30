@php
    $locale = app()->getLocale();
    $other  = __('login_trans.other_lang_code');
@endphp
<!doctype html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#050506">
    <title>@yield('title') | {{ __('main_trans.title') }}</title>
    <link rel="icon" href="{{ asset('assets/images/logo-sm.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/css/icons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/auth.css') }}?v=1" rel="stylesheet">
</head>
<body class="auth-body">
<div class="auth-shell">

    {{-- ================= Brand panel ================= --}}
    <aside class="auth-brand" aria-hidden="true">
        <div class="auth-logo"><img src="{{ asset('assets/images/logo-wesal.png') }}" alt=""></div>

        <div class="auth-brand-body">
            <span class="auth-tag"><i class="ri-sparkling-2-line"></i> {{ __('login_trans.tagline') }}</span>
            <h1 class="auth-headline">{!! str_replace(e(__('login_trans.headline_mark')), '<span>' . e(__('login_trans.headline_mark')) . '</span>', e(__('login_trans.headline'))) !!}</h1>
            <p class="auth-sub">{{ __('login_trans.subheadline') }}</p>

            <div class="auth-features">
                @foreach (['clients' => 'ri-user-star-line', 'pipeline' => 'ri-git-merge-line', 'finance' => 'ri-line-chart-line', 'team' => 'ri-team-line'] as $key => $icon)
                    <div class="auth-feature">
                        <span class="auth-feature-icon"><i class="{{ $icon }}"></i></span>
                        <div>
                            <strong>{{ __("login_trans.features.$key.title") }}</strong>
                            <small>{{ __("login_trans.features.$key.text") }}</small>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="auth-preview">
                <div class="auth-kpis">
                    <div class="auth-kpi"><small>{{ __('login_trans.preview_revenue') }}</small><b>1.28M</b> <span class="up">▲ 12%</span></div>
                    <div class="auth-kpi"><small>{{ __('login_trans.preview_deals') }}</small><b>48</b> <span class="up">▲ 6</span></div>
                    <div class="auth-kpi"><small>{{ __('login_trans.preview_win') }}</small><b>62%</b> <span class="up">▲ 4%</span></div>
                </div>
                <div class="auth-chart-title"><span>{{ __('login_trans.preview_pipeline') }}</span><span>12M</span></div>
                <div class="auth-bars">
                    @foreach ([38, 52, 45, 63, 58, 72, 66, 80, 74, 88, 83, 96] as $h)
                        <span style="height: {{ $h }}%"></span>
                    @endforeach
                </div>
                <div class="auth-stages"><i style="flex: 4"></i><i style="flex: 3"></i><i style="flex: 2"></i><i style="flex: 1.2"></i></div>
            </div>
        </div>

        <div class="auth-brand-foot">© {{ date('Y') }} {{ __('main_trans.title') }} — {{ __('login_trans.rights') }}</div>
    </aside>

    {{-- ================= Form panel ================= --}}
    <main class="auth-panel">
        <div class="auth-panel-top">
            <span class="auth-mobile-logo"><img src="{{ asset('assets/images/logo-wesal.png') }}" alt="{{ __('main_trans.title') }}"></span>
            <a class="auth-lang" href="{{ request()->fullUrlWithQuery(['lang' => $other]) }}" hreflang="{{ $other }}">
                <i class="ri-global-line"></i> {{ __('login_trans.other_lang') }}
            </a>
        </div>

        <div class="auth-card">
            @yield('content')
        </div>

        <div class="auth-panel-foot">
            <span class="auth-secure"><i class="ri-shield-check-line"></i> {{ __('login_trans.secure') }}</span>
            <span>© {{ date('Y') }} {{ __('main_trans.title') }}</span>
        </div>
    </main>
</div>

<script>
    // Show / hide password
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-toggle-password'));
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.querySelector('i').className = show ? 'ri-eye-off-line' : 'ri-eye-line';
        });
    });
    // Loading state on submit (prevents double submits)
    document.querySelectorAll('form[data-auth-form]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var btn = form.querySelector('.auth-btn');
            if (!btn) return;
            btn.classList.add('is-loading');
            btn.setAttribute('disabled', 'disabled');
            var label = btn.querySelector('.auth-btn-label');
            if (label && btn.dataset.loadingText) label.textContent = btn.dataset.loadingText;
        });
    });
</script>
</body>
</html>
