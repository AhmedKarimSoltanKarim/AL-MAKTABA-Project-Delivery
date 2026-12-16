<?php

namespace App\Http\Controllers\Librarian;

use App\Enums\RoleType;
use App\Exceptions\CirculationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Models\Book;
use App\Models\BorrowRecord;
use App\Models\User;
use App\Services\CirculationService;
use Illuminate\Http\RedirectResponse;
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
            'stats' => [
                'active' => BorrowRecord::active()->count(),
                'overdue' => BorrowRecord::active()->where('due_at', '<', now())->count(),
                'returnedToday' => BorrowRecord::whereDate('returned_at', today())->count(),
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

    public function history(): View
    {
        return view('librarian.history', [
            'records' => BorrowRecord::with(['user', 'book', 'issuer', 'receiver'])
                ->latest('borrowed_at')
                ->limit(1000)
                ->get(),
        ]);
    }
}
