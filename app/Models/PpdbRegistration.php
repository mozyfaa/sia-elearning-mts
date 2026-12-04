<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\PpdbDocumentStatus;
use App\Enums\PpdbDocumentType;
use App\Enums\PpdbRegistrationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PpdbRegistration extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'registration_number',
        'academic_year_id',
        'ppdb_wave_id',
        'ppdb_track_id',
        'full_name',
        'nisn',
        'nik',
        'family_card_number',
        'gender',
        'birth_place',
        'birth_date',
        'address',
        'phone',
        'previous_school',
        'graduation_year',
        'report_average',
        'father_name',
        'father_job',
        'mother_name',
        'mother_job',
        'guardian_name',
        'guardian_phone',
        'status',
        'admin_note',
        'decided_by',
        'decided_at',
        'classroom_id',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'birth_date' => 'date',
            'report_average' => 'decimal:2',
            'status' => PpdbRegistrationStatus::class,
            'decided_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function wave(): BelongsTo
    {
        return $this->belongsTo(PpdbWave::class, 'ppdb_wave_id');
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(PpdbTrack::class, 'ppdb_track_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PpdbDocument::class);
    }

    public function examAssignments(): HasMany
    {
        return $this->hasMany(PpdbExamAssignment::class, 'ppdb_registration_id');
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * Get list of required document types for this registration
     */
    public function getRequiredDocumentTypes(): array
    {
        $types = [
            PpdbDocumentType::BIRTH_CERTIFICATE,
            PpdbDocumentType::FAMILY_CARD,
            PpdbDocumentType::DIPLOMA,
            PpdbDocumentType::PHOTO,
            PpdbDocumentType::REPORT_CARD,
        ];

        if ($this->track && $this->track->requires_kip) {
            $types[] = PpdbDocumentType::KIP;
        }

        return $types;
    }

    public function allMandatoryDocumentsUploaded(): bool
    {
        $requiredTypes = $this->getRequiredDocumentTypes();
        $uploadedTypes = $this->documents()->pluck('type')->map(fn ($t) => $t instanceof PpdbDocumentType ? $t->value : $t)->toArray();

        foreach ($requiredTypes as $req) {
            $val = $req instanceof PpdbDocumentType ? $req->value : $req;
            if (! in_array($val, $uploadedTypes)) {
                return false;
            }
        }

        return true;
    }

    public function allMandatoryDocumentsApproved(): bool
    {
        $requiredTypes = $this->getRequiredDocumentTypes();
        $documents = $this->documents->keyBy(fn ($doc) => $doc->type instanceof PpdbDocumentType ? $doc->type->value : $doc->type);

        foreach ($requiredTypes as $req) {
            $val = $req instanceof PpdbDocumentType ? $req->value : $req;
            if (! isset($documents[$val]) || $documents[$val]->status !== PpdbDocumentStatus::APPROVED) {
                return false;
            }
        }

        return true;
    }

    public function hasRejectedDocument(): bool
    {
        return $this->documents()->where('status', PpdbDocumentStatus::REJECTED)->exists();
    }
}
