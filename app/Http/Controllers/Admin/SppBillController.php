<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SppOperationRequest;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\SppBill;
use App\Models\SppTariff;
use App\Models\Student;
use App\Services\GenerateSppBills;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SppBillController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['search' => 'nullable|string|max:150', 'academic_year_id' => 'nullable|integer|exists:academic_years,id', 'classroom_id' => 'nullable|integer|exists:classrooms,id', 'month' => 'nullable|integer|between:1,12', 'status' => 'nullable|in:paid,unpaid,overdue']);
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
            ->when($selectedYearId, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->when($classroomId, function ($q) use ($classroomId) {
                $q->whereHas('student', fn ($sq) => $sq->where('classroom_id', $classroomId));
            })
            ->when($month, fn ($q) => $q->where('month', $month))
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
        $statsBase = SppBill::when($selectedYearId, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->when($classroomId, function ($q) use ($classroomId) {
                $q->whereHas('student', fn ($sq) => $sq->where('classroom_id', $classroomId));
            });

        $totalBills = (clone $statsBase)->sum('amount');
        $totalPaid = (clone $statsBase)->where('status', 'paid')->sum('amount');
        $totalOverdue = (clone $statsBase)->where('status', 'unpaid')->where('due_date', '<', Carbon::today())->sum('amount');

        $manualStudents = Student::with(['classroom', 'wave', 'track'])->when($search, fn ($q) => $q->where('full_name', 'like', '%'.$search.'%')->orWhere('nis', 'like', '%'.$search.'%'))->limit(50)->get();

        $manualTariffs = SppTariff::all();

        return view('admin.spp.bills.index', compact(
            'manualTariffs',
            'manualStudents',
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

    public function generateMass(SppOperationRequest $request, GenerateSppBills $service): RedirectResponse
    {
        $service->period(AcademicYear::findOrFail($request->integer('academic_year_id')));
        $summary = ['processed' => 0, 'new' => 0, 'skipped' => 0, 'failed' => 0];
        $errors = [];
        Student::where('status', StudentStatus::ACTIVE)->when($request->filled('classroom_id'), fn ($q) => $q->where('classroom_id', $request->integer('classroom_id')))->orderBy('id')->chunkById(100, function ($students) use ($request, $service, &$summary, &$errors) {
            foreach ($students as $student) {
                $summary['processed']++;
                try {
                    $result = $service->generate($student->id, $request->integer('academic_year_id'));
                    $summary['new'] += $result['new'];
                    $summary['skipped'] += $result['skipped'];
                } catch (\Throwable $e) {
                    $summary['failed']++;
                    if (count($errors) < 20) {
                        $errors[] = $student->nis.': '.($e instanceof ValidationException ? $e->validator->errors()->first() : 'Gagal diproses. Silakan coba lagi.');
                    }
                }
            }
        });

        return back()->with($summary['failed'] ? 'warning' : 'success', "Diproses {$summary['processed']} siswa, {$summary['new']} tagihan baru, {$summary['skipped']} dilewati, {$summary['failed']} siswa gagal.")->with('generation_errors', $errors);
    }

    public function storeManual(SppOperationRequest $request, GenerateSppBills $service): RedirectResponse
    {
        $result = $service->generate($request->integer('student_id'), $request->integer('academic_year_id'), $request->integer('month'), $request->integer('year'), $request->filled('amount') ? $request->integer('amount') : null);

        return back()->with('success', $result['new'] ? 'Tagihan manual berhasil dibuat.' : 'Tagihan periode tersebut sudah tersedia.');
    }
}
