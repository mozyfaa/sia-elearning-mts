<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClassroomController extends Controller
{
    public function index(Request $request): View
    {
        $academicYearId = $request->get('academic_year_id');
        $academicYears = AcademicYear::orderByDesc('start_date')->get();

        $activeYear = AcademicYear::where('is_active', true)->first();
        $selectedYearId = $academicYearId ?? $activeYear?->id;

        $classrooms = Classroom::with(['academicYear', 'homeroomTeacher'])
            ->withCount('students')
            ->when($selectedYearId, fn($q) => $q->where('academic_year_id', $selectedYearId))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.classrooms.index', compact('classrooms', 'academicYears', 'selectedYearId'));
    }

    public function create(): View
    {
        $academicYears = AcademicYear::orderByDesc('start_date')->get();
        $teachers = User::where('role', UserRole::GURU)->where('is_active', true)->get();

        return view('admin.classrooms.create', compact('academicYears', 'teachers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('classrooms')->where(fn($q) => $q->where('academic_year_id', $request->academic_year_id)),
            ],
            'grade_level' => 'required|integer|in:7,8,9',
            'homeroom_teacher_id' => 'nullable|exists:users,id',
            'capacity' => 'required|integer|min:1|max:50',
        ], [
            'name.unique' => 'Nama kelas ini sudah terdaftar pada tahun ajaran yang dipilih.',
            'grade_level.in' => 'Tingkat kelas harus 7, 8, atau 9.',
        ]);

        Classroom::create($validated);

        return redirect()->route('admin.classrooms.index', ['academic_year_id' => $validated['academic_year_id']])
            ->with('success', 'Rombongan belajar (kelas) berhasil dibuat.');
    }

    public function edit(Classroom $classroom): View
    {
        $academicYears = AcademicYear::orderByDesc('start_date')->get();
        $teachers = User::where('role', UserRole::GURU)->where('is_active', true)->get();

        return view('admin.classrooms.edit', compact('classroom', 'academicYears', 'teachers'));
    }

    public function update(Request $request, Classroom $classroom): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('classrooms')
                    ->where(fn($q) => $q->where('academic_year_id', $request->academic_year_id))
                    ->ignore($classroom->id),
            ],
            'grade_level' => 'required|integer|in:7,8,9',
            'homeroom_teacher_id' => 'nullable|exists:users,id',
            'capacity' => 'required|integer|min:1|max:50',
        ]);

        $classroom->update($validated);

        return redirect()->route('admin.classrooms.index', ['academic_year_id' => $validated['academic_year_id']])
            ->with('success', 'Data rombongan belajar (kelas) berhasil diperbarui.');
    }

    public function destroy(Classroom $classroom): RedirectResponse
    {
        if ($classroom->students()->exists()) {
            return back()->with('error', 'Kelas tidak dapat dihapus karena masih memiliki santri aktif.');
        }

        $classroom->delete();

        return redirect()->route('admin.classrooms.index')
            ->with('success', 'Kelas berhasil dihapus.');
    }
}
