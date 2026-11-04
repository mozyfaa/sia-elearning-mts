<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\AcademicYearRequest;
use App\Http\Requests\MasterData\ActivationRequest;
use App\Models\AcademicYear;
use App\Services\MasterDataGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AcademicYearController extends Controller
{
    public function index(): View
    {
        $academicYears = AcademicYear::withCount(['classrooms', 'students'])
            ->orderByDesc('start_date')
            ->paginate(10);

        return view('admin.academic-years.index', compact('academicYears'));
    }

    public function create(): View
    {
        return view('admin.academic-years.create');
    }

    public function store(AcademicYearRequest $request): RedirectResponse
    {
        return MasterDataGuard::run(function () use ($request) {

            $validated = $request->validated();

            $isActive = $request->boolean('is_active');

            DB::transaction(function () use ($validated, $isActive) {
                if ($isActive) {
                    AcademicYear::query()->update(['is_active' => false]);
                }

                AcademicYear::create([
                    'name' => $validated['name'],
                    'start_date' => $validated['start_date'],
                    'end_date' => $validated['end_date'],
                    'is_active' => $isActive,
                ]);
            });

            return redirect()->route('admin.academic-years.index')
                ->with('success', 'Tahun ajaran berhasil ditambahkan.');

        }, null, $request, 'store');
    }

    public function edit(AcademicYear $academicYear): View
    {
        return view('admin.academic-years.edit', compact('academicYear'));
    }

    public function update(AcademicYearRequest $request, AcademicYear $academicYear): RedirectResponse
    {
        return MasterDataGuard::run(function () use ($request, $academicYear) {

            $validated = $request->validated();

            $isActive = $request->boolean('is_active');

            DB::transaction(function () use ($academicYear, $validated, $isActive) {
                if ($isActive) {
                    AcademicYear::where('id', '!=', $academicYear->id)->update(['is_active' => false]);
                }

                $academicYear->update([
                    'name' => $validated['name'],
                    'start_date' => $validated['start_date'],
                    'end_date' => $validated['end_date'],
                    'is_active' => $isActive,
                ]);
            });

            return redirect()->route('admin.academic-years.index')
                ->with('success', 'Tahun ajaran berhasil diperbarui.');

        }, $academicYear, $request, 'update');
    }

    public function destroy(AcademicYear $academicYear): RedirectResponse
    {
        return MasterDataGuard::run(function () use ($academicYear) {

            if ($academicYear->students()->exists() || $academicYear->classrooms()->exists()) {
                return back()->with('error', 'Tahun ajaran tidak dapat dihapus karena masih memiliki data siswa atau rombel.');
            }

            $academicYear->delete();

            return redirect()->route('admin.academic-years.index')
                ->with('success', 'Tahun ajaran berhasil dihapus.');

        }, $academicYear, null, 'destroy');
    }

    public function activate(ActivationRequest $request, AcademicYear $academicYear)
    {
        return MasterDataGuard::run(function () use ($academicYear) {
            AcademicYear::query()->update(['is_active' => false]);
            $academicYear->update(['is_active' => true]);

            return to_route('admin.academic-years.index')->with('success', 'Tahun ajaran aktif diperbarui.');
        }, $academicYear, $request, 'activate');
    }
}
