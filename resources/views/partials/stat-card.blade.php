<div class="card stat-card border-0 shadow-sm h-100">
    <div class="card-body d-flex align-items-center gap-3">
        <div class="fs-2 text-{{ $variant ?? 'primary' }}"><i class="bi {{ $icon }}"></i></div>
        <div>
            <div class="text-muted small text-uppercase">{{ $label }}</div>
            <div class="display-6">{{ $value }}</div>
        </div>
    </div>
</div>
