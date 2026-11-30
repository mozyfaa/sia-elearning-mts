@php
    $file=$documents->get($type->value);
    $required=in_array($type,$requiredTypes,true);
    $canReview=$registration->status===\App\Enums\PpdbRegistrationStatus::WAITING_VERIFICATION && $file?->status===\App\Enums\PpdbDocumentStatus::PENDING;
@endphp
<article class="card min-w-0">
    <div class="mb-3 flex flex-wrap items-center gap-2"><h3 class="font-semibold">{{ $type->label() }}</h3><span class="badge-info">{{ $required?'Wajib':'Opsional' }}</span></div>
    @if($file)
        <x-status-badge :status="$file->status" type="document" />
        <p class="mt-3 break-all text-sm text-muted">{{ $file->original_name }}</p>
        @if($file->note)<p class="mt-3 whitespace-pre-line break-words text-sm text-danger">Catatan: {{ $file->note }}</p>@endif
        <div class="mt-4 flex flex-wrap gap-2"><a href="{{ route('admin.ppdb.preview-document',[$registration,$file]) }}" target="_blank" rel="noopener" class="btn-outline">Lihat Dokumen</a><a data-no-page-loader href="{{ route('admin.ppdb.preview-document',[$registration,$file,'download'=>1]) }}" class="btn-ghost">Unduh</a></div>
        @if($canReview)
            <form method="POST" action="{{ route('admin.ppdb.approve-document',[$registration,$file]) }}" class="mt-4" x-data="{submitting:false}" @submit="submitting=true">@csrf @method('PATCH')<input type="hidden" name="version" value="{{ \App\Services\PpdbDocumentReview::version($file) }}"><x-primary-button x-bind:disabled="submitting">Setujui Dokumen</x-primary-button></form>
            <form id="reject-document-{{ $file->id }}" method="POST" action="{{ route('admin.ppdb.reject-document',[$registration,$file]) }}" class="mt-4 space-y-3" x-data="{submitting:false}" @submit="submitting=true">@csrf @method('PATCH')<input type="hidden" name="version" value="{{ \App\Services\PpdbDocumentReview::version($file) }}"><x-form-field :name="'note'" :id="'note-'.$file->id" label="Alasan Penolakan" type="textarea" required maxlength="500" rows="3" help="Wajib diisi, maksimal 500 karakter." /><button type="button" class="btn-danger" :disabled="submitting" @click="$dispatch('open-modal',{name:'reject-document',form:'reject-document-{{ $file->id }}'})">Tolak Dokumen</button></form>
        @elseif($registration->status===\App\Enums\PpdbRegistrationStatus::WAITING_VERIFICATION)
            <p class="mt-4 text-xs text-muted">Dokumen sudah diperiksa. Keputusan berkas tidak ditimpa melalui halaman ini.</p>
        @endif
    @else
        <p class="text-sm text-muted">Berkas belum diunggah oleh pendaftar.</p>
    @endif
</article>
