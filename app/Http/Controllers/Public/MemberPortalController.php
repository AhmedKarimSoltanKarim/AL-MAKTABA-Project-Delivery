<?php

namespace App\Http\Controllers\Public;

use App\Enums\FineStatus;
use App\Exceptions\CirculationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileRequest;
use App\Models\Book;
use App\Models\Reservation;
use App\Services\CirculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class MemberPortalController extends Controller
{
    public function __construct(private readonly CirculationService $circulation)
    {
    }

    public function dashboard(Request $request): View
    {
        $member = $request->user();

        return view('member.dashboard', [
            'member' => $member,
            'activeLoans' => $member->activeLoans()->with('book.author')->orderBy('due_at')->get(),
            'pendingReservations' => $member->reservations()->holding()->with('book')->orderBy('reserved_at')->get(),
            'outstandingFines' => $member->outstandingFineTotal(),
            'maxLoans' => config('library.max_active_loans'),
        ]);
    }

    public function profile(Request $request): View
    {
        $member = $request->user();

        return view('member.profile', [
            'member' => $member,
            'loanCount' => $member->borrowRecords()->count(),
        ]);
    }

    public function updateProfile(ProfileRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $member = $request->user();

        $member->fill([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
        ]);

        if (! empty($data['password'])) {
            $member->password = Hash::make($data['password']);
        }

        $member->save();

        return back()->with('success', __('Your profile has been updated.'));
    }

    public function loans(Request $request): View
    {
        return view('member.loans', [
            'loans' => $request->user()
                ->borrowRecords()
                ->with(['book.author', 'fine'])
                ->latest('borrowed_at')
                ->get(),
        ]);
    }

    public function fines(Request $request): View
    {
        $fines = $request->user()
            ->fines()
            ->with('borrowRecord.book')
            ->latest('fines.created_at')
            ->get();

        return view('member.fines', [
            'fines' => $fines,
            'outstanding' => $fines->where('status', FineStatus::Unpaid)->sum('amount'),
        ]);
    }

    public function reservations(Request $request): View
    {
        return view('member.reservations', [
            'reservations' => $request->user()
                ->reservations()
                ->with('book.author')
                ->latest('reserved_at')
                ->get(),
        ]);
    }

    public function reserve(Request $request, Book $book): RedirectResponse
    {
        try {
            $this->circulation->reserve($request->user(), $book);
        } catch (CirculationException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('member.reservations')
            ->with('success', __('Reservation placed for ":title".', ['title' => $book->title]));
    }

    public function cancelReservation(Request $request, Reservation $reservation): RedirectResponse
    {
        abort_unless($reservation->user_id === $request->user()->id, 403);

        try {
            $this->circulation->cancelReservation($reservation);
        } catch (CirculationException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Reservation cancelled.'));
    }
}
