@php
    $locale = app()->getLocale();
    $dir = config("app.locales.$locale.dir", 'ltr');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ $dir }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('Library')) &middot; {{ config('app.name') }}</title>

    {{-- Apply the saved theme before the stylesheet paints to avoid a light flash. --}}
    <script>
        (function () {
            let theme = null;
            try { theme = localStorage.getItem('theme'); } catch (e) {}
            if (theme !== 'light' && theme !== 'dark') {
                theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-bs-theme', theme);
        })();
    </script>

    @if ($dir === 'rtl')
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap">
    @else
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    @endif
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
    <style>
        body { background: var(--bs-tertiary-bg); min-height: 100vh; display: flex; flex-direction: column; }
        [dir="rtl"] body { font-family: 'Cairo', system-ui, sans-serif; }
        main { flex: 1 0 auto; }
        .brand-mark { letter-spacing: .08em; font-weight: 700; }
        [dir="rtl"] .brand-mark { letter-spacing: 0; }
        .stat-card .display-6 { font-weight: 600; font-size: 1.75rem; }
        .book-card { transition: transform .15s ease, box-shadow .15s ease; }
        .book-card:hover { transform: translateY(-2px); box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .12); }
        .book-cover {
            position: relative; overflow: hidden; height: 220px;
            display: flex; align-items: center; justify-content: center;
            font-size: 3rem; color: var(--bs-primary);
            background: linear-gradient(135deg, rgba(var(--bs-primary-rgb), .15), rgba(var(--bs-success-rgb), .15));
        }
        .book-cover img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
        .book-cover-lg { height: 100%; min-height: 320px; }
        .portal-nav .nav-link.active { font-weight: 600; }
        .theme-icon-dark, html[data-bs-theme="dark"] .theme-icon-light { display: none; }
        html[data-bs-theme="dark"] .theme-icon-dark { display: inline; }
        table.dataTable td { vertical-align: middle; }
        [dir="rtl"] div.dataTables_wrapper div.dataTables_filter { text-align: left; }
        [dir="rtl"] div.dataTables_wrapper div.dataTables_paginate { text-align: left; }
    </style>
    @stack('styles')
</head>
<body>
    @include('partials.navbar')

    <main class="py-4">
        <div class="container">
            @include('partials.flash')
            @yield('content')
        </div>
    </main>

    <footer class="border-top bg-body py-3 mt-4">
        <div class="container small text-body-secondary d-flex justify-content-between flex-wrap gap-2">
            <span>&copy; {{ date('Y') }} {{ config('app.name') }} &middot; {{ __('Library Management System') }}</span>
            <a href="{{ route('catalog.index') }}" class="text-decoration-none">{{ __('Browse the catalog') }}</a>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(function () {
            const dataTablesLanguage = @json($locale === 'ar' ? 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/ar.json' : null);

            $('table.datatable').each(function () {
                const $table = $(this);
                $table.DataTable({
                    pageLength: Number($table.data('page-length') || 10),
                    order: $table.data('order') || [],
                    columnDefs: [{ targets: 'no-sort', orderable: false, searchable: false }],
                    language: Object.assign(
                        dataTablesLanguage ? { url: dataTablesLanguage } : {},
                        { emptyTable: $table.data('empty') || @json(__('No records found.')) }
                    )
                });
            });

            // DataTables measures columns on init; tables inside hidden tabs need a re-measure.
            document.querySelectorAll('[data-bs-toggle="tab"]').forEach(function (tab) {
                tab.addEventListener('shown.bs.tab', function () {
                    $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
                });
            });

            // Edit modals are filled from the trigger's data-action / data-payload.
            document.querySelectorAll('.modal[data-edit-modal]').forEach(function (modal) {
                modal.addEventListener('show.bs.modal', function (event) {
                    const trigger = event.relatedTarget;
                    if (!trigger) { return; }
                    const form = modal.querySelector('form');
                    form.action = trigger.dataset.action;
                    Object.entries(JSON.parse(trigger.dataset.payload || '{}')).forEach(function ([name, value]) {
                        const field = form.elements.namedItem(name);
                        if (!field) { return; }
                        if (field.type === 'checkbox') {
                            field.checked = Boolean(value);
                        } else {
                            field.value = value ?? '';
                        }
                    });
                });
            });

            document.querySelectorAll('form[data-confirm]').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!window.confirm(form.dataset.confirm)) {
                        event.preventDefault();
                    }
                });
            });

            document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
                    document.documentElement.setAttribute('data-bs-theme', next);
                    try { localStorage.setItem('theme', next); } catch (e) {}
                });
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
