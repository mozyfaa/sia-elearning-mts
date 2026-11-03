<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StudentActiveMiddleware
{
    /**
     * Handle an incoming request.
     * Only allow students who have an active student record to access academic/SPP features.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->isSiswa()) {
            abort(403, 'Hanya siswa yang dapat mengakses fitur ini.');
        }

        // Must have an active student record
        $student = $user->student;
        if (!$student || !$student->isActive()) {
            return redirect()->route('siswa.ppdb.index')
                ->with('warning', 'Fitur Tagihan SPP & Profil Akademik hanya dapat diakses setelah berkas pendaftaran Anda diverifikasi dan resmi diterima sebagai siswa aktif.');
        }

        return $next($request);
    }
}
