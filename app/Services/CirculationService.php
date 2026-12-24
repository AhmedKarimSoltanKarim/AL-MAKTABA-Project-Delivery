<?php

namespace App\Services;

use App\Enums\BorrowStatus;
use App\Enums\FineStatus;
use App\Enums\ReservationStatus;
use App\Enums\RoleType;
use App\Exceptions\CirculationException;
use App\Models\Book;
use App\Models\BorrowRecord;
use App\Models\Fine;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Checkouts, returns, reservations and fine settlement.
 *
 * Each operation re-reads its rows with SELECT ... FOR UPDATE inside a
 * transaction, so two desks working on the last copy serialise instead of
 * both succeeding. Locks are always taken user -> book or loan -> book, and
 * book -> reservation, to keep the ordering consistent and avoid deadlocks.
 *
 * Copies on the shelf are held for the reservation queue in order. Whenever a
 * copy is freed for the queue (return, cancellation, lapsed hold, new
 * reservation) promoteNextInQueue() starts the pickup window of each waiting
 * member a free copy now covers.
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

            // Copies on the shelf are held for the reservation queue in order.
            // A member may only take one if their place in the queue is covered
            // by the copies available right now.
            $queue = $book->pendingReservations()->pluck('user_id')->all();
            $position = array_search($member->id, $queue, true);

            if ($position === false && $book->available_copies <= count($queue)) {
                throw new CirculationException(__('All available copies are on hold for members with earlier reservations.'));
            }
            if ($position !== false && $position >= $book->available_copies) {
                throw new CirculationException(__('Member reservation is not yet at the front of the queue.'));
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

            // Also closes the member's own lapsed-but-unswept hold, if they took a free copy.
            Reservation::query()
                ->where('user_id', $member->id)
                ->where('book_id', $book->id)
                ->pending()
                ->update(['status' => ReservationStatus::Fulfilled->value]);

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

            $this->promoteNextInQueue($book);

            return $record->load(['book', 'user', 'fine']);
        }, self::TRANSACTION_ATTEMPTS);
    }

    public function reserve(User $member, Book $book): Reservation
    {
        return DB::transaction(function () use ($member, $book): Reservation {
            /** @var User $member */
            $member = User::query()->whereKey($member->getKey())->lockForUpdate()->firstOrFail();
            /** @var Book $book */
            $book = Book::query()->whereKey($book->getKey())->lockForUpdate()->firstOrFail();

            $this->assertEligibleBorrower($member, checkLoanLimit: false);

            // A lapsed hold the sweep has not reached yet is expired here, so the member
            // can queue again (the one-pending-per-member index would reject a second row).
            $this->lapsedHolds($book)
                ->where('user_id', $member->id)
                ->update(['status' => ReservationStatus::Expired->value]);

            if ($book->pendingReservations()->where('user_id', $member->id)->exists()) {
                throw new CirculationException(__('You already have a pending reservation for this title.'));
            }

            if ($this->hasActiveLoan($member, $book)) {
                throw new CirculationException(__('You currently have this title on loan.'));
            }

            $reservation = Reservation::create([
                'user_id' => $member->id,
                'book_id' => $book->id,
                'reserved_at' => now(),
                'expires_at' => null,
                'status' => ReservationStatus::Pending,
            ]);

            // Starts this member's window now if a free copy covers their place in the queue
            // (and anyone ahead of them whose copy was freed by an expiry above).
            $this->promoteNextInQueue($book);

            return $reservation->refresh();
        }, self::TRANSACTION_ATTEMPTS);
    }

    public function cancelReservation(Reservation $reservation): void
    {
        DB::transaction(function () use ($reservation): void {
            // book_id never changes, so it is safe to read before locking. Lock order book -> reservation.
            /** @var Book $book */
            $book = Book::query()->whereKey($reservation->book_id)->lockForUpdate()->firstOrFail();
            $locked = Reservation::query()->whereKey($reservation->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== ReservationStatus::Pending) {
                throw new CirculationException(__('Only pending reservations can be cancelled.'));
            }

            $locked->forceFill(['status' => ReservationStatus::Cancelled])->save();

            $this->promoteNextInQueue($book);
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

    public function markOverdueLoans(): int
    {
        return BorrowRecord::query()
            ->where('status', BorrowStatus::Borrowed->value)
            ->where('due_at', '<', now())
            ->update(['status' => BorrowStatus::Overdue->value]);
    }

    // Per book, under the book lock, so each freed copy is passed to the next member in the queue.
    public function expireReservations(): int
    {
        $bookIds = Reservation::query()
            ->pending()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->distinct()
            ->pluck('book_id');

        $expired = 0;

        foreach ($bookIds as $bookId) {
            $expired += DB::transaction(function () use ($bookId): int {
                /** @var Book|null $book */
                $book = Book::query()->whereKey($bookId)->lockForUpdate()->first();
                if ($book === null) {
                    return 0;
                }

                $count = $this->lapsedHolds($book)->update(['status' => ReservationStatus::Expired->value]);
                $this->promoteNextInQueue($book);

                return $count;
            }, self::TRANSACTION_ATTEMPTS);
        }

        return $expired;
    }

    /**
     * Caller must hold the lock on $book. Each live pickup window holds one shelf copy;
     * every remaining shelf copy starts the window of the next waiting member, in order.
     */
    private function promoteNextInQueue(Book $book): void
    {
        // Re-read: callers may have changed stock with a query-builder increment.
        $available = (int) Book::query()->whereKey($book->getKey())->value('available_copies');
        $openWindows = $book->pendingReservations()->whereNotNull('expires_at')->count();
        $free = $available - $openWindows;

        if ($free <= 0) {
            return;
        }

        $expiresAt = now()->addDays(config('library.reservation_hold_days'));

        $book->pendingReservations()
            ->whereNull('expires_at')
            ->limit($free)
            ->get()
            ->each(fn (Reservation $next) => $next->forceFill(['expires_at' => $expiresAt])->save());
    }

    /**
     * @return Builder<Reservation>
     */
    private function lapsedHolds(Book $book): Builder
    {
        return Reservation::query()
            ->where('book_id', $book->getKey())
            ->pending()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now());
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
