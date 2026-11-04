<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\ClassroomRequest;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\User;
use App\Services\MasterDataGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            ->when($selectedYearId, fn ($q) => $q->where('academic_year_id', $selectedYearId))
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

    public function store(ClassroomRequest $request): RedirectResponse
    {
        return MasterDataGuard::run(function () use ($request) {

            $validated = $request->validated();

            Classroom::create($validated);

            return redirect()->route('admin.classrooms.index', ['academic_year_id' => $validated['academic_year_id']])
                ->with('success', 'Rombongan belajar (kelas) berhasil dibuat.');

        }, null, $request, 'store');
    }

    public function edit(Classroom $classroom): View
    {
        $academicYears = AcademicYear::orderByDesc('start_date')->get();
        $teachers = User::where('role', UserRole::GURU)->where('is_active', true)->get();

        return view('admin.classrooms.edit', compact('classroom', 'academicYears', 'teachers'));
    }

    public function update(ClassroomRequest $request, Classroom $classroom): RedirectResponse
    {
        return MasterDataGuard::run(function () use ($request, $classroom) {

            $validated = $request->validated();

            $classroom->update($validated);

            return redirect()->route('admin.classrooms.index', ['academic_year_id' => $validated['academic_year_id']])
                ->with('success', 'Data rombongan belajar (kelas) berhasil diperbarui.');

        }, $classroom, $request, 'update');
    }

    public function destroy(Classroom $classroom): RedirectResponse
    {
        return MasterDataGuard::run(function () use ($classroom) {

            if ($classroom->students()->exists()) {
                return back()->with('error', 'Kelas tidak dapat dihapus karena masih memiliki santri aktif.');
            }

            $classroom->delete();

            return redirect()->route('admin.classrooms.index')
                ->with('success', 'Kelas berhasil dihapus.');

        }, $classroom, null, 'destroy');
    }
}
