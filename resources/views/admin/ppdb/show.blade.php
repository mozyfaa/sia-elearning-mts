<x-layouts.dashboard title="Detail Pendaftar PPDB">
    <x-page-header title="Detail Pendaftar PPDB"><x-slot:actions><a href="{{ route('admin.ppdb.index') }}" class="btn-outline">Kembali ke Daftar</a></x-slot:actions></x-page-header>
    @include('admin.content.errors')
    <div class="grid items-start gap-6 lg:grid-cols-3">
        <div class="min-w-0 space-y-6 lg:col-span-2">
            <section class="card"><h2 class="mb-5 text-lg font-semibold">Biodata Calon Siswa</h2><dl class="grid gap-4 text-sm md:grid-cols-2">
                @foreach(['Nama Lengkap'=>$registration->full_name,'NISN'=>$registration->nisn,'NIK'=>$registration->nik,'Nomor KK'=>$registration->family_card_number,'Jenis Kelamin'=>$registration->gender->label(),'Tempat Lahir'=>$registration->birth_place,'Tanggal Lahir'=>$registration->birth_date->locale('id')->translatedFormat('j F Y'),'Alamat'=>$registration->address,'Telepon'=>$registration->phone,'Sekolah Asal'=>$registration->previous_school,'Tahun Lulus'=>$registration->graduation_year,'Rata-rata Rapor'=>$registration->report_average ?? 'Tidak diisi','Nama Ayah'=>$registration->father_name,'Pekerjaan Ayah'=>$registration->father_job,'Nama Ibu'=>$registration->mother_name,'Pekerjaan Ibu'=>$registration->mother_job,'Nama Wali'=>$registration->guardian_name ?? 'Tidak diisi','Telepon Wali'=>$registration->guardian_phone] as $label=>$value)<div class="min-w-0"><dt class="text-muted">{{ $label }}</dt><dd class="mt-1 whitespace-pre-line break-words font-medium">{{ $value }}</dd></div>@endforeach
            </dl></section>
            <section><h2 class="mb-5 text-lg font-semibold">Dokumen Pendaftaran</h2><div class="grid gap-4 md:grid-cols-2">@foreach(\App\Enums\PpdbDocumentType::cases() as $type) @include('admin.ppdb.document') @endforeach</div></section>
        </div>
        <aside class="min-w-0 space-y-6">
            <section class="card-highlight"><h2 class="mb-3 text-lg font-semibold">Status Pendaftaran</h2><p class="mb-3 break-all font-bold">{{ $registration->registration_number }}</p><x-status-badge :status="$registration->status" /><dl class="mt-5 space-y-3 text-sm">@foreach(['Tahun Ajaran'=>$registration->academicYear->name,'Gelombang'=>$registration->wave->name,'Jalur'=>$registration->track->name,'Dibuat'=>$registration->created_at?->locale('id')->translatedFormat('j F Y H:i'),'Dikirim'=>$registration->submitted_at?->locale('id')->translatedFormat('j F Y H:i') ?? 'Belum dikirim'] as $label=>$value)<div><dt class="text-muted">{{ $label }}</dt><dd class="font-medium">{{ $value }}</dd></div>@endforeach</dl></section>
            <section class="card"><h2 class="mb-4 text-lg font-semibold">Ringkasan Verifikasi</h2><p class="text-sm">{{ count($requiredTypes) }} dokumen wajib{{ $registration->track->requires_kip?' (termasuk KIP)':'' }}.</p><p class="mt-2 text-sm">{{ $registration->documents->filter(fn($doc)=>in_array($doc->type,$requiredTypes,true))->count() }} dokumen wajib diunggah.</p><dl class="mt-4 space-y-2 text-sm">@foreach(\App\Enums\PpdbDocumentStatus::cases() as $status)<div class="flex justify-between gap-3"><dt>{{ $status->label() }}</dt><dd class="font-semibold">{{ $registration->documents->filter(fn($doc)=>$doc->status===$status)->count() }}</dd></div>@endforeach</dl>
                @if($allApproved)<p class="mt-4 rounded-lg bg-secondary p-3 text-sm font-semibold text-primary">Semua berkas wajib telah disetujui.</p>@endif
                @if($registration->admin_note)<h3 class="mt-5 text-sm font-semibold">Catatan Panitia</h3><p class="mt-2 whitespace-pre-line break-words text-sm text-muted">{{ $registration->admin_note }}</p>@endif
            </section>
            @include('admin.ppdb.final-decision')
            @if($registration->status===\App\Enums\PpdbRegistrationStatus::WAITING_VERIFICATION)
                <section class="card"><h2 class="mb-4 text-lg font-semibold">Perbaikan Dokumen</h2><form id="request-revision" method="POST" action="{{ route('admin.ppdb.request-revision',$registration) }}" class="space-y-4" x-data="{submitting:false}" @submit="submitting=true">@csrf @method('PATCH')<x-form-field name="admin_note" label="Instruksi Tambahan (opsional)" type="textarea" maxlength="4000" rows="4" help="Catatan semua dokumen ditolak akan disertakan secara otomatis." /><button type="button" class="btn-outline w-full" @disabled(!$hasRejected) :disabled="submitting || @js(!$hasRejected)" @click="$dispatch('open-modal',{name:'request-revision',form:'request-revision'})">Minta Perbaikan</button></form><p class="help">Tersedia jika ada dokumen ditolak dengan catatan.</p></section>
            @else
                <p class="card text-sm text-muted">Verifikasi hanya dapat dilakukan ketika pendaftaran berstatus Menunggu Verifikasi.</p>
            @endif
        </aside>
    </div>
    <x-confirm-modal name="reject-document" title="Tolak Dokumen?" message="Berkas tetap tersimpan. Pastikan alasan penolakan jelas agar pendaftar dapat memperbaikinya." confirmText="Ya, Tolak Dokumen" />
    <x-confirm-modal name="request-revision" variant="primary" title="Minta Perbaikan?" message="Status pendaftaran menjadi Perlu Perbaikan. Pendaftar dapat mengganti dokumen ditolak dan mengirim ulang." confirmText="Ya, Minta Perbaikan" />
</x-layouts.dashboard>
