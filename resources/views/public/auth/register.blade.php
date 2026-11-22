@extends('layouts.app')

@section('title', __('Become a member'))

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-4"><i class="bi bi-person-plus me-2"></i>{{ __('Membership registration') }}</h1>

                <form method="POST" action="{{ route('register.store') }}" novalidate>
                    @csrf
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="name" class="form-label">{{ __('Full name') }}</label>
                            <input type="text" id="name" name="name" value="{{ old('name') }}"
                                   class="form-control @error('name') is-invalid @enderror" required maxlength="150">
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">{{ __('Email address') }}</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" dir="ltr"
                                   class="form-control @error('email') is-invalid @enderror" required autocomplete="username">
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">{{ __('Phone') }} <span class="text-body-secondary">({{ __('optional') }})</span></label>
                            <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" dir="ltr"
                                   class="form-control @error('phone') is-invalid @enderror" maxlength="32">
                        </div>
                        <div class="col-12">
                            <label for="address" class="form-label">{{ __('Address') }} <span class="text-body-secondary">({{ __('optional') }})</span></label>
                            <input type="text" id="address" name="address" value="{{ old('address') }}"
                                   class="form-control @error('address') is-invalid @enderror" maxlength="255">
                        </div>
                        <div class="col-md-6">
                            <label for="password" class="form-label">{{ __('Password') }}</label>
                            <input type="password" id="password" name="password"
                                   class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
                            <div class="form-text">{{ __('At least 8 characters with letters and numbers.') }}</div>
                        </div>
                        <div class="col-md-6">
                            <label for="password_confirmation" class="form-label">{{ __('Confirm password') }}</label>
                            <input type="password" id="password_confirmation" name="password_confirmation"
                                   class="form-control" required autocomplete="new-password">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mt-4">{{ __('Create membership') }}</button>
                </form>

                <p class="text-center small text-body-secondary mt-4 mb-0">
                    {{ __('Already registered?') }} <a href="{{ route('login') }}">{{ __('Sign in') }}</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
