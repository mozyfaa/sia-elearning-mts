<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PpdbExamRequirement extends Model
{
    protected $fillable = ['academic_year_id', 'exam_version_id', 'ppdb_wave_id', 'ppdb_track_id', 'effective_from', 'is_enabled'];

    protected function casts(): array
    {
        return ['effective_from' => 'date', 'is_enabled' => 'boolean'];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(PpdbExamVersion::class, 'exam_version_id');
    }

    public function wave(): BelongsTo
    {
        return $this->belongsTo(PpdbWave::class, 'ppdb_wave_id');
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(PpdbTrack::class, 'ppdb_track_id');
    }
}
