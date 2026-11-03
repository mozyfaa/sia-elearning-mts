<?php

namespace App\Enums;

enum PpdbRegistrationStatus: string
{
    case PENDING_DOCUMENTS = 'pending_documents';
    case WAITING_VERIFICATION = 'waiting_verification';
    case REVISION = 'revision';
    case ACCEPTED = 'accepted';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::PENDING_DOCUMENTS => 'Berkas Belum Lengkap',
            self::WAITING_VERIFICATION => 'Menunggu Verifikasi',
            self::REVISION => 'Perlu Perbaikan',
            self::ACCEPTED => 'Diterima',
            self::REJECTED => 'Tidak Diterima',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PENDING_DOCUMENTS => 'badge-warning',
            self::WAITING_VERIFICATION => 'badge-info',
            self::REVISION => 'badge-warning',
            self::ACCEPTED => 'badge-success',
            self::REJECTED => 'badge-danger',
        };
    }
}
