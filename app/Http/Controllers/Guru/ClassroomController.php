<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClassroomController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $classrooms = Classroom::where('homeroom_teacher_id', $user->id)
            ->with(['academicYear', 'students' => function ($q) {
                $q->where('status', 'active')->with(['sppBills']);
            }])
            ->get();

        return view('guru.classes.index', compact('classrooms'));
    }

    public function show(Request $request, Classroom $classroom): View
    {
        $user = $request->user();

        if ($classroom->homeroom_teacher_id !== $user->id) {
            abort(403, 'Anda bukan wali kelas dari rombongan belajar ini.');
        }

        $classroom->load([
            'academicYear',
            'students' => function ($q) {
                $q->where('status', 'active')
                    ->with(['sppBills' => fn($b) => $b->orderBy('year')->orderBy('month')])
                    ->orderBy('full_name');
            },
        ]);

        $currentMonth = (int) now()->format('n');
        $currentYear = (int) now()->format('Y');

        return view('guru.classes.show', compact('classroom', 'currentMonth', 'currentYear'));
    }

    public function studentDetail(Request $request, Classroom $classroom, Student $student): View
    {
        $user = $request->user();

        if ($classroom->homeroom_teacher_id !== $user->id || $student->classroom_id !== $classroom->id) {
            abort(403, 'Akses data santri tidak diizinkan.');
        }

        $student->load([
            'classroom',
            'entryAcademicYear',
            'sppBills' => fn($q) => $q->orderBy('year')->orderBy('month'),
            'payments' => fn($q) => $q->whereNull('voided_at')->orderByDesc('paid_at'),
        ]);

        return view('guru.classes.student-detail', compact('classroom', 'student'));
    }
}
