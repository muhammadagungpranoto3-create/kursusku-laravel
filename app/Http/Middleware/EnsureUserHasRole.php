<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pembatas akses berdasarkan role.
 *   ->middleware('role:admin,operator')  : seluruh staff
 *   ->middleware('role:admin')           : khusus admin
 * Dipasang SETELAH middleware "auth".
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        // Akun yang dinonaktifkan saat sesi masih berjalan langsung dikeluarkan.
        if (! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['login' => 'Akun Anda telah dinonaktifkan. Hubungi administrator.']);
        }

        if (! in_array($user->role, $roles, true)) {
            abort(403, in_array('operator', $roles, true)
                ? 'Akses ditolak. Halaman ini hanya untuk staff KursusKu.'
                : 'Akses ditolak. Aksi ini hanya dapat dilakukan oleh Admin.');
        }

        return $next($request);
    }
}
