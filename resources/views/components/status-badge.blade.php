@props(['status', 'type' => 'ppdb', 'label' => null])

@php
    $statusValue = is_object($status) && enum_exists(get_class($status)) ? $status->value : (string) $status;

    $badgeClass = 'badge-info';
    $displayLabel = $label;

    if ($type === 'ppdb') {
        switch ($statusValue) {
            case 'pending_documents':
                $badgeClass = 'badge-warning';
                $displayLabel = $displayLabel ?? 'Berkas Belum Lengkap';
                break;
            case 'waiting_verification':
                $badgeClass = 'badge-info';
                $displayLabel = $displayLabel ?? 'Menunggu Verifikasi';
                break;
            case 'revision':
                $badgeClass = 'badge-warning';
                $displayLabel = $displayLabel ?? 'Perlu Perbaikan';
                break;
            case 'accepted':
                $badgeClass = 'badge-success';
                $displayLabel = $displayLabel ?? 'Diterima';
                break;
            case 'rejected':
                $badgeClass = 'badge-danger';
                $displayLabel = $displayLabel ?? 'Tidak Diterima';
                break;
        }
    } elseif ($type === 'document' || $type === 'berkas') {
        switch ($statusValue) {
            case 'pending':
                $badgeClass = 'badge-info';
                $displayLabel = $displayLabel ?? 'Menunggu';
                break;
            case 'approved':
                $badgeClass = 'badge-success';
                $displayLabel = $displayLabel ?? 'Disetujui';
                break;
            case 'rejected':
                $badgeClass = 'badge-danger';
                $displayLabel = $displayLabel ?? 'Ditolak';
                break;
        }
    } elseif ($type === 'spp') {
        switch ($statusValue) {
            case 'paid':
                $badgeClass = 'badge-success';
                $displayLabel = $displayLabel ?? 'Lunas';
                break;
            case 'overdue':
                $badgeClass = 'badge-danger';
                $displayLabel = $displayLabel ?? 'Menunggak';
                break;
            case 'unpaid':
            default:
                $badgeClass = 'badge-warning';
                $displayLabel = $displayLabel ?? 'Belum Lunas';
                break;
        }
    } elseif ($type === 'payment') {
        if ($statusValue === 'void') {
            $badgeClass = 'badge-danger';
            $displayLabel = $displayLabel ?? 'Dibatalkan (Void)';
        } else {
            $badgeClass = 'badge-success';
            $displayLabel = $displayLabel ?? 'Berhasil';
        }
    } elseif ($type === 'wave') {
        switch ($statusValue) {
            case 'active':
                $badgeClass = 'badge-success';
                $displayLabel = $displayLabel ?? 'Aktif';
                break;
            case 'upcoming':
                $badgeClass = 'badge-info';
                $displayLabel = $displayLabel ?? 'Akan Datang';
                break;
            case 'closed':
            default:
                $badgeClass = 'badge-info';
                $displayLabel = $displayLabel ?? 'Selesai';
                break;
        }
    } elseif ($type === 'important') {
        $badgeClass = 'badge-gold';
        $displayLabel = $displayLabel ?? 'Penting';
    }
@endphp

<span {{ $attributes->merge(['class' => $badgeClass]) }}>
    {{ $displayLabel ?? $statusValue }}
</span>
