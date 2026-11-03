<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\SppBill;
use App\Models\SppTariff;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SppBillController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->get('search');
        $academicYearId = $request->get('academic_year_id');
        $classroomId = $request->get('classroom_id');
        $month = $request->get('month');
        $status = $request->get('status');

        $activeYear = AcademicYear::where('is_active', true)->first();
        $academicYears = AcademicYear::orderByDesc('start_date')->get();
        $classrooms = Classroom::orderBy('grade_level')->orderBy('name')->get();

        $selectedYearId = $academicYearId ?: ($activeYear ? $activeYear->id : optional($academicYears->first())->id);

        $query = SppBill::with(['student.classroom', 'academicYear', 'payment'])
            ->when($selectedYearId, fn($q) => $q->where('academic_year_id', $selectedYearId))
            ->when($classroomId, function ($q) use ($classroomId) {
                $q->whereHas('student', fn($sq) => $sq->where('classroom_id', $classroomId));
            })
            ->when($month, fn($q) => $q->where('month', $month))
            ->when($search, function ($q) use ($search) {
                $q->whereHas('student', function ($sq) use ($search) {
                    $sq->where('full_name', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%");
                });
            });

        if ($status === 'paid') {
            $query->where('status', 'paid');
        } elseif ($status === 'unpaid') {
            $query->where('status', 'unpaid')->where('due_date', '>=', Carbon::today());
        } elseif ($status === 'overdue') {
            $query->where('status', 'unpaid')->where('due_date', '<', Carbon::today());
        }

        $bills = (clone $query)->orderByDesc('year')->orderByDesc('month')->paginate(20)->withQueryString();

        // Calculate summary statistics
        $statsBase = SppBill::when($selectedYearId, fn($q) => $q->where('academic_year_id', $selectedYearId))
            ->when($classroomId, function ($q) use ($classroomId) {
                $q->whereHas('student', fn($sq) => $sq->where('classroom_id', $classroomId));
            });

        $totalBills = (clone $statsBase)->sum('amount');
        $totalPaid = (clone $statsBase)->where('status', 'paid')->sum('amount');
        $totalOverdue = (clone $statsBase)->where('status', 'unpaid')->where('due_date', '<', Carbon::today())->sum('amount');

        return view('admin.spp.bills.index', compact(
            'bills',
            'academicYears',
            'classrooms',
            'selectedYearId',
            'classroomId',
            'month',
            'status',
            'search',
            'totalBills',
            'totalPaid',
            'totalOverdue'
        ));
    }

    public function generateMass(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'classroom_id' => 'nullable|exists:classrooms,id',
        ], [
            'academic_year_id.required' => 'Pilih tahun ajaran untuk pembuatan tagihan SPP massal.',
        ]);

        $academicYear = AcademicYear::findOrFail($validated['academic_year_id']);

        $studentsQuery = Student::where('status', 'active')
            ->with(['registration', 'classroom']);

        if (!empty($validated['classroom_id'])) {
            $studentsQuery->where('classroom_id', $validated['classroom_id']);
        }

        $students = $studentsQuery->get();

        if ($students->isEmpty()) {
            return back()->with('error', 'Tidak ditemukan santri aktif untuk dilakukan generate tagihan.');
        }

        $startYear = $academicYear->start_date->year;
        $endYear = $academicYear->end_date->year;

        // 12 months sequence: July - Dec (startYear), Jan - June (endYear)
        $monthConfigs = [
            ['month' => 7,  'year' => $startYear],
            ['month' => 8,  'year' => $startYear],
            ['month' => 9,  'year' => $startYear],
            ['month' => 10, 'year' => $startYear],
            ['month' => 11, 'year' => $startYear],
            ['month' => 12, 'year' => $startYear],
            ['month' => 1,  'year' => $endYear],
            ['month' => 2,  'year' => $endYear],
            ['month' => 3,  'year' => $endYear],
            ['month' => 4,  'year' => $endYear],
            ['month' => 5,  'year' => $endYear],
            ['month' => 6,  'year' => $endYear],
        ];

        $generatedCount = 0;
        $skippedCount = 0;

        DB::transaction(function () use ($students, $academicYear, $monthConfigs, &$generatedCount, &$skippedCount) {
            foreach ($students as $student) {
                // Find SPP tariff for student
                $tariff = null;
                if ($student->registration) {
                    $tariff = SppTariff::where('academic_year_id', $academicYear->id)
                        ->where('ppdb_wave_id', $student->registration->ppdb_wave_id)
                        ->where('ppdb_track_id', $student->registration->ppdb_track_id)
                        ->first();
                }

                if (!$tariff) {
                    // Fallback to first available tariff in that academic year
                    $tariff = SppTariff::where('academic_year_id', $academicYear->id)->first();
                }

                $amount = $tariff ? $tariff->amount_per_month : 150000;

                foreach ($monthConfigs as $config) {
                    $m = $config['month'];
                    $y = $config['year'];
                    $dueDate = Carbon::create($y, $m, 10);

                    // Idempotent: check if already exists
                    $exists = SppBill::where('student_id', $student->id)
                        ->where('month', $m)
                        ->where('year', $y)
                        ->exists();

                    if (!$exists) {
                        SppBill::create([
                            'student_id' => $student->id,
                            'academic_year_id' => $academicYear->id,
                            'month' => $m,
                            'year' => $y,
                            'amount' => $amount,
                            'due_date' => $dueDate,
                            'status' => 'unpaid',
                        ]);
                        $generatedCount++;
                    } else {
                        $skippedCount++;
                    }
                }
            }
        });

        return redirect()->route('admin.spp-bills.index', ['academic_year_id' => $academicYear->id])
            ->with('success', "Proses generate selesai: {$generatedCount} tagihan baru berhasil dibuat, {$skippedCount} tagihan sudah ada sebelumnya (idempoten).");
    }

    public function storeManual(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'month' => 'required|integer|between:1,12',
            'year' => 'required|integer|min:2020|max:2040',
            'amount' => 'required|integer|min:0',
            'due_date' => 'required|date',
        ], [
            'student_id.required' => 'Pilih santri untuk tagihan manual.',
            'month.between' => 'Bulan harus di antara 1 dan 12.',
            'amount.min' => 'Nominal tagihan tidak boleh bernilai negatif.',
        ]);

        $exists = SppBill::where('student_id', $validated['student_id'])
            ->where('month', $validated['month'])
            ->where('year', $validated['year'])
            ->exists();

        if ($exists) {
            return back()->with('error', "Tagihan untuk santri pada bulan {$validated['month']} tahun {$validated['year']} sudah ada.");
        }

        SppBill::create([
            'student_id' => $validated['student_id'],
            'academic_year_id' => $validated['academic_year_id'],
            'month' => $validated['month'],
            'year' => $validated['year'],
            'amount' => $validated['amount'],
            'due_date' => $validated['due_date'],
            'status' => 'unpaid',
        ]);

        return redirect()->route('admin.spp-bills.index', ['academic_year_id' => $validated['academic_year_id']])
            ->with('success', 'Tagihan SPP manual berhasil ditambahkan.');
    }
}
