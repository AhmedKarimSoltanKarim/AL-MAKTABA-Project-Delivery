@extends('layouts.app')

@section('title', __('My profile'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0"><i class="bi bi-person-gear me-2"></i>{{ __('My profile') }}</h1>
    <a href="{{ route('member.dashboard') }}" class="btn btn-outline-secondary btn-sm">{{ __('Back to My Library') }}</a>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 text-body-secondary text-uppercase mb-3">{{ __('Membership') }}</h2>
                <dl class="row small mb-0">
                    <dt class="col-5">{{ __('Number') }}</dt><dd class="col-7"><code>{{ $member->membership_number }}</code></dd>
                    <dt class="col-5">{{ __('Email') }}</dt><dd class="col-7 text-break" dir="ltr">{{ $member->email }}</dd>
                    <dt class="col-5">{{ __('Member since') }}</dt><dd class="col-7">{{ $member->created_at->translatedFormat('d M Y') }}</dd>
                    <dt class="col-5">{{ __('Loans to date') }}</dt><dd class="col-7">{{ $loanCount }}</dd>
                    <dt class="col-5">{{ __('Status') }}</dt>
                    <dd class="col-7 mb-0"><span class="badge text-bg-success">{{ __('Active') }}</span></dd>
                </dl>
                <p class="small text-body-secondary mt-3 mb-0">{{ __('To change your email address, please contact the library desk.') }}</p>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <form method="POST" action="{{ route('member.profile.update') }}" class="card border-0 shadow-sm" novalidate>
            @csrf
            @method('PUT')
            <div class="card-body">
                <h2 class="h6 text-body-secondary text-uppercase mb-3">{{ __('Personal details') }}</h2>
                <div class="row g-3">
                    <div class="col-12">
                        <label for="name" class="form-label">{{ __('Full name') }}</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $member->name) }}"
                               class="form-control @error('name') is-invalid @enderror" required maxlength="150">
                    </div>
                    <div class="col-md-6">
                        <label for="phone" class="form-label">{{ __('Phone') }}</label>
                        <input type="tel" id="phone" name="phone" value="{{ old('phone', $member->phone) }}" dir="ltr"
                               class="form-control @error('phone') is-invalid @enderror" maxlength="32">
                    </div>
                    <div class="col-md-6">
                        <label for="address" class="form-label">{{ __('Address') }}</label>
                        <input type="text" id="address" name="address" value="{{ old('address', $member->address) }}"
                               class="form-control @error('address') is-invalid @enderror" maxlength="255">
                    </div>
                </div>

                <hr class="my-4">

                <h2 class="h6 text-body-secondary text-uppercase mb-1">{{ __('Change password') }}</h2>
                <p class="small text-body-secondary">{{ __('Leave blank to keep your current password.') }}</p>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="current_password" class="form-label">{{ __('Current password') }}</label>
                        <input type="password" id="current_password" name="current_password"
                               class="form-control @error('current_password') is-invalid @enderror" autocomplete="current-password">
                    </div>
                    <div class="col-md-4">
                        <label for="password" class="form-label">{{ __('New password') }}</label>
                        <input type="password" id="password" name="password"
                               class="form-control @error('password') is-invalid @enderror" autocomplete="new-password">
                    </div>
                    <div class="col-md-4">
                        <label for="password_confirmation" class="form-label">{{ __('Confirm new password') }}</label>
                        <input type="password" id="password_confirmation" name="password_confirmation"
                               class="form-control" autocomplete="new-password">
                    </div>
                </div>
            </div>
            <div class="card-footer bg-body text-end">
                <button type="submit" class="btn btn-primary">{{ __('Save changes') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
