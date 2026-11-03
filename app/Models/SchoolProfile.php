<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchoolProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'official_name',
        'npsn',
        'school_status',
        'founded_date',
        'logo',
        'address',
        'email',
        'phone',
        'service_hours',
        'social_links',
        'short_description',
        'welcome_message',
        'headmaster_name',
        'headmaster_photo',
        'history',
        'vision',
        'mission',
        'org_structure_image',
        'accreditation',
        'accreditation_sk',
        'treasurer_name',
        'ppdb_requirements',
        'ppdb_flow',
    ];

    protected function casts(): array
    {
        return [
            'social_links' => 'array',
            'founded_date' => 'date',
        ];
    }
}
