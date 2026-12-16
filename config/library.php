<?php

return [
    'loan_period_days' => (int) env('LIBRARY_LOAN_PERIOD_DAYS', 14),
    'max_active_loans' => (int) env('LIBRARY_MAX_ACTIVE_LOANS', 5),
    'fine_per_day' => (float) env('LIBRARY_FINE_PER_DAY', 0.50),
    'fine_block_threshold' => (float) env('LIBRARY_FINE_BLOCK_THRESHOLD', 10.00),
    'reservation_hold_days' => (int) env('LIBRARY_RESERVATION_HOLD_DAYS', 3),
];
