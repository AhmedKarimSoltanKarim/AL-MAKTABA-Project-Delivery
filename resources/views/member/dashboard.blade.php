@extends('layouts.app')

@section('title', __('My Library'))

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h4 mb-0">{{ __('Welcome back, :name', ['name' => $member->name]) }}</h1>
        <span class="text-body-secondary small">{{ __('Membership :number', ['number' => $member->membership_number]) }}</span>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('member.profile') }}" class="btn btn-outline-secondary"><i class="bi bi-person-gear me-1"></i>{{ __('My profile') }}</a>
        <a href="{{ route('catalog.index') }}" class="btn btn-primary"><i class="bi bi-search me-1"></i>{{ __('Find a book') }}</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">@include('partials.stat-card', ['icon' => 'bi-journal-arrow-up', 'label' => __('Active loans'), 'value' => $activeLoans->count() . ' / ' . $maxLoans])</div>
    <div class="col-md-4">@include('partials.stat-card', ['icon' => 'bi-exclamation-triangle', 'label' => __('Overdue'), 'value' => $activeLoans->filter->isOverdue()->count(), 'variant' => 'danger'])</div>
    <div class="col-md-4">@include('partials.stat-card', ['icon' => 'bi-cash-coin', 'label' => __('Outstanding fines'), 'value' => number_format($outstandingFines, 2), 'variant' => $outstandingFines > 0 ? 'danger' : 'success'])</div>
</div>

<div class="row g-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header d-flex justify-content-between">
                <strong>{{ __('Currently borrowed') }}</strong>
                <a href="{{ route('member.loans') }}" class="small">{{ __('Full history') }}</a>
            </div>
            <ul class="list-group list-group-flush">
                @forelse ($activeLoans as $loan)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <a href="{{ route('catalog.show', $loan->book) }}" class="fw-semibold text-decoration-none">{{ $loan->book->title }}</a>
                            <div class="small text-body-secondary">{{ $loan->book->author->name }}</div>
                        </div>
                        <div class="text-end small">
                            @if ($loan->isOverdue())
                                <span class="badge text-bg-danger">{{ __('Overdue :days d', ['days' => $loan->daysOverdue()]) }}</span>
                            @else
                                <span class="badge text-bg-primary">{{ __('Due :date', ['date' => $loan->due_at->translatedFormat('d M Y')]) }}</span>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="list-group-item text-body-secondary">{{ __('You have no books on loan.') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
