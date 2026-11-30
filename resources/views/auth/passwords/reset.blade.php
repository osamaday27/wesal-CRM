@extends('layouts.auth')

@section('title', __('login_trans.set_new_title'))

@section('content')
    <span class="auth-card-icon"><i class="ri-lock-password-line"></i></span>
    <h2 class="auth-title">{{ __('login_trans.set_new_title') }}</h2>
    <p class="auth-intro">{{ __('login_trans.set_new_intro') }}</p>

    <form method="POST" action="{{ route('password.update') }}" data-auth-form novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="auth-field">
            <div class="auth-label-row"><label class="auth-label" for="email">{{ __('login_trans.email') }}</label></div>
            <div class="auth-input">
                <i class="ri-mail-line"></i>
                <input id="email" name="email" type="email" autocomplete="email" dir="ltr" required
                       class="@error('email') is-invalid @enderror" value="{{ $email ?? old('email') }}">
            </div>
            @error('email') <div class="auth-error"><i class="ri-error-warning-line"></i>{{ $message }}</div> @enderror
        </div>

        <div class="auth-field">
            <div class="auth-label-row"><label class="auth-label" for="password">{{ __('login_trans.new_password') }}</label></div>
            <div class="auth-input">
                <i class="ri-lock-2-line"></i>
                <input id="password" name="password" type="password" autocomplete="new-password" required autofocus
                       class="@error('password') is-invalid @enderror">
                <button type="button" class="auth-toggle" data-toggle-password="password" aria-label="{{ __('login_trans.show_password') }}">
                    <i class="ri-eye-line"></i>
                </button>
            </div>
            @error('password') <div class="auth-error"><i class="ri-error-warning-line"></i>{{ $message }}</div> @enderror
        </div>

        <div class="auth-field">
            <div class="auth-label-row"><label class="auth-label" for="password-confirm">{{ __('login_trans.confirm_password') }}</label></div>
            <div class="auth-input">
                <i class="ri-lock-2-line"></i>
                <input id="password-confirm" name="password_confirmation" type="password" autocomplete="new-password" required>
            </div>
        </div>

        <button type="submit" class="auth-btn">
            <span class="auth-spinner" aria-hidden="true"></span>
            <i class="ri-check-double-line auth-btn-icon" aria-hidden="true"></i>
            <span class="auth-btn-label">{{ __('login_trans.reset_submit') }}</span>
        </button>
    </form>

    <a class="auth-link auth-back" href="{{ route('login') }}">
        <i class="ri-arrow-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}-line"></i> {{ __('login_trans.back_to_login') }}
    </a>
@endsection
