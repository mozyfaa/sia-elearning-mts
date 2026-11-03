<?php

namespace App\Enums;

enum PpdbDocumentType: string
{
    case BIRTH_CERTIFICATE = 'birth_certificate';
    case FAMILY_CARD = 'family_card';
    case DIPLOMA = 'diploma';
    case PHOTO = 'photo';
    case KIP = 'kip';
    case REPORT_CARD = 'report_card';

    public function label(): string
    {
        return match ($this) {
            self::BIRTH_CERTIFICATE => 'Akta Kelahiran',
            self::FAMILY_CARD => 'Kartu Keluarga',
            self::DIPLOMA => 'Ijazah / SKL',
            self::PHOTO => 'Pas Foto (3x4)',
            self::KIP => 'Kartu Indonesia Pintar (KIP)',
            self::REPORT_CARD => 'Buku Rapor',
        };
    }

    public function isMandatory(bool $requiresKip = false): bool
    {
        if ($this === self::KIP) {
            return $requiresKip;
        }

        return true;
    }
}
