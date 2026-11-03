<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->get('search');
        $classroomId = $request->get('classroom_id');
        $academicYearId = $request->get('academic_year_id');
        $status = $request->get('status', 'active');

        $academicYears = AcademicYear::orderByDesc('start_date')->get();
        $classrooms = Classroom::orderBy('grade_level')->orderBy('name')->get();

        $students = Student::with(['classroom', 'entryAcademicYear', 'user'])
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('full_name', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%");
                });
            })
            ->when($classroomId, fn($q) => $q->where('classroom_id', $classroomId))
            ->when($academicYearId, fn($q) => $q->where('entry_academic_year_id', $academicYearId))
            ->when($status, fn($q) => $q->where('status', $status))
            ->orderBy('full_name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.students.index', compact('students', 'academicYears', 'classrooms', 'search', 'classroomId', 'academicYearId', 'status'));
    }

    public function show(Student $student): View
    {
        $student->load([
            'classroom.homeroomTeacher',
            'entryAcademicYear',
            'registration.track',
            'registration.wave',
            'sppBills' => fn($q) => $q->orderBy('year')->orderBy('month'),
            'payments.receiver',
        ]);

        $availableClassrooms = Classroom::withCount('students')
            ->where('academic_year_id', $student->classroom->academic_year_id)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        return view('admin.students.show', compact('student', 'availableClassrooms'));
    }

    public function transferClassroom(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'classroom_id' => 'required|exists:classrooms,id',
        ], [
            'classroom_id.required' => 'Pilih kelas tujuan pemindahan.',
        ]);

        $newClassroom = Classroom::withCount('students')->findOrFail($validated['classroom_id']);

        if ($newClassroom->students_count >= $newClassroom->capacity && $newClassroom->id !== $student->classroom_id) {
            return back()->with('error', "Kelas {$newClassroom->name} sudah mencapai kapasitas maksimum ({$newClassroom->capacity} santri).");
        }

        $student->update(['classroom_id' => $validated['classroom_id']]);

        return redirect()->route('admin.students.show', $student)
            ->with('success', "Santri berhasil dipindahkan ke Kelas {$newClassroom->name}.");
    }

    public function updateStatus(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:active,inactive',
        ]);

        $student->update(['status' => $validated['status']]);

        return redirect()->route('admin.students.show', $student)
            ->with('success', 'Status keaktifan santri berhasil diperbarui.');
    }
}
