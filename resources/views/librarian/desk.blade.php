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
    <div class="col-md-3">@include('partials.stat-card', ['icon' => 'bi-journal-arrow-up', 'label' => __('On loan'), 'value' => $stats['active']])</div>
    <div class="col-md-3">@include('partials.stat-card', ['icon' => 'bi-exclamation-octagon', 'label' => __('Overdue'), 'value' => $stats['overdue'], 'variant' => 'danger'])</div>
    <div class="col-md-3">@include('partials.stat-card', ['icon' => 'bi-journal-arrow-down', 'label' => __('Returned today'), 'value' => $stats['returnedToday'], 'variant' => 'success'])</div>
    <div class="col-md-3">@include('partials.stat-card', ['icon' => 'bi-cash-stack', 'label' => __('Unpaid fines'), 'value' => number_format($stats['unpaidTotal'], 2), 'variant' => 'warning'])</div>
</div>

<ul class="nav nav-tabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-loans" type="button" role="tab">{{ __('Active loans') }} <span class="badge text-bg-secondary">{{ $activeLoans->count() }}</span></button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-fines" type="button" role="tab">{{ __('Unpaid fines') }} <span class="badge text-bg-secondary">{{ $unpaidFines->count() }}</span></button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-reservations" type="button" role="tab">{{ __('Reservation queue') }} <span class="badge text-bg-secondary">{{ $pendingReservations->count() }}</span></button>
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
                        <th class="no-sort text-end">{{ __('Action') }}</th>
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
                                    <span class="badge text-bg-danger">{{ __('Overdue :days d', ['days' => $loan->daysOverdue()]) }}</span>
                                @else
                                    @include('partials.status-badge', ['status' => $loan->status])
                                @endif
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-success btn-sm"
                                        data-bs-toggle="modal" data-bs-target="#returnModal"
                                        data-action="{{ route('librarian.return', $loan) }}"
                                        data-title="{{ $loan->book->title }}"
                                        data-member="{{ $loan->user->name }}"
                                        data-due="{{ $loan->due_at->translatedFormat('d M Y') }}"
                                        data-overdue="{{ $loan->daysOverdue() }}"
                                        data-fine="{{ number_format($loan->accruedFine(), 2, '.', '') }}">
                                    <i class="bi bi-box-arrow-in-down-left me-1"></i>{{ __('Return') }}
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="tab-pane fade card-body" id="tab-fines" role="tabpanel">
        <div class="table-responsive">
            <table class="table table-hover datatable w-100" data-empty="{{ __('No unpaid fines.') }}">
                <thead>
                    <tr>
                        <th>{{ __('Member') }}</th>
                        <th>{{ __('Title') }}</th>
                        <th>{{ __('Days overdue') }}</th>
                        <th class="text-end">{{ __('Amount') }}</th>
                        <th>{{ __('Issued') }}</th>
                        <th class="no-sort text-end">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($unpaidFines as $fine)
                        <tr>
                            <td>{{ $fine->borrowRecord->user->name }}</td>
                            <td>{{ $fine->borrowRecord->book->title }}</td>
                            <td>{{ $fine->days_overdue }}</td>
                            <td class="text-end">{{ number_format((float) $fine->amount, 2) }}</td>
                            <td data-order="{{ $fine->created_at->timestamp }}">{{ $fine->created_at->translatedFormat('d M Y') }}</td>
                            <td class="text-end text-nowrap">
                                <form method="POST" action="{{ route('librarian.fines.settle', $fine) }}" class="d-inline" data-confirm="{{ __('Record payment of :amount?', ['amount' => number_format((float) $fine->amount, 2)]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="resolution" value="paid">
                                    <button type="submit" class="btn btn-outline-success btn-sm">{{ __('Paid') }}</button>
                                </form>
                                <form method="POST" action="{{ route('librarian.fines.settle', $fine) }}" class="d-inline" data-confirm="{{ __('Waive this fine?') }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="resolution" value="waived">
                                    <button type="submit" class="btn btn-outline-secondary btn-sm">{{ __('Waive') }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="tab-pane fade card-body" id="tab-reservations" role="tabpanel">
        <div class="table-responsive">
            <table class="table table-hover datatable w-100" data-order='[[2,"asc"]]' data-empty="{{ __('The reservation queue is empty.') }}">
                <thead>
                    <tr>
                        <th>{{ __('Member') }}</th>
                        <th>{{ __('Title') }}</th>
                        <th>{{ __('Reserved') }}</th>
                        <th>{{ __('Hold expires') }}</th>
                        <th class="no-sort text-end">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pendingReservations as $reservation)
                        <tr>
                            <td>{{ $reservation->user->name }}<div class="small text-body-secondary">{{ $reservation->user->membership_number }}</div></td>
                            <td>{{ $reservation->book->title }}</td>
                            <td data-order="{{ $reservation->reserved_at->timestamp }}">{{ $reservation->reserved_at->translatedFormat('d M Y H:i') }}</td>
                            <td data-order="{{ $reservation->expires_at?->timestamp }}">{{ $reservation->expires_at?->translatedFormat('d M Y') ?? __('Awaiting copy') }}</td>
                            <td class="text-end">
                                <button type="button" class="btn btn-outline-primary btn-sm"
                                        data-bs-toggle="modal" data-bs-target="#checkoutModal"
                                        data-member="{{ $reservation->user->membership_number ?? $reservation->user->email }}"
                                        data-isbn="{{ $reservation->book->isbn }}">
                                    {{ __('Issue') }}
                                </button>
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

<div class="modal fade" id="returnModal" tabindex="-1" aria-labelledby="returnModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="#" class="modal-content">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title h5" id="returnModalLabel"><i class="bi bi-box-arrow-in-down-left me-2"></i>{{ __('Confirm return') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <dl class="row mb-0">
                    <dt class="col-4">{{ __('Title') }}</dt><dd class="col-8" data-field="title"></dd>
                    <dt class="col-4">{{ __('Member') }}</dt><dd class="col-8" data-field="member"></dd>
                    <dt class="col-4">{{ __('Due') }}</dt><dd class="col-8" data-field="due"></dd>
                </dl>
                <div class="alert alert-warning mt-3 mb-0 d-none" data-field="fine-warning"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                <button type="submit" class="btn btn-success">{{ __('Confirm return') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const fineWarning = @json(__('Overdue by :days day(s). A fine of :amount will be issued.'));

        document.getElementById('checkoutModal').addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            if (trigger && trigger.dataset.isbn) {
                this.querySelector('[name="member"]').value = trigger.dataset.member;
                this.querySelector('[name="isbn"]').value = trigger.dataset.isbn;
            }
        });

        document.getElementById('returnModal').addEventListener('show.bs.modal', function (event) {
            const d = event.relatedTarget.dataset;
            this.querySelector('form').action = d.action;
            this.querySelector('[data-field="title"]').textContent = d.title;
            this.querySelector('[data-field="member"]').textContent = d.member;
            this.querySelector('[data-field="due"]').textContent = d.due;

            const warning = this.querySelector('[data-field="fine-warning"]');
            const days = Number(d.overdue);
            warning.classList.toggle('d-none', days <= 0);
            warning.textContent = days > 0 ? fineWarning.replace(':days', days).replace(':amount', d.fine) : '';
        });

        @if (old('member') || old('isbn'))
            bootstrap.Modal.getOrCreateInstance(document.getElementById('checkoutModal')).show();
        @endif
    })();
</script>
@endpush
