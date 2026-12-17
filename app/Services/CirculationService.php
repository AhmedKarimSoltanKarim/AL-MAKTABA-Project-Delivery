<?php

namespace App\Services;

use App\Enums\BorrowStatus;
use App\Enums\FineStatus;
use App\Enums\RoleType;
use App\Exceptions\CirculationException;
use App\Models\Book;
use App\Models\BorrowRecord;
use App\Models\Fine;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Book checkouts, returns, and fine settlement.
 *
 * Each operation re-reads its rows with SELECT ... FOR UPDATE inside a
 * transaction, so two desks working on the last copy serialise instead of
 * both succeeding. Locks are always taken user -> book or loan -> book, to
 * keep the ordering consistent and avoid deadlocks.
 */
class CirculationService
{
    // Retries on deadlock / serialisation failure before giving up.
    private const TRANSACTION_ATTEMPTS = 3;

    public function __construct(private readonly FineCalculatorService $fineCalculator)
    {
    }

    public function checkout(User $member, Book $book, User $staff): BorrowRecord
    {
        return DB::transaction(function () use ($member, $book, $staff): BorrowRecord {
            /** @var User $member */
            $member = User::query()->whereKey($member->getKey())->lockForUpdate()->firstOrFail();
            /** @var Book $book */
            $book = Book::query()->whereKey($book->getKey())->lockForUpdate()->firstOrFail();

            $this->assertEligibleBorrower($member);

            if ($this->hasActiveLoan($member, $book)) {
                throw new CirculationException(__('Member already has an active loan for this title.'));
            }

            if ($book->available_copies <= 0) {
                throw new CirculationException(__('No copies of this title are currently available.'));
            }

            // Belt and braces on top of the row lock: the conditional decrement
            // can never take the count below zero.
            $decremented = Book::query()
                ->whereKey($book->id)
                ->where('available_copies', '>', 0)
                ->decrement('available_copies');

            if ($decremented !== 1) {
                throw new CirculationException(__('Inventory changed during checkout. Please retry.'));
            }

            $now = now();

            return BorrowRecord::create([
                'user_id' => $member->id,
                'book_id' => $book->id,
                'issued_by' => $staff->id,
                'borrowed_at' => $now,
                'due_at' => $now->copy()->addDays(config('library.loan_period_days')),
                'status' => BorrowStatus::Borrowed,
            ]);
        }, self::TRANSACTION_ATTEMPTS);
    }

    public function returnBook(BorrowRecord $record, User $staff): BorrowRecord
    {
        return DB::transaction(function () use ($record, $staff): BorrowRecord {
            /** @var BorrowRecord $record */
            $record = BorrowRecord::query()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();

            if (! $record->isActive()) {
                throw new CirculationException(__('This loan has already been returned.'));
            }

            /** @var Book $book */
            $book = Book::query()->whereKey($record->book_id)->lockForUpdate()->firstOrFail();

            // Guarded so a manual stock correction can't push us past total_copies.
            Book::query()
                ->whereKey($book->id)
                ->whereColumn('available_copies', '<', 'total_copies')
                ->increment('available_copies');

            $record->forceFill([
                'returned_at' => now(),
                'received_by' => $staff->id,
                'status' => BorrowStatus::Returned,
            ])->save();

            $daysOverdue = $this->fineCalculator->daysOverdue($record);
            if ($daysOverdue > 0) {
                Fine::create([
                    'borrow_record_id' => $record->id,
                    'days_overdue' => $daysOverdue,
                    'amount' => $this->fineCalculator->amountForDays($daysOverdue),
                    'status' => FineStatus::Unpaid,
                ]);
            }

            return $record->load(['book', 'user', 'fine']);
        }, self::TRANSACTION_ATTEMPTS);
    }

    public function settleFine(Fine $fine, User $staff, FineStatus $resolution): Fine
    {
        if ($resolution === FineStatus::Unpaid) {
            throw new CirculationException(__('Invalid fine resolution.'));
        }

        return DB::transaction(function () use ($fine, $staff, $resolution): Fine {
            /** @var Fine $locked */
            $locked = Fine::query()->whereKey($fine->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== FineStatus::Unpaid) {
                throw new CirculationException(__('This fine has already been settled.'));
            }

            $locked->forceFill([
                'status' => $resolution,
                'paid_at' => now(),
                'settled_by' => $staff->id,
            ])->save();

            return $locked;
        }, self::TRANSACTION_ATTEMPTS);
    }

    private function hasActiveLoan(User $member, Book $book): bool
    {
        return BorrowRecord::query()
            ->where('user_id', $member->id)
            ->where('book_id', $book->id)
            ->active()
            ->exists();
    }

    private function assertEligibleBorrower(User $member): void
    {
        if ($member->role_type !== RoleType::Member) {
            throw new CirculationException(__('Only registered members may borrow or reserve books.'));
        }

        if (! $member->is_active) {
            throw new CirculationException(__('This membership is suspended.'));
        }

        if ($member->activeLoans()->count() >= config('library.max_active_loans')) {
            throw new CirculationException(__('Member has reached the maximum number of active loans.'));
        }

        $outstanding = $member->outstandingFineTotal();
        if ($outstanding >= (float) config('library.fine_block_threshold')) {
            throw new CirculationException(__('Member has outstanding fines of :amount.', [
                'amount' => number_format($outstanding, 2),
            ]));
        }
    }
}
