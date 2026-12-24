<?php

namespace Tests\Feature;

use App\Exceptions\CirculationException;
use App\Models\Book;
use App\Models\BorrowRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Concerns\InteractsWithCirculation;
use Tests\TestCase;

/**
 * TC-03 — Out-of-stock prevention and non-negative inventory (UC-1, NFR-06).
 */
#[Group('TC-03')]
class Tc03OutOfStockPreventionTest extends TestCase
{
    use InteractsWithCirculation;
    use RefreshDatabase;

    #[TestDox('TC-03.1 Checkout of a title with zero available copies is rejected')]
    public function test_tc_03_out_of_stock_prevention(): void
    {
        $book = Book::factory()->copies(1, 0)->create();

        try {
            $this->issue($this->member(), $book);
            $this->fail('Out-of-stock checkout must be rejected.');
        } catch (CirculationException $e) {
            $this->assertStringContainsString('No copies', $e->getMessage());
        }

        $this->assertSame(0, $book->fresh()->available_copies);
        $this->assertDatabaseCount('borrow_records', 0);
    }

    #[TestDox('TC-03.2 The last copy can be issued once; the next checkout is rejected and inventory stays at zero')]
    public function test_tc_03_inventory_never_goes_negative(): void
    {
        $book = Book::factory()->copies(1)->create();
        $librarian = $this->librarian();

        $this->issue($this->member(), $book, $librarian);
        $this->assertSame(0, $book->fresh()->available_copies);

        $this->expectException(CirculationException::class);

        try {
            $this->issue($this->member(), $book, $librarian);
        } finally {
            $this->assertSame(0, $book->fresh()->available_copies);
            $this->assertSame(1, BorrowRecord::count());
        }
    }

    #[TestDox('TC-03.3 Stale model instances cannot oversell: checkout re-reads the row under lockForUpdate')]
    public function test_tc_03_stale_instance_cannot_oversell(): void
    {
        $book = Book::factory()->copies(1)->create();
        $staleA = Book::findOrFail($book->id);
        $staleB = Book::findOrFail($book->id);
        $librarian = $this->librarian();

        $this->issue($this->member(), $staleA, $librarian);
        $this->assertSame(1, $staleB->available_copies, 'Precondition: instance B is stale.');

        $this->expectException(CirculationException::class);

        try {
            $this->issue($this->member(), $staleB, $librarian);
        } finally {
            $this->assertSame(0, $book->fresh()->available_copies);
        }
    }

    #[TestDox('TC-03.4 Desk checkout over HTTP reports out-of-stock without creating a loan')]
    public function test_tc_03_desk_reports_out_of_stock(): void
    {
        $member = $this->member();
        $book = Book::factory()->copies(2, 0)->create();

        $this->actingAs($this->librarian())
            ->from(route('librarian.dashboard'))
            ->post(route('librarian.checkout'), ['member' => $member->membership_number, 'isbn' => $book->isbn])
            ->assertRedirect(route('librarian.dashboard'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('borrow_records', 0);
    }

    #[TestDox('TC-03.5 Copies on hold for an earlier reservation are not issued to other members')]
    public function test_tc_03_reserved_copy_is_held_for_queue_head(): void
    {
        $book = Book::factory()->copies(1)->create();
        $holder = $this->member();
        $this->circulation()->reserve($holder, $book);

        $this->expectException(CirculationException::class);

        try {
            $this->issue($this->member(), $book);
        } finally {
            $this->assertSame(1, $book->fresh()->available_copies);
        }
    }

    #[TestDox('TC-03.6 Return never pushes available copies above total copies')]
    public function test_tc_03_return_does_not_exceed_total(): void
    {
        $book = Book::factory()->copies(1)->create();
        $record = $this->issue($this->member(), $book);

        Book::whereKey($book->id)->update(['available_copies' => 1]);
        $this->circulation()->returnBook($record, $this->librarian());

        $this->assertSame(1, $book->fresh()->available_copies);
    }
}
