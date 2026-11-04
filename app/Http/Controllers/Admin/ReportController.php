<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ArrearsExport;
use App\Exports\PpdbRegistrationsExport;
use App\Exports\SppPaymentsExport;
use App\Exports\StudentReportExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportFilterRequest;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Models\Student;
use App\Services\ReportData;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function index()
    {
        return view('admin.reports.index');
    }

    public function payments(ReportFilterRequest $request, ReportData $data)
    {
        return $this->report('payments', $request, $data);
    }

    public function arrears(ReportFilterRequest $request, ReportData $data)
    {
        return $this->report('arrears', $request, $data);
    }

    public function ppdb(ReportFilterRequest $request, ReportData $data)
    {
        return $this->report('ppdb', $request, $data);
    }

    public function students(ReportFilterRequest $request, ReportData $data)
    {
        return $this->report('students', $request, $data);
    }

    public function student(ReportFilterRequest $request, Student $student, ReportData $data)
    {
        if ($request->routeIs('*.export') || $request->input('export') === 'excel') {
            return $this->download(new StudentReportExport($student->id), 'Siswa-'.$student->id);
        }
        $filters = ['student_id' => $student->id, 'status' => 'all'];

        return view('admin.reports.student', ['student' => $student, 'sections' => collect(['students', 'bills', 'payments'])->mapWithKeys(fn ($type) => [$type => ['headings' => $data->headings($type), 'rows' => $data->query($type, $filters)->paginate(20, ['*'], $type.'_page'), 'definition' => $data->definition($type)]]), 'data' => $data, 'filters' => $filters]);
    }

    private function report(string $type, ReportFilterRequest $request, ReportData $data)
    {
        $allowed = match ($type) {
            'payments' => ['start_date', 'end_date', 'method', 'classroom_id', 'academic_year_id', 'status', 'student_id'],
            'arrears' => ['academic_year_id', 'classroom_id', 'month', 'year', 'as_of', 'student_id'],
            'ppdb' => ['academic_year_id', 'wave_id', 'track_id', 'status', 'start_date', 'end_date'],
            'students' => ['classroom_id', 'search', 'student_id'],
        };
        $filters = array_filter(array_intersect_key($request->validated(), array_flip($allowed)), fn ($v) => $v !== null && $v !== '');
        if ($type === 'arrears') {
            $filters['as_of'] ??= today()->toDateString();
        }
        if ($request->routeIs('*.export') || $request->input('export') === 'excel') {
            abort_if($type === 'students', 422, 'Pilih siswa terlebih dahulu untuk mengunduh laporan.');
            $export = match ($type) {
                'payments' => new SppPaymentsExport($filters),'arrears' => new ArrearsExport($filters),'ppdb' => new PpdbRegistrationsExport($filters)
            };

            return $this->download($export, $type);
        }

        return view('admin.reports.'.$type, [
            'type' => $type, 'filters' => $filters, 'headings' => $data->headings($type),
            'rows' => $data->query($type, $filters)->paginate(20)->withQueryString(),
            'summary' => $data->summary($type, $filters), 'definition' => $data->definition($type), 'data' => $data,
            'years' => AcademicYear::orderByDesc('start_date')->get(), 'classrooms' => Classroom::orderBy('name')->get(),
            'waves' => PpdbWave::with('academicYear')->orderBy('id')->get(), 'tracks' => PpdbTrack::orderBy('id')->get(),
        ]);
    }

    private function download($export, string $name)
    {
        return Excel::download($export, 'Laporan-'.$name.'-'.now()->format('Y-m-d').'.xlsx', null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
