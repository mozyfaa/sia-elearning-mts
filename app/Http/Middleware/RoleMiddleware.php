<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }
        if (! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Akun Anda dinonaktifkan. Silakan hubungi pihak madrasah.']);
        }
        $allowed = array_filter(array_map(fn (string $role) => UserRole::tryFrom($role), $roles));
        abort_unless(in_array($user->role, $allowed, true), 403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');

        return $next($request);
    }
}
