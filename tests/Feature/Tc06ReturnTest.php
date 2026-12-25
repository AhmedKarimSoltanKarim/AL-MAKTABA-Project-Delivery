<?php

namespace Tests\Feature;

use App\Enums\BorrowStatus;
use App\Enums\ReservationStatus;
use App\Exceptions\CirculationException;
use App\Models\Book;
use App\Models\BorrowRecord;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Concerns\InteractsWithCirculation;
use Tests\TestCase;

/**
 * TC-06 — Physical return UC-2 and overdue processing (ST-06).
 */
#[Group('TC-06')]
class Tc06ReturnTest extends TestCase
{
    use InteractsWithCirculation;
    use RefreshDatabase;

    #[TestDox('TC-06.1 Return restores inventory and records receiving staff')]
    public function test_tc_06_return_restores_inventory(): void
    {
        $librarian = $this->librarian();
        $book = Book::factory()->copies(1)->create();
        $record = $this->issue($this->member(), $book, $librarian);

        $returned = $this->circulation()->returnBook($record, $librarian);

        $this->assertSame(BorrowStatus::Returned, $returned->status);
        $this->assertNotNull($returned->returned_at);
        $this->assertSame($librarian->id, $returned->received_by);
        $this->assertSame(1, $book->fresh()->available_copies);
    }

    #[TestDox('TC-06.2 A loan cannot be returned twice')]
    public function test_tc_06_double_return_is_rejected(): void
    {
        $book = Book::factory()->copies(1)->create();
        $record = $this->issue($this->member(), $book);
        $this->circulation()->returnBook($record, $this->librarian());

        $this->expectException(CirculationException::class);

        try {
            $this->circulation()->returnBook($record, $this->librarian());
        } finally {
            $this->assertSame(1, $book->fresh()->available_copies);
        }
    }

    #[TestDox('TC-06.3 Returning a reserved title starts the hold window for the next member in the queue')]
    public function test_tc_06_return_starts_hold_for_queue_head(): void
    {
        $book = Book::factory()->copies(1)->create();
        $record = $this->issue($this->member(), $book);
        $waiting = $this->circulation()->reserve($this->member(), $book);

        $this->assertNull($waiting->expires_at);

        $this->circulation()->returnBook($record, $this->librarian());

        $this->assertTrue(
            $waiting->fresh()->expires_at->isSameDay(now()->addDays(config('library.reservation_hold_days')))
        );
    }

    #[TestDox('TC-06.3a Cancelling a hold whose copy is on the shelf starts the next member\'s pickup window')]
    public function test_tc_06_cancel_promotes_next_in_queue(): void
    {
        $book = Book::factory()->copies(1)->create();
        $first = $this->circulation()->reserve($this->member(), $book);
        $next = $this->circulation()->reserve($this->member(), $book);

        $this->assertNotNull($first->expires_at, 'Copy on shelf: first in queue gets the window.');
        $this->assertNull($next->expires_at, 'No free copy for the second place yet.');

        $this->travel(1)->days();
        $this->circulation()->cancelReservation($first);

        $this->assertSame(ReservationStatus::Cancelled, $first->fresh()->status);
        $this->assertTrue(
            $next->fresh()->expires_at->isSameDay(now()->addDays(config('library.reservation_hold_days'))),
            'The freed copy must start the next window immediately, not on the next return.'
        );
    }

    #[TestDox('TC-06.3b A lapsed hold expired by library:sweep starts the next member\'s pickup window')]
    public function test_tc_06_lapse_promotes_next_in_queue(): void
    {
        $book = Book::factory()->copies(1)->create();
        $first = $this->circulation()->reserve($this->member(), $book);
        $next = $this->circulation()->reserve($this->member(), $book);

        $this->assertNull($next->expires_at);

        $this->travel(config('library.reservation_hold_days') + 1)->days();
        $this->artisan('library:sweep')->assertSuccessful();

        $this->assertSame(ReservationStatus::Expired, $first->fresh()->status);
        $this->assertTrue(
            $next->fresh()->expires_at->isSameDay(now()->addDays(config('library.reservation_hold_days'))),
            'The lapsed copy must pass to the next member, or it is held forever with no clock.'
        );

        // The promoted hold now protects the copy from walk-ins.
        $this->expectException(CirculationException::class);
        $this->issue($this->member(), $book);
    }

    #[TestDox('TC-06.3c Cancelling a hold that has no copy yet promotes nobody')]
    public function test_tc_06_cancel_of_waiting_hold_promotes_nobody(): void
    {
        $book = Book::factory()->copies(1)->create();
        $this->issue($this->member(), $book); // shelf empty
        $first = $this->circulation()->reserve($this->member(), $book);
        $second = $this->circulation()->reserve($this->member(), $book);

        $this->circulation()->cancelReservation($first);

        $this->assertNull($second->fresh()->expires_at);
    }

    #[TestDox('TC-06.3d Adding copies in inventory starts the pickup window of a waiting member')]
    public function test_tc_06_added_copy_promotes_next_in_queue(): void
    {
        $book = Book::factory()->copies(1)->create();
        $this->issue($this->member(), $book); // shelf empty
        $waiting = $this->circulation()->reserve($this->member(), $book);

        $this->assertNull($waiting->expires_at);

        $this->actingAs($this->librarian())
            ->put(route('librarian.inventory.books.update', $book), [
                'category_id' => $book->category_id,
                'author_id' => $book->author_id,
                'isbn' => $book->isbn,
                'title' => $book->title,
                'language' => $book->language,
                'total_copies' => 2,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $book->fresh()->available_copies);
        $this->assertTrue(
            $waiting->fresh()->expires_at?->isSameDay(now()->addDays(config('library.reservation_hold_days'))),
            'The added copy is held for the queue, so its pickup window must start.'
        );
    }

    #[TestDox('TC-06.4 library:sweep flags overdue loans and expires stale holds')]
    public function test_tc_06_sweep_marks_overdue_and_expires_holds(): void
    {
        $record = $this->issue($this->member(), Book::factory()->create());
        $reservation = $this->circulation()->reserve($this->member(), Book::factory()->create());

        $this->travel(config('library.loan_period_days') + 1)->days();
        $this->artisan('library:sweep')->assertSuccessful();

        $this->assertSame(BorrowStatus::Overdue, BorrowRecord::find($record->id)->status);
        $this->assertSame('expired', $reservation->fresh()->status->value);
    }

    #[TestDox('TC-06.4a library:sweep is scheduled hourly with a short overlap lock, a log file and failure logging')]
    public function test_tc_06_sweep_schedule(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn (Event $event) => str_contains((string) $event->command, 'library:sweep'));

        $this->assertCount(1, $events);
        /** @var Event $sweep */
        $sweep = $events->first();

        $this->assertSame('0 * * * *', $sweep->expression);
        $this->assertTrue($sweep->withoutOverlapping);
        $this->assertSame(10, $sweep->expiresAt, 'A crashed run must not hold the lock for the 24 h default.');
        $this->assertSame(storage_path('logs/sweep.log'), $sweep->output);
        $this->assertTrue($sweep->shouldAppendOutput);
    }

    #[TestDox('TC-06.5 Desk return over HTTP restores inventory')]
    public function test_tc_06_desk_return_over_http(): void
    {
        $librarian = $this->librarian();
        $book = Book::factory()->copies(1)->create();
        $record = $this->issue($this->member(), $book, $librarian);

        $this->actingAs($librarian)
            ->post(route('librarian.return', $record))
            ->assertSessionHas('success');

        $this->assertSame(1, $book->fresh()->available_copies);
    }
}
