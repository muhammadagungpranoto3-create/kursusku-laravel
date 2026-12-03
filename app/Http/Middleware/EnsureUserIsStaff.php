<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hanya Admin dan Operator (staff) yang boleh membuka area pengelolaan data
 * (Course, Participant, Enrollment). Alias route: "staff".
 */
class EnsureUserIsStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isStaff()) {
            abort(403, 'Akses ditolak. Halaman ini hanya untuk Admin dan Operator.');
        }

        if (! $user->isActive()) {
            auth()->logout();

            return redirect()->route('login')
                ->withErrors(['login' => 'Akun Anda telah dinonaktifkan.']);
        }

        return $next($request);
    }
}
