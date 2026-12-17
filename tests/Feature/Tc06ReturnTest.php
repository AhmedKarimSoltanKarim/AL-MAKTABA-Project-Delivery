<?php

namespace Tests\Feature;

use App\Enums\BorrowStatus;
use App\Exceptions\CirculationException;
use App\Models\Book;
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
