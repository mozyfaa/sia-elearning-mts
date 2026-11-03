@props(['status', 'type' => 'ppdb', 'label' => null])
@php
    $value = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $enum = $status instanceof \BackedEnum ? $status : match ($type) {
        'ppdb' => \App\Enums\PpdbRegistrationStatus::tryFrom($value),
        'document', 'berkas' => \App\Enums\PpdbDocumentStatus::tryFrom($value),
        'spp' => \App\Enums\SppBillStatus::tryFrom($value),
        'student' => \App\Enums\StudentStatus::tryFrom($value),
        default => null,
    };
    $special = match (true) {
        $type === 'important' => ['badge-gold', 'Penting'],
        $type === 'spp' && $value === 'overdue' => ['badge-danger', 'Menunggak'],
        $type === 'payment' && $value === 'void' => ['badge-danger', 'Dibatalkan'],
        $type === 'payment' => ['badge-success', 'Berhasil'],
        $type === 'wave' => match ($value) { 'active' => ['badge-success', 'Aktif'], 'upcoming' => ['badge-info', 'Akan Datang'], default => ['badge-info', 'Selesai'] },
        default => null,
    };
    $badge = $special[0] ?? match ($value) {
        'accepted', 'approved', 'paid', 'active' => 'badge-success',
        'pending_documents', 'revision', 'unpaid' => 'badge-warning',
        'rejected', 'inactive' => 'badge-danger',
        default => 'badge-info',
    };
    $text = $label ?? ($enum && method_exists($enum, 'label') ? $enum->label() : ($special[1] ?? $value));
@endphp
<span {{ $attributes->class([$badge]) }}>{{ $text }}</span>
