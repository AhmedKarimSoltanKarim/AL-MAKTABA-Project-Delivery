<?php

namespace App\Services;

use App\Enums\BorrowStatus;
use App\Enums\RoleType;
use App\Exceptions\CirculationException;
use App\Models\Book;
use App\Models\BorrowRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Book checkout workflow.
 *
 * Each operation re-reads its rows with SELECT ... FOR UPDATE inside a
 * transaction, so two desks working on the last copy serialise instead of
 * both succeeding. Locks are always taken user -> book, to keep the ordering
 * consistent and avoid deadlocks.
 */
class CirculationService
{
    // Retries on deadlock / serialisation failure before giving up.
    private const TRANSACTION_ATTEMPTS = 3;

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

    private function hasActiveLoan(User $member, Book $book): bool
    {
        return BorrowRecord::query()
            ->where('user_id', $member->id)
            ->where('book_id', $book->id)
            ->active()
            ->exists();
    }

    private function assertEligibleBorrower(User $member, bool $checkLoanLimit = true): void
    {
        if ($member->role_type !== RoleType::Member) {
            throw new CirculationException(__('Only registered members may borrow or reserve books.'));
        }

        if (! $member->is_active) {
            throw new CirculationException(__('This membership is suspended.'));
        }

        if ($checkLoanLimit && $member->activeLoans()->count() >= config('library.max_active_loans')) {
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
