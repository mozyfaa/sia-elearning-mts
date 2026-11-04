<x-layouts.dashboard title="Pendaftaran PPDB">
<x-page-header title="Dashboard Pendaftar PPDB" />
@if($registration->submitted_at && $registration->status !== \App\Enums\PpdbRegistrationStatus::PENDING_DOCUMENTS)<a class="btn-outline mb-5" href="{{ route('siswa.ppdb.proof') }}">Unduh Bukti Pendaftaran</a>@endif
@include('admin.content.errors')
@php
    $editable=in_array($registration->status,[\App\Enums\PpdbRegistrationStatus::PENDING_DOCUMENTS,\App\Enums\PpdbRegistrationStatus::REVISION],true);
    $step=match($registration->status){\App\Enums\PpdbRegistrationStatus::PENDING_DOCUMENTS,\App\Enums\PpdbRegistrationStatus::REVISION=>2,\App\Enums\PpdbRegistrationStatus::WAITING_VERIFICATION=>3,default=>4};
@endphp
<section class="card-highlight"><p class="text-sm text-primary">Assalamu'alaikum</p><h2 class="mt-2 text-xl font-bold">{{ $registration->full_name }}</h2><p class="my-3 font-semibold tabular-nums">{{ $registration->registration_number }}</p><x-status-badge :status="$registration->status" />
<p class="mt-4 text-sm text-muted">{{ match($registration->status){\App\Enums\PpdbRegistrationStatus::PENDING_DOCUMENTS=>'Lengkapi dokumen wajib, lalu kirim untuk verifikasi.',\App\Enums\PpdbRegistrationStatus::REVISION=>'Perbaiki biodata atau berkas ditolak sesuai catatan, lalu kirim ulang.',\App\Enums\PpdbRegistrationStatus::WAITING_VERIFICATION=>'Pendaftaran sedang diperiksa. Biodata dan berkas terkunci.',\App\Enums\PpdbRegistrationStatus::ACCEPTED=>'Pendaftaran Anda diterima. Informasi berikutnya akan disampaikan oleh madrasah.',\App\Enums\PpdbRegistrationStatus::REJECTED=>'Pendaftaran Anda belum diterima. Silakan baca catatan panitia.'} }}</p>
@if($registration->status===\App\Enums\PpdbRegistrationStatus::ACCEPTED && $registration->student)
<div class="mt-5 rounded-xl border border-primary/20 bg-white p-4"><h3 class="font-semibold text-primary">Selamat, Anda diterima sebagai siswa madrasah.</h3><dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2"><div><dt class="text-muted">NIS</dt><dd class="font-semibold">{{ $registration->student->nis }}</dd></div><div><dt class="text-muted">Kelas</dt><dd class="font-semibold">{{ $registration->student->classroom->name }}</dd></div></dl>@if($registration->student->status===\App\Enums\StudentStatus::ACTIVE)<a href="{{ route('siswa.spp.index') }}" class="btn-primary mt-4">Lihat Tagihan SPP</a>@endif</div>
@endif
@if($registration->admin_note)<p class="mt-4 whitespace-pre-line break-words text-sm">Catatan Panitia: {{ $registration->admin_note }}</p>@endif</section>
<ol class="my-6 grid grid-cols-2 gap-3 md:grid-cols-4">@foreach(['Isi Data','Unggah Berkas','Verifikasi','Hasil'] as $label)<li class="rounded-xl border border-line p-3 text-sm {{ $loop->iteration===$step ? 'bg-secondary font-semibold text-primary':'bg-white text-muted' }}" @if($loop->iteration===$step) aria-current="step" @endif>{{ $loop->iteration }}. {{ $label }}</li>@endforeach</ol>
<section class="card"><div class="mb-5 flex flex-wrap items-center justify-between gap-3"><h2 class="text-lg font-semibold">Biodata Pendaftaran</h2>@if($editable)<a href="{{ route('siswa.ppdb.edit-biodata') }}" class="btn-outline">Ubah Biodata</a>@endif</div>
<dl class="grid gap-4 text-sm md:grid-cols-2">@foreach(['Tahun Ajaran'=>$registration->academicYear->name,'Gelombang'=>$registration->wave->name,'Jalur'=>$registration->track->name,'NISN'=>$registration->nisn,'Jenis Kelamin'=>$registration->gender->label(),'Sekolah Asal'=>$registration->previous_school,'Alamat'=>$registration->address,'Telepon'=>$registration->phone] as $label=>$value)<div class="min-w-0"><dt class="text-muted">{{ $label }}</dt><dd class="mt-1 break-words font-medium">{{ $value }}</dd></div>@endforeach</dl></section>
<section class="mt-6"><h2 class="text-lg font-semibold">Dokumen Persyaratan</h2><p class="mb-5 mt-2 text-sm text-muted">{{ $uploadedCount }} dari {{ $totalRequired }} berkas wajib siap diajukan.</p><div class="grid gap-4 md:grid-cols-2">
@foreach(\App\Enums\PpdbDocumentType::cases() as $type)
    @php
        $document=$documents->get($type->value);
        $required=in_array($type,$requiredTypes,true);
        $canUpload=$editable && ($registration->status===\App\Enums\PpdbRegistrationStatus::PENDING_DOCUMENTS || !$document || $document->status===\App\Enums\PpdbDocumentStatus::REJECTED);
    @endphp
    <article class="card min-w-0"><div class="mb-3 flex flex-wrap items-center gap-2"><h3 class="font-semibold">{{ $type->label() }}</h3><span class="badge-info">{{ $required?'Wajib':'Opsional' }}</span></div>
    @if($document)<x-status-badge :status="$document->status" type="document" /><p class="mt-3 break-all text-sm text-muted">{{ $document->original_name }}</p>@if($document->note)<p class="mt-3 whitespace-pre-line text-sm text-danger">{{ $document->note }}</p>@endif<a href="{{ route('siswa.ppdb.view-document',$document) }}" class="btn-ghost mt-3">Unduh Berkas Tersimpan</a>@else<p class="text-sm text-muted">Belum ada berkas.</p>@endif
    @if($canUpload)<form method="POST" action="{{ route('siswa.ppdb.upload-document') }}" enctype="multipart/form-data" class="mt-4 space-y-3" x-data="{submitting:false}" @submit="submitting=true">@csrf<input type="hidden" name="type" value="{{ $type->value }}"><x-file-upload name="file" :id="'file-'.$type->value" :label="'Unggah '.$type->label()" :accept="$type===\App\Enums\PpdbDocumentType::PHOTO?'image/jpeg,image/png':'image/jpeg,image/png,application/pdf'" :formats="$type===\App\Enums\PpdbDocumentType::PHOTO?'JPG, PNG':'JPG, PNG, PDF'" required /><x-primary-button x-bind:disabled="submitting">{{ $document?'Ganti Berkas':'Unggah Berkas' }}</x-primary-button></form>@endif
    </article>
@endforeach
</div></section>
@if($editable)<form id="submit-verification" method="POST" action="{{ route('siswa.ppdb.submit-verification') }}" class="mt-6" x-data="{submitting:false}" @submit="submitting=true">@csrf<button type="button" class="btn-primary w-full sm:w-auto" @disabled(!$allUploaded) :disabled="submitting || @js(!$allUploaded)" @click="$dispatch('open-modal',{name:'send-verification',form:'submit-verification'})">Kirim untuk Verifikasi</button></form><x-confirm-modal name="send-verification" variant="primary" title="Kirim Pendaftaran?" message="Biodata dan berkas akan dikunci selama proses verifikasi." confirmText="Ya, Kirim" />@endif
</x-layouts.dashboard>
