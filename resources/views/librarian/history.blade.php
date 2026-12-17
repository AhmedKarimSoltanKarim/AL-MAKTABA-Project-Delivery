@extends('layouts.app')

@section('title', __('Circulation history'))

@section('content')
<h1 class="h4 mb-3">{{ __('Circulation history') }}</h1>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm table-hover datatable w-100" data-page-length="25" data-order='[[3,"desc"]]' data-empty="{{ __('No circulation records yet.') }}">
                <thead>
                    <tr>
                        <th>{{ __('Member') }}</th>
                        <th>{{ __('Title') }}</th>
                        <th>{{ __('ISBN') }}</th>
                        <th>{{ __('Borrowed') }}</th>
                        <th>{{ __('Due') }}</th>
                        <th>{{ __('Returned') }}</th>
                        <th>{{ __('Issued by') }}</th>
                        <th>{{ __('Received by') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="text-end">{{ __('Fine') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($records as $record)
                        <tr>
                            <td>{{ $record->user->name }}</td>
                            <td>{{ $record->book->title }}</td>
                            <td><code>{{ $record->book->isbn }}</code></td>
                            <td data-order="{{ $record->borrowed_at->timestamp }}">{{ $record->borrowed_at->translatedFormat('d M Y') }}</td>
                            <td data-order="{{ $record->due_at->timestamp }}">{{ $record->due_at->translatedFormat('d M Y') }}</td>
                            <td data-order="{{ $record->returned_at?->timestamp ?? 0 }}">{{ $record->returned_at?->translatedFormat('d M Y') ?? '—' }}</td>
                            <td>{{ $record->issuer?->name ?? '—' }}</td>
                            <td>{{ $record->receiver?->name ?? '—' }}</td>
                            <td>@include('partials.status-badge', ['status' => $record->isOverdue() ? 'overdue' : $record->status])</td>
                            <td class="text-end">{{ $record->fine ? number_format((float) $record->fine->amount, 2) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
