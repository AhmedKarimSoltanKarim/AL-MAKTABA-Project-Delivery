<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Enums\FineStatus;
use App\Enums\RoleType;
use App\Http\Requests\UserRequest;
use App\Models\Book;
use App\Models\BorrowRecord;
use App\Models\Fine;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $roleCounts = User::query()
            ->selectRaw('role_type, count(*) as total')
            ->groupBy('role_type')
            ->pluck('total', 'role_type');

        return view('admin.dashboard', [
            'roleCounts' => $roleCounts,
            'stats' => [
                'titles' => Book::count(),
                'copies' => (int) Book::sum('total_copies'),
                'activeLoans' => BorrowRecord::active()->count(),
                'overdue' => BorrowRecord::active()->where('due_at', '<', now())->count(),
                'pendingReservations' => Reservation::holding()->count(),
                'unpaidFines' => (float) Fine::unpaid()->sum('amount'),
                'collectedFines' => (float) Fine::where('status', FineStatus::Paid->value)->sum('amount'),
            ],
            'recentLoans' => BorrowRecord::with(['user', 'book'])->latest('borrowed_at')->limit(10)->get(),
        ]);
    }

    public function users(): View
    {
        return view('admin.users', [
            'users' => User::withCount(['activeLoans'])->orderBy('name')->get(),
            'roles' => RoleType::cases(),
        ]);
    }

    public function storeUser(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $role = RoleType::from($data['role_type']);

        $user = new User(Arr::except($data, ['password']));
        $user->forceFill([
            'password' => Hash::make($data['password']),
            'role_type' => $role,
            'is_active' => $data['is_active'],
            'membership_number' => $role === RoleType::Member ? User::generateMembershipNumber() : null,
        ])->save();

        return back()->with('success', __('User :email created.', ['email' => $user->email]));
    }

    public function updateUser(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $role = RoleType::from($data['role_type']);

        if ($user->is($request->user()) && ($role !== RoleType::Admin || ! $data['is_active'])) {
            return back()->with('error', __('You cannot demote or deactivate your own administrator account.'));
        }

        $user->fill(Arr::except($data, ['password']));
        $user->forceFill([
            'role_type' => $role,
            'is_active' => $data['is_active'],
            'membership_number' => $role === RoleType::Member
                ? ($user->membership_number ?? User::generateMembershipNumber())
                : $user->membership_number,
        ]);

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return back()->with('success', __('User :email updated.', ['email' => $user->email]));
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', __('You cannot delete your own account.'));
        }

        $deleted = DB::transaction(function () use ($user): bool {
            // FOR UPDATE conflicts with the FOR KEY SHARE lock PostgreSQL takes when a
            // new loan or fine row references this user, so no reference can appear
            // between the history check and the delete.
            /** @var User $locked */
            $locked = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->hasCirculationHistory()) {
                try {
                    // Savepoint: a failed DELETE must not abort the outer transaction.
                    DB::transaction(fn () => $locked->delete());

                    return true;
                } catch (QueryException $e) {
                    // 23xxx = integrity constraint violation: a RESTRICT foreign key
                    // still references the user. Fall back to deactivation.
                    if (! str_starts_with((string) $e->getCode(), '23')) {
                        throw $e;
                    }
                }
            }

            $locked->forceFill(['is_active' => false])->save();

            return false;
        });

        return back()->with('success', $deleted
            ? __('User deleted.')
            : __('User has circulation history and was deactivated instead of deleted.'));
    }
}
