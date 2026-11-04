<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TransferStudentClassroomRequest;
use App\Http\Requests\Admin\UpdateStudentStatusRequest;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Student;
use App\Services\TransferStudentClassroom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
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
            ->when($classroomId, fn ($q) => $q->where('classroom_id', $classroomId))
            ->when($academicYearId, fn ($q) => $q->where('entry_academic_year_id', $academicYearId))
            ->when($status, fn ($q) => $q->where('status', $status))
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
            'sppBills' => fn ($q) => $q->orderBy('year')->orderBy('month'),
            'sppBills.academicYear',
            'payments.receiver',
        ]);

        $availableClassrooms = Classroom::withCount('students')
            ->where('academic_year_id', $student->classroom->academic_year_id)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        return view('admin.students.show', compact('student', 'availableClassrooms'));
    }

    public function transferClassroom(TransferStudentClassroomRequest $request, Student $student, TransferStudentClassroom $service): RedirectResponse
    {
        $moved = $service->transfer($student, $request->integer('original_classroom_id'), $request->integer('classroom_id'));

        return to_route('admin.students.show', $student)->with('success', $moved ? 'Kelas siswa berhasil diperbarui.' : 'Siswa sudah berada di kelas tujuan.');
    }

    public function updateStatus(UpdateStudentStatusRequest $request, Student $student): RedirectResponse
    {
        $changed = Student::whereKey($student->id)->where('status', $request->validated('original_status'))->update(['status' => $request->validated('status')]);
        if (! $changed && $student->fresh()->status->value !== $request->validated('status')) {
            throw ValidationException::withMessages(['status' => 'Status siswa telah berubah. Muat ulang halaman.']);
        }

        return to_route('admin.students.show', $student)->with('success', 'Status keaktifan siswa telah disimpan.');
    }
}
