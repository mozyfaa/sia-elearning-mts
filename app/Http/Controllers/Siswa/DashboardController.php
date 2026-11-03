<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $student = $user->student;
        $registration = $user->ppdbRegistration;

        $isActiveStudent = $student && $student->isActive();

        $billThisMonth = null;
        $totalArrears = 0;
        $lastPayment = null;

        if ($isActiveStudent) {
            $today = Carbon::today();
            $billThisMonth = $student->sppBills()
                ->where('month', $today->month)
                ->where('year', $today->year)
                ->first();

            $totalArrears = $student->sppBills()
                ->where('status', 'unpaid')
                ->where('due_date', '<', $today)
                ->sum('amount');

            $lastPayment = $student->payments()
                ->whereNull('voided_at')
                ->latest('paid_at')
                ->first();
        }

        return view('siswa.dashboard', compact(
            'user',
            'student',
            'registration',
            'isActiveStudent',
            'billThisMonth',
            'totalArrears',
            'lastPayment'
        ));
    }

    public function profile(Request $request): View
    {
        $user = $request->user();
        $student = $user->student;

        if (!$student) {
            abort(403, 'Data santri Anda belum aktif.');
        }

        $student->load(['classroom.homeroomTeacher', 'entryAcademicYear', 'registration.wave', 'registration.track']);

        return view('siswa.profile', compact('user', 'student'));
    }
}
