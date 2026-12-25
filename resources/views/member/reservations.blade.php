@extends('layouts.app')

@section('title', __('Reservations'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">{{ __('Reservations') }}</h1>
    <a href="{{ route('catalog.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ __('Reserve another title') }}</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable w-100" data-order='[[2,"desc"]]' data-empty="{{ __('You have no reservations.') }}">
                <thead>
                    <tr>
                        <th>{{ __('Title') }}</th>
                        <th>{{ __('Author') }}</th>
                        <th>{{ __('Reserved') }}</th>
                        <th>{{ __('Pickup by') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="no-sort text-end">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reservations as $reservation)
                        <tr>
                            <td><a href="{{ route('catalog.show', $reservation->book) }}">{{ $reservation->book->title }}</a></td>
                            <td>{{ $reservation->book->author->name }}</td>
                            <td data-order="{{ $reservation->reserved_at->timestamp }}">{{ $reservation->reserved_at->translatedFormat('d M Y H:i') }}</td>
                            <td data-order="{{ $reservation->expires_at?->timestamp }}">{{ $reservation->expires_at?->translatedFormat('d M Y') ?? __('Awaiting copy') }}</td>
                            <td>@include('partials.status-badge', ['status' => $reservation->status])</td>
                            <td class="text-end">
                                @if ($reservation->status === \App\Enums\ReservationStatus::Pending)
                                    <form method="POST" action="{{ route('member.reservations.cancel', $reservation) }}" data-confirm="{{ __('Cancel this reservation?') }}" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm">{{ __('Cancel') }}</button>
                                    </form>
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
