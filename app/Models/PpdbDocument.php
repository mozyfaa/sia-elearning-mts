<?php

namespace App\Models;

use App\Enums\PpdbDocumentStatus;
use App\Enums\PpdbDocumentType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PpdbDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'ppdb_registration_id',
        'type',
        'file_path',
        'original_name',
        'status',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'type' => PpdbDocumentType::class,
            'status' => PpdbDocumentStatus::class,
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(PpdbRegistration::class, 'ppdb_registration_id');
    }
}
