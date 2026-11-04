<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PpdbRegistrationStatus;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\ReportData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, ReportData $reports): View
    {
        $validator = Validator::make($request->query(), [
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'calendar_year' => ['nullable', 'integer', 'between:1900,2100'],
        ], [
            'integer' => ':attribute harus berupa bilangan bulat.',
            'exists' => 'Tahun ajaran tidak ditemukan.',
            'between' => 'Tahun kalender harus antara 1900 dan 2100.',
        ], ['academic_year_id' => 'tahun ajaran', 'calendar_year' => 'tahun kalender']);
        if ($validator->fails()) {
            throw (new ValidationException($validator))->redirectTo(route('admin.dashboard'));
        }
        $filters = $validator->validated();
        $years = AcademicYear::orderByDesc('start_date')->orderByDesc('id')->get();
        $selectedYear = isset($filters['academic_year_id'])
            ? $years->firstWhere('id', (int) $filters['academic_year_id'])
            : $years->firstWhere('is_active', true);
        $calendarYear = (int) ($filters['calendar_year'] ?? today()->year);
        $activeStudentsCount = Student::where('status', StudentStatus::ACTIVE)->count();
        $teachersCount = Teacher::count();
        $classroomsCount = Classroom::where('academic_year_id', $selectedYear?->id)->count();
        $ppdbApplicantsCount = $reports->query('ppdb', [])->where('academic_year_id', $selectedYear?->id)->count();
        $monthlyIncome = $reports->summary('payments', ['start_date' => today()->startOfMonth()->toDateString(), 'end_date' => today()->endOfMonth()->toDateString()])['Pemasukan Sah (Rp)'];
        $totalArrears = $reports->summary('arrears', [])['Total Tunggakan (Rp)'];
        $ppdbChart = $reports->ppdbChart($selectedYear?->id);
        $revenueChart = $reports->monthlyIncomeChart($calendarYear);
        $pendingRegistrations = $reports->query('ppdb', ['status' => PpdbRegistrationStatus::WAITING_VERIFICATION->value])
            ->where('academic_year_id', $selectedYear?->id)->reorder()->orderByDesc('submitted_at')->orderByDesc('id')->limit(5)->get();
        $recentPayments = $reports->query('payments', [])->reorder()->orderByDesc('paid_at')->orderByDesc('id')->limit(5)->get();

        return view('admin.dashboard', compact('years', 'selectedYear', 'calendarYear', 'activeStudentsCount', 'teachersCount', 'classroomsCount', 'ppdbApplicantsCount', 'monthlyIncome', 'totalArrears', 'ppdbChart', 'revenueChart', 'pendingRegistrations', 'recentPayments'));
    }
}
