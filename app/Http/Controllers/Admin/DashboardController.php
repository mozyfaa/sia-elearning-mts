<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\PpdbRegistration;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Models\SppBill;
use App\Models\SppPayment;
use App\Models\Student;
use App\Models\Teacher;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = Carbon::today();
        $currentMonth = $today->month;
        $currentYear = $today->year;

        $activeYear = AcademicYear::where('is_active', true)->first();
        $academicYearId = $activeYear ? $activeYear->id : null;

        $activeStudentsCount = Student::where('status', 'active')->count();
        $teachersCount = Teacher::count();
        $classroomsCount = Classroom::count();

        $ppdbApplicantsCount = $academicYearId
            ? PpdbRegistration::where('academic_year_id', $academicYearId)->count()
            : PpdbRegistration::count();

        // Income this month
        $monthlyIncome = SppPayment::whereNull('voided_at')
            ->whereMonth('paid_at', $currentMonth)
            ->whereYear('paid_at', $currentYear)
            ->sum('total_amount');

        // Arrears
        $totalArrears = SppBill::where('status', 'unpaid')
            ->where('due_date', '<', $today)
            ->sum('amount');

        // Chart 1: PPDB Registrations per Wave & Track
        $waves = PpdbWave::when($academicYearId, fn($q) => $q->where('academic_year_id', $academicYearId))->get();
        $waveLabels = $waves->pluck('name')->toArray();
        $waveCounts = [];

        foreach ($waves as $w) {
            $waveCounts[] = PpdbRegistration::where('ppdb_wave_id', $w->id)->count();
        }

        // Chart 2: Monthly SPP Revenue for Academic Year (July - June)
        $startYear = $activeYear ? $activeYear->start_date->year : $currentYear;
        $endYear = $activeYear ? $activeYear->end_date->year : $currentYear + 1;

        $monthsMeta = [
            ['month' => 7,  'year' => $startYear, 'label' => 'Jul'],
            ['month' => 8,  'year' => $startYear, 'label' => 'Agu'],
            ['month' => 9,  'year' => $startYear, 'label' => 'Sep'],
            ['month' => 10, 'year' => $startYear, 'label' => 'Okt'],
            ['month' => 11, 'year' => $startYear, 'label' => 'Nov'],
            ['month' => 12, 'year' => $startYear, 'label' => 'Des'],
            ['month' => 1,  'year' => $endYear,   'label' => 'Jan'],
            ['month' => 2,  'year' => $endYear,   'label' => 'Feb'],
            ['month' => 3,  'year' => $endYear,   'label' => 'Mar'],
            ['month' => 4,  'year' => $endYear,   'label' => 'Apr'],
            ['month' => 5,  'year' => $endYear,   'label' => 'Mei'],
            ['month' => 6,  'year' => $endYear,   'label' => 'Jun'],
        ];

        $revenueLabels = [];
        $revenueData = [];

        foreach ($monthsMeta as $meta) {
            $revenueLabels[] = $meta['label'] . ' ' . substr($meta['year'], -2);

            $sum = SppPayment::whereNull('voided_at')
                ->whereMonth('paid_at', $meta['month'])
                ->whereYear('paid_at', $meta['year'])
                ->sum('total_amount');

            $revenueData[] = (int) $sum;
        }

        // Recent registrations pending verification
        $pendingRegistrations = PpdbRegistration::with(['track', 'wave'])
            ->where('status', 'waiting_verification')
            ->latest('submitted_at')
            ->take(5)
            ->get();

        // Recent payments
        $recentPayments = SppPayment::with(['student.classroom', 'receiver'])
            ->whereNull('voided_at')
            ->latest('paid_at')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'activeStudentsCount',
            'teachersCount',
            'classroomsCount',
            'ppdbApplicantsCount',
            'monthlyIncome',
            'totalArrears',
            'pendingRegistrations',
            'recentPayments',
            'waveLabels',
            'waveCounts',
            'revenueLabels',
            'revenueData'
        ));
    }
}
