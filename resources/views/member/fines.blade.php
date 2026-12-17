@extends('layouts.app')

@section('title', __('Fines'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">{{ __('Fines') }}</h1>
    <span class="fs-5">{{ __('Outstanding:') }} <strong class="{{ $outstanding > 0 ? 'text-danger' : 'text-success' }}">{{ number_format((float) $outstanding, 2) }}</strong></span>
</div>

@if ($outstanding > 0)
    <div class="alert alert-warning">
        {{ __('Outstanding fines are payable at the circulation desk. Borrowing is suspended once your balance reaches :amount.', ['amount' => number_format((float) config('library.fine_block_threshold'), 2)]) }}
    </div>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable w-100" data-order='[[3,"desc"]]' data-empty="{{ __('No fines on record.') }}">
                <thead>
                    <tr>
                        <th>{{ __('Title') }}</th>
                        <th>{{ __('Due date') }}</th>
                        <th>{{ __('Days overdue') }}</th>
                        <th>{{ __('Issued') }}</th>
                        <th class="text-end">{{ __('Amount') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Settled') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($fines as $fine)
                        <tr>
                            <td>{{ $fine->borrowRecord->book->title }}</td>
                            <td data-order="{{ $fine->borrowRecord->due_at->timestamp }}">{{ $fine->borrowRecord->due_at->translatedFormat('d M Y') }}</td>
                            <td>{{ $fine->days_overdue }}</td>
                            <td data-order="{{ $fine->created_at->timestamp }}">{{ $fine->created_at->translatedFormat('d M Y') }}</td>
                            <td class="text-end">{{ number_format((float) $fine->amount, 2) }}</td>
                            <td>@include('partials.status-badge', ['status' => $fine->status])</td>
                            <td data-order="{{ $fine->paid_at?->timestamp ?? 0 }}">{{ $fine->paid_at?->translatedFormat('d M Y') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
