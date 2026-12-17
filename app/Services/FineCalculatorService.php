<?php

namespace App\Services;

use App\Models\BorrowRecord;
use Carbon\CarbonInterface;

/**
 * The only place fines are worked out. Every started 24 hours past the due
 * date counts as a full day, so a book one minute late is one day late.
 * Rate: LIBRARY_FINE_PER_DAY.
 */
class FineCalculatorService
{
    private const SECONDS_PER_DAY = 86400;

    public function __construct(private readonly float $dailyRate)
    {
    }

    public static function fromConfig(): self
    {
        return new self((float) config('library.fine_per_day'));
    }

    public function dailyRate(): float
    {
        return $this->dailyRate;
    }

    // Measured at the return time once returned; before that, at $at (defaults to now).
    public function daysOverdue(BorrowRecord $record, ?CarbonInterface $at = null): int
    {
        $reference = $record->returned_at ?? $at ?? now();

        if ($reference->lessThanOrEqualTo($record->due_at)) {
            return 0;
        }

        return (int) ceil($record->due_at->diffInSeconds($reference) / self::SECONDS_PER_DAY);
    }

    public function amountForDays(int $days): float
    {
        if ($days <= 0) {
            return 0.0;
        }

        return round($days * $this->dailyRate, 2);
    }

    /**
     * Fine amount a loan has accrued (or will accrue if returned at $at).
     */
    public function amountFor(BorrowRecord $record, ?CarbonInterface $at = null): float
    {
        return $this->amountForDays($this->daysOverdue($record, $at));
    }
}
