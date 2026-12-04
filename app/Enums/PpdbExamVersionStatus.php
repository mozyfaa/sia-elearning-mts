<?php

namespace App\Enums;

enum PpdbExamVersionStatus: string
{
    case DRAFT = 'draft';
    case PUBLISHED = 'published';
    case ARCHIVED = 'archived';
}
