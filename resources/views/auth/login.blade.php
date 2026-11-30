@extends('layouts.auth')

@section('title', __('login_trans.page_title'))

@section('content')
    <span class="auth-card-icon"><i class="ri-shield-user-line"></i></span>
    <h2 class="auth-title">{{ __('login_trans.welcome') }}</h2>
    <p class="auth-intro">{{ __('login_trans.intro') }}</p>

    @if (session('status'))
        <div class="auth-alert is-success" role="status"><i class="ri-checkbox-circle-line"></i><span>{{ session('status') }}</span></div>
    @endif

    @if ($errors->any())
        <div class="auth-alert is-error" role="alert">
            <i class="ri-error-warning-line"></i>
            <span>{{ $errors->first('email') ?: $errors->first() }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" data-auth-form novalidate>
        @csrf

        <div class="auth-field">
            <div class="auth-label-row"><label class="auth-label" for="email">{{ __('login_trans.email') }}</label></div>
            <div class="auth-input">
                <i class="ri-mail-line"></i>
                <input id="email" name="email" type="email" inputmode="email" autocomplete="username" dir="ltr"
                       class="@error('email') is-invalid @enderror" value="{{ old('email') }}"
                       placeholder="{{ __('login_trans.email_ph') }}" required autofocus
                       @error('email') aria-invalid="true" @enderror>
            </div>
        </div>

        <div class="auth-field">
            <div class="auth-label-row">
                <label class="auth-label" for="password">{{ __('login_trans.password') }}</label>
                @if (Route::has('password.request'))
                    <a class="auth-link" href="{{ route('password.request') }}">{{ __('login_trans.forgot') }}</a>
                @endif
            </div>
            <div class="auth-input">
                <i class="ri-lock-2-line"></i>
                <input id="password" name="password" type="password" autocomplete="current-password"
                       class="@error('password') is-invalid @enderror" placeholder="{{ __('login_trans.password_ph') }}" required>
                <button type="button" class="auth-toggle" data-toggle-password="password"
                        aria-label="{{ __('login_trans.show_password') }}" aria-pressed="false">
                    <i class="ri-eye-line"></i>
                </button>
            </div>
            @error('password') <div class="auth-error"><i class="ri-error-warning-line"></i>{{ $message }}</div> @enderror
        </div>

        <label class="auth-check" for="remember">
            <input type="checkbox" id="remember" name="remember" {{ old('remember') ? 'checked' : '' }}>
            {{ __('login_trans.remember') }}
        </label>

        <button type="submit" class="auth-btn" data-loading-text="{{ __('login_trans.signing_in') }}">
            <span class="auth-spinner" aria-hidden="true"></span>
            <i class="ri-login-circle-line auth-btn-icon" aria-hidden="true"></i>
            <span class="auth-btn-label">{{ __('login_trans.submit') }}</span>
        </button>
    </form>

    <div class="auth-divider"><i class="ri-information-line"></i></div>
    <p class="auth-help">{{ __('login_trans.need_help') }}</p>
@endsection
