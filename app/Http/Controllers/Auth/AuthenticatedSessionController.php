<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        if (! $request->user()->isActive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun Anda dinonaktifkan. Silakan hubungi pihak madrasah.']);
        }
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return redirect()->route(match ($request->user()->role) {
            UserRole::SUPERADMIN, UserRole::ADMIN => 'admin.dashboard',
            UserRole::GURU => 'guru.dashboard',
            UserRole::SISWA => 'siswa.dashboard',
        });
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
