@extends('layouts.app')

@section('title', __('Loan history'))

@section('content')
<h1 class="h4 mb-3">{{ __('Loan history') }}</h1>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable w-100" data-order='[[2,"desc"]]' data-empty="{{ __('You have not borrowed any books yet.') }}">
                <thead>
                    <tr>
                        <th>{{ __('Title') }}</th>
                        <th>{{ __('Author') }}</th>
                        <th>{{ __('Borrowed') }}</th>
                        <th>{{ __('Due') }}</th>
                        <th>{{ __('Returned') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="text-end">{{ __('Fine') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($loans as $loan)
                        <tr>
                            <td><a href="{{ route('catalog.show', $loan->book) }}">{{ $loan->book->title }}</a></td>
                            <td>{{ $loan->book->author->name }}</td>
                            <td data-order="{{ $loan->borrowed_at->timestamp }}">{{ $loan->borrowed_at->translatedFormat('d M Y') }}</td>
                            <td data-order="{{ $loan->due_at->timestamp }}">{{ $loan->due_at->translatedFormat('d M Y') }}</td>
                            <td data-order="{{ $loan->returned_at?->timestamp ?? 0 }}">{{ $loan->returned_at?->translatedFormat('d M Y') ?? '—' }}</td>
                            <td>@include('partials.status-badge', ['status' => $loan->isOverdue() ? 'overdue' : $loan->status])</td>
                            <td class="text-end">
                                @if ($loan->fine)
                                    {{ number_format((float) $loan->fine->amount, 2) }}
                                    @include('partials.status-badge', ['status' => $loan->fine->status])
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
