<?php

namespace App\Services;

use App\Enums\PpdbRegistrationStatus;
use App\Enums\SppBillStatus;
use App\Enums\SppPaymentMethod;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\PpdbRegistration;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Models\SppBill;
use App\Models\SppPayment;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class ReportData
{
    public function query(string $type, array $f)
    {
        if ($type === 'payments') {
            $q = SppPayment::with(['student.classroom', 'receiver']);
            foreach (['start_date' => '>=', 'end_date' => '<='] as $key => $operator) {
                if (! empty($f[$key])) {
                    $q->whereDate('paid_at', $operator, $f[$key]);
                }
            }
            if (! empty($f['method'])) {
                $q->where('method', $f['method']);
            }
            if (($f['status'] ?? 'valid') === 'valid') {
                $q->whereNull('voided_at');
            }
            if (($f['status'] ?? 'valid') === 'void') {
                $q->whereNotNull('voided_at');
            }
            if (! empty($f['classroom_id'])) {
                $q->whereHas('student', fn ($s) => $s->where('classroom_id', $f['classroom_id']));
            }
            if (! empty($f['student_id'])) {
                $q->where('student_id', $f['student_id']);
            }
            if (! empty($f['academic_year_id'])) {
                $q->whereHas('bills', fn ($b) => $b->where('academic_year_id', $f['academic_year_id']))
                    ->withSum(['bills as allocated_amount' => fn ($b) => $b->where('academic_year_id', $f['academic_year_id'])], 'amount');
            }

            return $q->orderBy('paid_at')->orderBy('id');
        }
        if ($type === 'ppdb') {
            $q = PpdbRegistration::with(['academicYear', 'wave', 'track']);
            foreach (['academic_year_id' => 'academic_year_id', 'wave_id' => 'ppdb_wave_id', 'track_id' => 'ppdb_track_id', 'status' => 'status'] as $key => $column) {
                if (! empty($f[$key])) {
                    $q->where($column, $f[$key]);
                }
            }
            if (! empty($f['start_date'])) {
                $q->whereDate('created_at', '>=', $f['start_date']);
            }
            if (! empty($f['end_date'])) {
                $q->whereDate('created_at', '<=', $f['end_date']);
            }

            return $q->orderBy('created_at')->orderBy('id');
        }
        if ($type === 'students') {
            return Student::with(['classroom', 'entryAcademicYear'])->when(! empty($f['student_id']), fn ($q) => $q->whereKey($f['student_id']))
                ->when(! empty($f['search']), fn ($q) => $q->where(fn ($q) => $q->where('full_name', 'like', '%'.$f['search'].'%')->orWhere('nis', 'like', '%'.$f['search'].'%')))
                ->when(! empty($f['classroom_id']), fn ($q) => $q->where('classroom_id', $f['classroom_id']))->orderBy('id');
        }
        $q = SppBill::query();
        foreach (['academic_year_id', 'month', 'year', 'student_id'] as $column) {
            if (! empty($f[$column])) {
                $q->where('spp_bills.'.$column, $f[$column]);
            }
        }
        if (! empty($f['classroom_id'])) {
            $q->whereHas('student', fn ($s) => $s->where('classroom_id', $f['classroom_id']));
        }
        if ($type === 'bills') {
            return $q->with(['academicYear', 'student.classroom'])->orderBy('year')->orderBy('month')->orderBy('id');
        }

        return $q->where('spp_bills.status', SppBillStatus::UNPAID)->where('due_date', '<', $f['as_of'] ?? today()->toDateString())
            ->join('students', 'students.id', '=', 'spp_bills.student_id')->join('classrooms', 'classrooms.id', '=', 'students.classroom_id')->join('academic_years', 'academic_years.id', '=', 'spp_bills.academic_year_id')
            ->selectRaw('classrooms.id as classroom_id, classrooms.name as classroom_name, academic_years.id as academic_year_id, academic_years.name as academic_name, spp_bills.year, spp_bills.month, COUNT(DISTINCT spp_bills.student_id) as student_count, COUNT(*) as bill_count, SUM(spp_bills.amount) as amount')
            ->groupBy('classrooms.id', 'classrooms.name', 'academic_years.id', 'academic_years.name', 'spp_bills.year', 'spp_bills.month')
            ->orderBy('academic_years.id')->orderBy('spp_bills.year')->orderBy('spp_bills.month')->orderBy('classrooms.id');
    }

    public function overdueBills(array $filters = []): Builder
    {
        return $this->query('bills', $filters)->withoutEagerLoads()->reorder()
            ->where('spp_bills.status', SppBillStatus::UNPAID)
            ->where('spp_bills.due_date', '<', $filters['as_of'] ?? today()->toDateString());
    }

    public function monthlyIncomeChart(int $year): array
    {
        $query = $this->query('payments', ['start_date' => "$year-01-01", 'end_date' => "$year-12-31"])
            ->withoutEagerLoads()->reorder();
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        foreach ($months as $i => $label) {
            $start = Carbon::create($year, $i + 1, 1)->startOfDay();
            $query->selectRaw('COALESCE(SUM(CASE WHEN paid_at >= ? AND paid_at < ? THEN total_amount ELSE 0 END), 0) as month_'.($i + 1), [$start->toDateString(), $start->copy()->addMonth()->toDateString()]);
        }
        $totals = $query->first();

        return ['labels' => $months, 'datasets' => [['label' => 'Pemasukan Sah (Rp)', 'data' => array_map(fn ($m) => (int) $totals->{'month_'.$m}, range(1, 12))]]];
    }

    public function ppdbChart(?int $academicYearId): array
    {
        $waves = PpdbWave::where('academic_year_id', $academicYearId)->orderBy('id')->get(['id', 'name']);
        $tracks = PpdbTrack::orderBy('id')->get(['id', 'name']);
        $counts = $this->query('ppdb', [])->where('academic_year_id', $academicYearId)->withoutEagerLoads()->reorder()
            ->selectRaw('ppdb_wave_id, ppdb_track_id, COUNT(*) as total')->groupBy('ppdb_wave_id', 'ppdb_track_id')->get()
            ->keyBy(fn ($row) => $row->ppdb_wave_id.':'.$row->ppdb_track_id);

        return ['labels' => $waves->pluck('name')->all(), 'datasets' => $tracks->map(fn ($track) => [
            'label' => $track->name,
            'data' => $waves->map(fn ($wave) => (int) ($counts->get($wave->id.':'.$track->id)?->total ?? 0))->all(),
        ])->all()];
    }

    public function headings(string $type): array
    {
        return match ($type) {
            'payments' => ['Kwitansi', 'Tanggal Bayar', 'NIS', 'Nama', 'Kelas Saat Ini', 'Metode', 'Total Asli (Rp)', 'Pemasukan Sah Sesuai Filter (Rp)', 'Petugas', 'Status', 'Tanggal Void'],
            'ppdb' => ['Nomor Pendaftaran', 'Nama', 'NISN', 'Tahun Ajaran', 'Gelombang', 'Jalur', 'Status', 'Tanggal Daftar', 'Tanggal Submit', 'Tanggal Keputusan'],
            'arrears' => ['Kelas Saat Ini', 'Tahun Ajaran', 'Tahun', 'Bulan', 'Jumlah Siswa', 'Jumlah Tagihan', 'Tunggakan (Rp)'],
            'bills' => ['Tahun Ajaran', 'Tahun', 'Bulan', 'Nominal (Rp)', 'Jatuh Tempo', 'Status Pembayaran', 'Status Jatuh Tempo'],
            default => ['NIS', 'NISN', 'Nama', 'Kelas Saat Ini', 'Tahun Masuk', 'Status Akademik'],
        };
    }

    public function row(string $type, $r, array $f, bool $excel = false): array
    {
        $date = fn ($value) => $value ? ($excel ? Date::dateTimeToExcel($value) : $value->format('Y-m-d H:i')) : '';

        return match ($type) {
            'payments' => [$r->receipt_number, $date($r->paid_at), (string) $r->student->nis, $r->student->full_name, $r->student->classroom->name, $r->method->label(), $r->total_amount, $r->isVoided() ? 0 : (! empty($f['academic_year_id']) ? (int) $r->allocated_amount : $r->total_amount), $r->receiver?->name ?? '', $r->isVoided() ? 'Dibatalkan' : 'Sah', $date($r->voided_at)],
            'ppdb' => [$r->registration_number, $r->full_name, (string) $r->nisn, $r->academicYear->name, $r->wave->name, $r->track->name, $r->status->label(), $date($r->created_at), $date($r->submitted_at), $date($r->decided_at)],
            'arrears' => [$r->classroom_name, $r->academic_name, (int) $r->year, (int) $r->month, (int) $r->student_count, (int) $r->bill_count, (int) $r->amount],
            'bills' => [$r->academicYear->name, $r->year, $r->month, $r->amount, $date($r->due_date), $r->status->label(), $r->status_label],
            default => [(string) $r->nis, (string) $r->nisn, $r->full_name, $r->classroom->name, $r->entryAcademicYear->name, $r->status->label()],
        };
    }

    public function summary(string $type, array $f): array
    {
        $q = $this->query($type, $f);
        if ($type === 'payments') {
            $valid = (clone $q)->whereNull('voided_at');
            $total = ! empty($f['academic_year_id'])
                ? SppBill::where('academic_year_id', $f['academic_year_id'])->whereIn('spp_payment_id', (clone $valid)->reorder()->select('spp_payments.id'))->sum('amount')
                : (clone $valid)->sum('total_amount');

            return ['Transaksi Sah' => (clone $valid)->count(), 'Pemasukan Sah (Rp)' => (int) $total, 'Transaksi Dibatalkan' => (clone $q)->whereNotNull('voided_at')->count()];
        }
        if ($type === 'ppdb') {
            $counts = collect(PpdbRegistrationStatus::cases())->mapWithKeys(fn ($s) => [$s->label() => 0])->all();

            $counts = array_replace($counts, (clone $q)->reorder()->select('status', DB::raw('count(*) as total'))->groupBy('status')->get()->mapWithKeys(fn ($r) => [$r->status->label() => (int) $r->total])->all());

            return ['Total Pendaftar' => array_sum($counts)] + $counts;
        }
        if ($type === 'arrears') {
            $sub = (clone $q)->reorder()->toBase();
            $total = DB::query()->fromSub($sub, 'summary')->sum('amount');
            $bills = $this->query('bills', $f)->where('status', SppBillStatus::UNPAID)->where('due_date', '<', $f['as_of'] ?? today()->toDateString());

            return ['Total Tunggakan (Rp)' => (int) $total, 'Siswa Menunggak' => (clone $bills)->distinct()->count('student_id'), 'Tagihan Menunggak' => (clone $bills)->count()];
        }

        return ['Jumlah Baris' => $q->count()];
    }

    public function filterSummary(array $filters): string
    {
        $labels = [
            'start_date' => 'Tanggal awal', 'end_date' => 'Tanggal akhir',
            'academic_year_id' => 'Tahun ajaran', 'classroom_id' => 'Kelas saat ini',
            'student_id' => 'Siswa', 'method' => 'Metode', 'status' => 'Status',
            'month' => 'Bulan tagihan', 'year' => 'Tahun tagihan', 'as_of' => 'Tanggal acuan',
            'wave_id' => 'Gelombang', 'track_id' => 'Jalur', 'search' => 'Pencarian',
        ];
        $parts = [];
        foreach ($filters as $key => $value) {
            $display = match ($key) {
                'academic_year_id' => AcademicYear::find($value)?->name,
                'classroom_id' => Classroom::find($value)?->name,
                'wave_id' => PpdbWave::find($value)?->name,
                'track_id' => PpdbTrack::find($value)?->name,
                'student_id' => Student::find($value)?->nis,
                'method' => SppPaymentMethod::from($value)->label(),
                'status' => PpdbRegistrationStatus::tryFrom($value)?->label() ?? (['valid' => 'Sah', 'void' => 'Dibatalkan', 'all' => 'Semua arsip'][$value] ?? $value),
                default => $value,
            };
            $parts[] = ($labels[$key] ?? $key).': '.$display;
        }

        return implode('; ', $parts) ?: 'Semua data sesuai ketentuan laporan';
    }

    public function definition(string $type): string
    {
        return match ($type) {
            'payments' => 'Tanggal memakai tanggal bayar. Pemasukan hanya transaksi sah, sekali per kwitansi. Filter tahun ajaran mengalokasikan nominal tagihan periode terpilih. Void berkontribusi 0 dan alokasi bulan historisnya tidak tersedia.',
            'arrears' => 'Tunggakan berasal dari tagihan belum lunas dengan jatuh tempo sebelum tanggal acuan, termasuk siswa tidak aktif. Jumlah siswa dihitung berbeda dari jumlah tagihan. Tagihan belum dibuat tidak dihitung.',
            'ppdb' => 'Satu baris per registrasi. Rentang tanggal memakai tanggal pendaftaran.',
            default => 'Kelas saat ini bukan histori kelas saat transaksi. Pembayaran dibatalkan tetap merupakan arsip, bukan pemasukan sah.',
        };
    }
}
