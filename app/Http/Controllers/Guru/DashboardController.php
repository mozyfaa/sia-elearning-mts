<?php

namespace App\Http\Controllers\Guru;

use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Services\ReportData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, ReportData $reports): View
    {
        $classrooms = Classroom::where('homeroom_teacher_id', $request->user()->id)->with('academicYear')
            ->withCount(['students', 'students as active_count' => fn ($q) => $q->where('status', StudentStatus::ACTIVE)])
            ->orderByDesc('academic_year_id')->orderBy('id')->get();
        $arrears = $reports->overdueBills()->whereHas('student.classroom', fn ($q) => $q->where('homeroom_teacher_id', $request->user()->id))
            ->join('students', 'students.id', '=', 'spp_bills.student_id')
            ->selectRaw('students.classroom_id, COUNT(DISTINCT students.id) as student_count, COUNT(*) as bill_count, SUM(spp_bills.amount) as amount')
            ->groupBy('students.classroom_id')->get()->keyBy('classroom_id');
        $totalStudents = $classrooms->sum('students_count');
        $activeStudents = $classrooms->sum('active_count');
        $totalArrears = (int) $arrears->sum('amount');

        return view('guru.dashboard', compact('classrooms', 'arrears', 'totalStudents', 'activeStudents', 'totalArrears'));
    }
}
