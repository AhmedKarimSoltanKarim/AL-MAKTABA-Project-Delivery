<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class MemberPortalController extends Controller
{
    public function dashboard(Request $request): View
    {
        $member = $request->user();

        // Loans, fines and reservations join the dashboard in Parts 4-6.
        return view('member.dashboard', ['member' => $member]);
    }

    public function profile(Request $request): View
    {
        $member = $request->user();

        return view('member.profile', [
            'member' => $member,
            'loanCount' => 0, // TODO: wire borrowing records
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

}
