<?php

namespace App\Models;

use App\Enums\SppBillStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SppBill extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'academic_year_id',
        'month',
        'year',
        'amount',
        'due_date',
        'status',
        'paid_at',
        'spp_payment_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => SppBillStatus::class,
            'month' => 'integer',
            'year' => 'integer',
            'amount' => 'integer',
            'due_date' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(SppPayment::class, 'spp_payment_id');
    }

    /**
     * Computed SPP Status: 'paid', 'overdue', 'unpaid'
     */
    protected function computedStatus(): Attribute
    {
        return Attribute::make(
            get: function () {
                if ($this->status === SppBillStatus::PAID) {
                    return 'paid';
                }

                if ($this->overdue) {
                    return 'overdue';
                }

                return 'unpaid';
            }
        );
    }

    /**
     * Indonesian status label
     */
    protected function statusLabel(): Attribute
    {
        return Attribute::make(
            get: function () {
                return match ($this->computed_status) {
                    'paid' => 'Lunas',
                    'overdue' => 'Menunggak',
                    default => 'Belum Lunas',
                };
            }
        );
    }

    /**
     * Badge CSS class according to design.md
     */
    protected function statusBadge(): Attribute
    {
        return Attribute::make(
            get: function () {
                return match ($this->computed_status) {
                    'paid' => 'badge-success',
                    'overdue' => 'badge-danger',
                    default => 'badge-warning',
                };
            }
        );
    }

    /**
     * Indonesian month name
     */
    protected function monthName(): Attribute
    {
        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        return Attribute::make(
            get: fn () => $months[$this->month] ?? "Bulan {$this->month}"
        );
    }

    protected function overdue(): Attribute
    {
        return Attribute::make(
            get: fn (): bool => $this->status === SppBillStatus::UNPAID
                && $this->due_date !== null
                && $this->due_date->lt(Carbon::today()),
        );
    }
}
