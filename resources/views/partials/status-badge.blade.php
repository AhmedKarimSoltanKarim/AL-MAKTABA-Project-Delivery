@php
    $value = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $variant = match ($value) {
        'borrowed', 'pending' => 'primary',
        'overdue', 'unpaid' => 'danger',
        'returned', 'paid', 'fulfilled' => 'success',
        'waived', 'cancelled', 'expired' => 'secondary',
        default => 'light',
    };
@endphp
<span class="badge text-bg-{{ $variant }}">{{ __(ucfirst($value)) }}</span>
