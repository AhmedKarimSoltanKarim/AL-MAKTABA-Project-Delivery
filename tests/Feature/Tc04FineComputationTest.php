<?php

namespace Tests\Feature;

use App\Enums\FineStatus;
use App\Exceptions\CirculationException;
use App\Models\Book;
use App\Models\BorrowRecord;
use App\Services\FineCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Concerns\InteractsWithCirculation;
use Tests\TestCase;

/**
 * TC-04 — Automated fine computation (ST-07, UC-2).
 */
#[Group('TC-04')]
class Tc04FineComputationTest extends TestCase
{
    use InteractsWithCirculation;
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: int}>
     */
    public static function overdueIntervals(): array
    {
        return [
            'returned before due' => ['-1 hour', 0],
            'returned exactly on due' => ['+0 seconds', 0],
            'one second late' => ['+1 second', 1],
            'exactly one day late' => ['+24 hours', 1],
            'one day and one minute late' => ['+24 hours 1 minute', 2],
            'ten days late' => ['+10 days', 10],
        ];
    }

    #[DataProvider('overdueIntervals')]
    #[TestDox('TC-04.1 FineCalculatorService counts each started 24h period past due ($offset => $expected days)')]
    public function test_tc_04_days_overdue_boundaries(string $offset, int $expected): void
    {
        $due = Carbon::parse('2026-01-15 12:00:00');
        $record = new BorrowRecord(['borrowed_at' => $due->copy()->subDays(14), 'due_at' => $due]);

        $days = (new FineCalculatorService(0.50))->daysOverdue($record, $due->copy()->modify($offset));

        $this->assertSame($expected, $days);
    }

    #[TestDox('TC-04.2 Amount equals days overdue x configured daily rate, rounded to 2 decimals')]
    public function test_tc_04_amount_computation(): void
    {
        $calculator = new FineCalculatorService(0.35);

        $this->assertSame(0.0, $calculator->amountForDays(0));
        $this->assertSame(0.0, $calculator->amountForDays(-3));
        $this->assertSame(0.35, $calculator->amountForDays(1));
        $this->assertSame(1.05, $calculator->amountForDays(3));
        $this->assertSame(10.5, $calculator->amountForDays(30));
    }

    #[TestDox('TC-04.3 Container-resolved calculator uses LIBRARY_FINE_PER_DAY from config')]
    public function test_tc_04_rate_comes_from_config(): void
    {
        config(['library.fine_per_day' => 2.25]);

        $this->assertSame(2.25, app(FineCalculatorService::class)->dailyRate());
    }

    #[TestDox('TC-04.4 Late return issues exactly one unpaid fine with the computed amount')]
    public function test_tc_04_fine_calculation_accuracy(): void
    {
        config(['library.fine_per_day' => 1.25]);
        $record = $this->issue($this->member(), Book::factory()->create());

        $this->travel(config('library.loan_period_days') + 3)->days();
        $returned = $this->circulation()->returnBook($record, $this->librarian());

        $this->assertNotNull($returned->fine);
        $this->assertSame(3, $returned->fine->days_overdue);
        $this->assertEquals(3.75, (float) $returned->fine->amount);
        $this->assertSame(FineStatus::Unpaid, $returned->fine->status);
        $this->assertDatabaseCount('fines', 1);
    }

    #[TestDox('TC-04.5 On-time return issues no fine (1:0..1 conditional rule)')]
    public function test_tc_04_on_time_return_issues_no_fine(): void
    {
        $record = $this->issue($this->member(), Book::factory()->create());

        $this->travel(config('library.loan_period_days') - 1)->days();
        $returned = $this->circulation()->returnBook($record, $this->librarian());

        $this->assertNull($returned->fine);
        $this->assertDatabaseCount('fines', 0);
    }

    #[TestDox('TC-04.6 Accrued-fine preview on an active loan matches the fine issued at return')]
    public function test_tc_04_preview_matches_issued_fine(): void
    {
        config(['library.fine_per_day' => 0.75]);
        $record = $this->issue($this->member(), Book::factory()->create());

        $this->travel(config('library.loan_period_days') + 4)->days();
        $preview = $record->fresh()->accruedFine();
        $returned = $this->circulation()->returnBook($record, $this->librarian());

        $this->assertSame(3.0, $preview);
        $this->assertEquals($preview, (float) $returned->fine->amount);
    }

    #[TestDox('TC-04.7 Unpaid fines at or above the threshold block further checkouts')]
    public function test_tc_04_unpaid_fines_block_borrowing(): void
    {
        config(['library.fine_block_threshold' => 1.00, 'library.fine_per_day' => 1.00]);
        $member = $this->member();
        $record = $this->issue($member, Book::factory()->create());
        $this->travel(config('library.loan_period_days') + 2)->days();
        $this->circulation()->returnBook($record, $this->librarian());

        $this->expectException(CirculationException::class);
        $this->expectExceptionMessage('outstanding fines');
        $this->issue($member, Book::factory()->create());
    }

    #[TestDox('TC-04.8 Fines can be settled once as paid or waived, recording the staff member')]
    public function test_tc_04_fine_settlement(): void
    {
        $librarian = $this->librarian();
        $record = $this->issue($this->member(), Book::factory()->create(), $librarian);
        $this->travel(config('library.loan_period_days') + 1)->days();
        $fine = $this->circulation()->returnBook($record, $librarian)->fine;

        $this->actingAs($librarian)
            ->patch(route('librarian.fines.settle', $fine), ['resolution' => 'paid'])
            ->assertSessionHas('success');

        $fine->refresh();
        $this->assertSame(FineStatus::Paid, $fine->status);
        $this->assertSame($librarian->id, $fine->settled_by);
        $this->assertNotNull($fine->paid_at);

        $this->actingAs($librarian)
            ->patch(route('librarian.fines.settle', $fine), ['resolution' => 'waived'])
            ->assertSessionHas('error');
        $this->assertSame(FineStatus::Paid, $fine->fresh()->status);
    }
}
