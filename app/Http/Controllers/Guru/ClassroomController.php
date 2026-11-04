<?php

namespace App\Http\Controllers\Guru;

use App\Enums\SppBillStatus;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClassroomController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $classrooms = Classroom::where('homeroom_teacher_id', $user->id)
            ->with('academicYear')
            ->withCount(['students', 'students as active_count' => fn ($q) => $q->where('status', StudentStatus::ACTIVE),
                'students as overdue_count' => fn ($q) => $q->where('status', StudentStatus::ACTIVE)->whereHas('sppBills', fn ($bill) => $bill->where('status', SppBillStatus::UNPAID)->where('due_date', '<', today()->toDateString())),
            ])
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
                $q->where('status', StudentStatus::ACTIVE)
                    ->with(['sppBills.academicYear', 'sppBills' => fn ($b) => $b->orderBy('year')->orderBy('month')])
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
            'sppBills' => fn ($q) => $q->orderBy('year')->orderBy('month'),
            'sppBills.academicYear',
            'payments.bills',
            'payments' => fn ($q) => $q->whereNull('voided_at')->orderByDesc('paid_at'),
        ]);

        return view('guru.classes.student-detail', compact('classroom', 'student'));
    }
}
