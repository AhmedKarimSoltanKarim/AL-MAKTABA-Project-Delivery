<?php

namespace App\Http\Middleware;

use App\Enums\RoleType;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// role:admin, role:librarian,admin ... passes if the user holds any of the listed roles.
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->guest(route('login'));
        }

        if (! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => __('Your account has been deactivated.')]);
        }

        $allowed = array_filter($roles, fn (string $role) => RoleType::tryFrom($role) !== null);

        if (! $user->hasRole(...$allowed)) {
            abort(Response::HTTP_FORBIDDEN, __('You are not authorized to access this area.'));
        }

        return $next($request);
    }
}
