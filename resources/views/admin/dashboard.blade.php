@extends('layouts.app')

@section('title', __('Administration'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0"><i class="bi bi-speedometer2 me-2"></i>{{ __('Administration overview') }}</h1>
    <a href="{{ route('admin.users') }}" class="btn btn-primary"><i class="bi bi-people me-1"></i>{{ __('Manage users') }}</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">@include('partials.stat-card', ['icon' => 'bi-journal-bookmark', 'label' => __('Titles / copies'), 'value' => $stats['titles'] . ' / ' . $stats['copies']])</div>
    <div class="col-md-3">@include('partials.stat-card', ['icon' => 'bi-journal-arrow-up', 'label' => __('Active loans'), 'value' => $stats['activeLoans'], 'variant' => 'info'])</div>
    <div class="col-md-3">@include('partials.stat-card', ['icon' => 'bi-exclamation-octagon', 'label' => __('Overdue'), 'value' => $stats['overdue'], 'variant' => 'danger'])</div>
    <div class="col-md-3">@include('partials.stat-card', ['icon' => 'bi-bookmark', 'label' => __('Pending reservations'), 'value' => $stats['pendingReservations'], 'variant' => 'secondary'])</div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header"><strong>{{ __('Users by role') }}</strong></div>
            <ul class="list-group list-group-flush">
                @foreach (\App\Enums\RoleType::cases() as $role)
                    <li class="list-group-item d-flex justify-content-between">
                        {{ $role->label() }}
                        <span class="badge text-bg-primary rounded-pill">{{ $roleCounts[$role->value] ?? 0 }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="card border-0 shadow-sm">
            <div class="card-header"><strong>{{ __('Fines') }}</strong></div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item d-flex justify-content-between">{{ __('Outstanding') }} <span class="text-danger fw-semibold">{{ number_format($stats['unpaidFines'], 2) }}</span></li>
                <li class="list-group-item d-flex justify-content-between">{{ __('Collected') }} <span class="text-success fw-semibold">{{ number_format($stats['collectedFines'], 2) }}</span></li>
            </ul>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header d-flex justify-content-between">
                <strong>{{ __('Recent circulation') }}</strong>
                <a href="{{ route('librarian.history') }}" class="small">{{ __('Full history') }}</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>{{ __('Member') }}</th><th>{{ __('Title') }}</th><th>{{ __('Borrowed') }}</th><th>{{ __('Status') }}</th></tr></thead>
                    <tbody>
                        @forelse ($recentLoans as $loan)
                            <tr>
                                <td>{{ $loan->user->name }}</td>
                                <td>{{ $loan->book->title }}</td>
                                <td>{{ $loan->borrowed_at->translatedFormat('d M Y') }}</td>
                                <td>@include('partials.status-badge', ['status' => $loan->isOverdue() ? 'overdue' : $loan->status])</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-body-secondary text-center py-3">{{ __('No circulation activity yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
