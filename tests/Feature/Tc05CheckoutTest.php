<?php

namespace Tests\Feature;

use App\Enums\BorrowStatus;
use App\Exceptions\CirculationException;
use App\Models\Book;
use App\Models\BorrowRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Concerns\InteractsWithCirculation;
use Tests\TestCase;

/**
 * TC-05 — Physical checkout UC-1 and reservations (ST-06, ST-09).
 */
#[Group('TC-05')]
class Tc05CheckoutTest extends TestCase
{
    use InteractsWithCirculation;
    use RefreshDatabase;

    #[TestDox('TC-05.1 Checkout decrements inventory, records issuing staff and sets the due date')]
    public function test_tc_05_checkout_creates_loan(): void
    {
        $librarian = $this->librarian();
        $book = Book::factory()->copies(2)->create();

        $record = $this->issue($this->member(), $book, $librarian);

        $this->assertSame(BorrowStatus::Borrowed, $record->status);
        $this->assertSame($librarian->id, $record->issued_by);
        $this->assertSame(1, $book->fresh()->available_copies);
        $this->assertTrue($record->due_at->isSameDay(now()->addDays(config('library.loan_period_days'))));
    }

    #[TestDox('TC-05.2 Only active members may borrow')]
    public function test_tc_05_only_active_members_may_borrow(): void
    {
        $book = Book::factory()->copies(5)->create();

        foreach ([User::factory()->create(), User::factory()->librarian()->create(), User::factory()->member()->inactive()->create()] as $user) {
            try {
                $this->issue($user, $book);
                $this->fail("{$user->role_type->value} should not be able to borrow.");
            } catch (CirculationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(5, $book->fresh()->available_copies);
    }

    #[TestDox('TC-05.3 Active-loan limit is enforced')]
    public function test_tc_05_loan_limit_is_enforced(): void
    {
        config(['library.max_active_loans' => 1]);
        $member = $this->member();
        $this->issue($member, Book::factory()->create());

        $this->expectException(CirculationException::class);
        $this->expectExceptionMessage('maximum number of active loans');
        $this->issue($member, Book::factory()->create());
    }

    #[TestDox('TC-05.4 A member cannot hold two concurrent loans of the same title')]
    public function test_tc_05_duplicate_title_loan_rejected(): void
    {
        $member = $this->member();
        $book = Book::factory()->copies(3)->create();
        $this->issue($member, $book);

        $this->expectException(CirculationException::class);
        $this->issue($member, $book);
    }

    #[TestDox('TC-05.7 Desk checkout resolves the member by membership number or email')]
    public function test_tc_05_desk_checkout_over_http(): void
    {
        $librarian = $this->librarian();
        $member = $this->member();
        $first = Book::factory()->create();
        $second = Book::factory()->create();

        $this->actingAs($librarian)
            ->post(route('librarian.checkout'), ['member' => $member->membership_number, 'isbn' => $first->isbn])
            ->assertSessionHas('success');
        $this->actingAs($librarian)
            ->post(route('librarian.checkout'), ['member' => strtoupper($member->email), 'isbn' => $second->isbn])
            ->assertSessionHas('success');

        $this->assertSame(2, BorrowRecord::where('user_id', $member->id)->count());
    }
}
