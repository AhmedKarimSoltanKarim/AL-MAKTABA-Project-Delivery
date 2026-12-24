<?php

namespace App\Http\Controllers\Librarian;

use App\Enums\FineStatus;
use App\Enums\RoleType;
use App\Exceptions\CirculationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Models\Book;
use App\Models\BorrowRecord;
use App\Models\Fine;
use App\Models\Reservation;
use App\Models\User;
use App\Services\CirculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(private readonly CirculationService $circulation)
    {
    }

    public function desk(): View
    {
        return view('librarian.desk', [
            'activeLoans' => BorrowRecord::active()->with(['user', 'book'])->orderBy('due_at')->get(),
            'unpaidFines' => Fine::unpaid()->with('borrowRecord.user', 'borrowRecord.book')->latest()->get(),
            'pendingReservations' => Reservation::holding()->with(['user', 'book'])->orderBy('reserved_at')->get(),
            'stats' => [
                'active' => BorrowRecord::active()->count(),
                'overdue' => BorrowRecord::active()->where('due_at', '<', now())->count(),
                'returnedToday' => BorrowRecord::whereDate('returned_at', today())->count(),
                'unpaidTotal' => (float) Fine::unpaid()->sum('amount'),
            ],
        ]);
    }

    public function checkout(CheckoutRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Staff can scan either the membership card or type the member's email.
        $member = User::query()
            ->role(RoleType::Member)
            ->where(fn ($q) => $q->where('email', strtolower($data['member']))
                ->orWhere('membership_number', strtoupper($data['member'])))
            ->first();

        if ($member === null) {
            return back()->withInput()->with('error', __('No member found with that email or membership number.'));
        }

        $book = Book::where('isbn', $data['isbn'])->first();
        if ($book === null) {
            return back()->withInput()->with('error', __('No book found with that ISBN.'));
        }

        try {
            $record = $this->circulation->checkout($member, $book, $request->user());
        } catch (CirculationException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', __('":title" issued to :name. Due :date.', [
            'title' => $book->title,
            'name' => $member->name,
            'date' => $record->due_at->translatedFormat('d M Y'),
        ]));
    }

    public function return(Request $request, BorrowRecord $borrowRecord): RedirectResponse
    {
        try {
            $record = $this->circulation->returnBook($borrowRecord, $request->user());
        } catch (CirculationException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = __('":title" returned by :name.', ['title' => $record->book->title, 'name' => $record->user->name]);

        if ($record->fine !== null) {
            $message .= ' ' . __('Overdue by :days day(s): fine of :amount issued.', [
                'days' => $record->fine->days_overdue,
                'amount' => number_format((float) $record->fine->amount, 2),
            ]);
        }

        return back()->with('success', $message);
    }

    public function settleFine(Request $request, Fine $fine): RedirectResponse
    {
        $data = $request->validate([
            'resolution' => ['required', Rule::in([FineStatus::Paid->value, FineStatus::Waived->value])],
        ]);

        $resolution = FineStatus::from($data['resolution']);

        try {
            $this->circulation->settleFine($fine, $request->user(), $resolution);
        } catch (CirculationException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Fine marked as :status.', ['status' => $resolution->label()]));
    }

    public function history(): View
    {
        return view('librarian.history', [
            'records' => BorrowRecord::with(['user', 'book', 'fine', 'issuer', 'receiver'])
                ->latest('borrowed_at')
                ->limit(1000)
                ->get(),
        ]);
    }
}
