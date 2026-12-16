@extends('layouts.app')

@section('title', __('Circulation Desk'))

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="h4 mb-0"><i class="bi bi-arrow-left-right me-2"></i>{{ __('Circulation desk') }}</h1>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#checkoutModal">
        <i class="bi bi-box-arrow-up-right me-1"></i>{{ __('New checkout') }}
    </button>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">@include('partials.stat-card', ['icon' => 'bi-journal-arrow-up', 'label' => __('On loan'), 'value' => $stats['active']])</div>
    <div class="col-md-4">@include('partials.stat-card', ['icon' => 'bi-exclamation-octagon', 'label' => __('Overdue'), 'value' => $stats['overdue'], 'variant' => 'danger'])</div>
    <div class="col-md-4">@include('partials.stat-card', ['icon' => 'bi-journal-arrow-down', 'label' => __('Returned today'), 'value' => $stats['returnedToday'], 'variant' => 'success'])</div>
</div>

<ul class="nav nav-tabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-loans" type="button" role="tab">{{ __('Active loans') }} <span class="badge text-bg-secondary">{{ $activeLoans->count() }}</span></button>
    </li>
</ul>

<div class="tab-content card border-0 border-top-0 shadow-sm rounded-0 rounded-bottom">
    <div class="tab-pane fade show active card-body" id="tab-loans" role="tabpanel">
        <div class="table-responsive">
            <table class="table table-hover datatable w-100" data-order='[[4,"asc"]]' data-empty="{{ __('No books are currently on loan.') }}">
                <thead>
                    <tr>
                        <th>{{ __('Member') }}</th>
                        <th>{{ __('Title') }}</th>
                        <th>{{ __('ISBN') }}</th>
                        <th>{{ __('Borrowed') }}</th>
                        <th>{{ __('Due') }}</th>
                        <th>{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($activeLoans as $loan)
                        <tr class="{{ $loan->isOverdue() ? 'table-danger' : '' }}">
                            <td>{{ $loan->user->name }}<div class="small text-body-secondary">{{ $loan->user->membership_number }}</div></td>
                            <td>{{ $loan->book->title }}</td>
                            <td><code>{{ $loan->book->isbn }}</code></td>
                            <td data-order="{{ $loan->borrowed_at->timestamp }}">{{ $loan->borrowed_at->translatedFormat('d M Y') }}</td>
                            <td data-order="{{ $loan->due_at->timestamp }}">{{ $loan->due_at->translatedFormat('d M Y') }}</td>
                            <td>
                                @if ($loan->isOverdue())
                                    @include('partials.status-badge', ['status' => 'overdue'])
                                @else
                                    @include('partials.status-badge', ['status' => $loan->status])
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="checkoutModal" tabindex="-1" aria-labelledby="checkoutModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('librarian.checkout') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title h5" id="checkoutModalLabel"><i class="bi bi-box-arrow-up-right me-2"></i>{{ __('Checkout a book') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="checkout-member" class="form-label">{{ __('Member email or membership number') }}</label>
                    <input type="text" id="checkout-member" name="member" value="{{ old('member') }}" class="form-control" dir="ltr" required maxlength="191" placeholder="MBR-26-000123">
                </div>
                <div class="mb-3">
                    <label for="checkout-isbn" class="form-label">{{ __('Book ISBN') }}</label>
                    <input type="text" id="checkout-isbn" name="isbn" value="{{ old('isbn') }}" class="form-control" dir="ltr" required maxlength="20" placeholder="9780000000000">
                </div>
                <p class="small text-body-secondary mb-0">
                    {{ __('Loan period: :days days', ['days' => config('library.loan_period_days')]) }} &middot;
                    {{ __('Limit: :count active loans per member.', ['count' => config('library.max_active_loans')]) }}
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                <button type="submit" class="btn btn-primary">{{ __('Issue book') }}</button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
    (function () {
        document.getElementById('checkoutModal').addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            if (trigger && trigger.dataset.isbn) {
                this.querySelector('[name="member"]').value = trigger.dataset.member;
                this.querySelector('[name="isbn"]').value = trigger.dataset.isbn;
            }
        });


        @if (old('member') || old('isbn'))
            bootstrap.Modal.getOrCreateInstance(document.getElementById('checkoutModal')).show();
        @endif
    })();
</script>
@endpush
