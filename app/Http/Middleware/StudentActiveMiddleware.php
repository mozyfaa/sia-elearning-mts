<?php

namespace App\Http\Middleware;

use App\Enums\StudentStatus;
use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StudentActiveMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }
        abort_unless($user->role === UserRole::SISWA, 403, 'Hanya siswa yang dapat mengakses fitur ini.');
        if ($user->student()->first()?->status !== StudentStatus::ACTIVE) {
            return redirect()->route('siswa.ppdb.index')->with('warning', 'Fitur ini hanya tersedia bagi siswa aktif.');
        }

        return $next($request);
    }
}
