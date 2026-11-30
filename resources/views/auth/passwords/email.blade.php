@extends('layouts.auth')

@section('title', __('login_trans.reset_title'))

@section('content')
    <span class="auth-card-icon"><i class="ri-key-2-line"></i></span>
    <h2 class="auth-title">{{ __('login_trans.reset_title') }}</h2>
    <p class="auth-intro">{{ __('login_trans.reset_intro') }}</p>

    @if (session('status'))
        <div class="auth-alert is-success" role="status"><i class="ri-mail-check-line"></i><span>{{ session('status') }}</span></div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" data-auth-form novalidate>
        @csrf
        <div class="auth-field">
            <div class="auth-label-row"><label class="auth-label" for="email">{{ __('login_trans.email') }}</label></div>
            <div class="auth-input">
                <i class="ri-mail-line"></i>
                <input id="email" name="email" type="email" autocomplete="email" dir="ltr" required autofocus
                       class="@error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="{{ __('login_trans.email_ph') }}">
            </div>
            @error('email') <div class="auth-error"><i class="ri-error-warning-line"></i>{{ $message }}</div> @enderror
        </div>

        <button type="submit" class="auth-btn">
            <span class="auth-spinner" aria-hidden="true"></span>
            <i class="ri-send-plane-line auth-btn-icon" aria-hidden="true"></i>
            <span class="auth-btn-label">{{ __('login_trans.send_link') }}</span>
        </button>
    </form>

    <a class="auth-link auth-back" href="{{ route('login') }}">
        <i class="ri-arrow-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}-line"></i> {{ __('login_trans.back_to_login') }}
    </a>
@endsection
