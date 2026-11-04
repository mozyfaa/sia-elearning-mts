@php
    $waiting = $registration->status === \App\Enums\PpdbRegistrationStatus::WAITING_VERIFICATION;
    $canDecide = $waiting && $allApproved;
@endphp
<section id="final-decision" class="card space-y-4" x-data="{submitting:false}">
    <div class="flex items-start gap-3"><span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-secondary text-primary"><x-icon name="academic-cap" /></span><div><h2 class="text-lg font-semibold">Keputusan Akhir PPDB</h2><p class="mt-1 text-sm text-muted">{{ $registration->documents->filter(fn($doc)=>in_array($doc->type,$requiredTypes,true) && $doc->status===\App\Enums\PpdbDocumentStatus::APPROVED)->count() }} dari {{ count($requiredTypes) }} berkas wajib disetujui{{ $registration->track->requires_kip ? ', termasuk KIP' : '' }}.</p></div></div>
    @if($waiting)
        <p class="{{ $canDecide ? 'badge-success' : 'badge-warning' }}">{{ $canDecide ? 'Siap Diputuskan' : 'Menunggu Persetujuan Berkas' }}</p>
        <dl class="space-y-3 border-y border-line py-4 text-sm"><div><dt class="text-muted">Sisa Kuota Jalur</dt><dd class="mt-1 font-semibold">{{ $remainingQuota === null ? 'Kuota belum diatur' : $remainingQuota.' dari '.$quota->quota.' kursi' }}</dd></div><div><dt class="text-muted">Tarif SPP per Bulan</dt><dd class="mt-1 font-semibold">{{ $tariff ? 'Rp '.number_format($tariff->amount_per_month,0,',','.') : 'Tarif SPP belum diatur' }}</dd></div></dl>
        <p class="text-xs leading-relaxed text-muted">Kuota, kapasitas kelas, tarif dan berkas diperiksa kembali saat keputusan disimpan. Penerimaan membentuk NIS dan 12 tagihan SPP.</p>
        <div class="space-y-3">
            <button type="button" class="btn-primary min-h-12 w-full" @disabled(!$canDecide) :disabled="submitting || @js(!$canDecide)" @click="$dispatch('open-modal',{name:'accept-registration',form:'accept-registration-form'})"><span x-text="submitting ? 'Menyimpan…' : 'Terima & Jadikan Siswa'">Terima &amp; Jadikan Siswa</span></button>
            <button type="button" class="btn-danger w-full" @disabled(!$canDecide) :disabled="submitting || @js(!$canDecide)" @click="$dispatch('open-modal',{name:'reject-registration',form:'reject-registration-form'})">Tolak Pendaftar</button>
        </div>
        <x-confirm-modal name="accept-registration" title="Terima & Jadikan Siswa?" variant="primary" confirmText="Ya, Terima Pendaftar">
            <p class="mb-4 break-words"><strong>{{ $registration->full_name }}</strong><br>{{ $registration->registration_number }} · {{ $registration->academicYear->name }}</p>
            <form id="accept-registration-form" method="POST" action="{{ route('admin.ppdb.accept',$registration) }}" @submit="if(submitting){$event.preventDefault()}else{submitting=true}">
                @csrf
                <input type="hidden" name="version" value="{{ $decisionVersion }}">
                <label for="decision-classroom" class="label">Kelas Tujuan <span class="text-danger">*</span></label>
                <select id="decision-classroom" name="classroom_id" class="input w-full" aria-required="true">
                    <option value="">Pilih kelas tujuan</option>
                    @foreach($classrooms as $classroom)
                        <option value="{{ $classroom->id }}" @selected(old('classroom_id') == $classroom->id) @disabled($classroom->students_count >= $classroom->capacity)>{{ $classroom->name }} — sisa {{ max(0,$classroom->capacity-$classroom->students_count) }} dari {{ $classroom->capacity }} kursi</option>
                    @endforeach
                </select>
                @error('classroom_id')<p class="error-text">{{ $message }}</p>@enderror
                <p class="help">Kelas wajib dipilih dari tahun ajaran pendaftaran. Jumlah penghuni mencakup seluruh siswa yang tercatat di kelas.</p>
                @if($classrooms->isEmpty())<p class="error-text">Belum ada kelas pada tahun ajaran ini.</p>@endif
                <dl class="my-4 space-y-2 rounded-xl bg-secondary p-4"><div class="flex flex-wrap justify-between gap-2"><dt>Sisa kuota jalur</dt><dd class="font-semibold">{{ $remainingQuota ?? 'Belum diatur' }}</dd></div><div class="flex flex-wrap justify-between gap-2"><dt>12 tagihan SPP</dt><dd class="font-semibold">{{ $tariff ? 'Rp '.number_format($tariff->amount_per_month*12,0,',','.') : 'Tarif belum diatur' }}</dd></div></dl>
                <p>Keputusan ini mengaktifkan data siswa dan tidak dapat diulang melalui panel ini.</p>
            </form>
        </x-confirm-modal>
        <x-confirm-modal name="reject-registration" title="Tolak Pendaftar?" confirmText="Ya, Tolak Pendaftar">
            <p class="mb-4 break-words">{{ $registration->full_name }} akan berstatus Tidak Diterima. Akun dan berkas tetap tersimpan. Tidak ada siswa atau tagihan yang dibuat.</p>
            <form id="reject-registration-form" method="POST" action="{{ route('admin.ppdb.reject',$registration) }}" @submit="if(submitting){$event.preventDefault()}else{submitting=true}">
                @csrf @method('PATCH')
                <input type="hidden" name="version" value="{{ $decisionVersion }}">
                <x-form-field name="admin_note" id="rejection-note" label="Catatan Penolakan (opsional)" type="textarea" maxlength="4000" rows="4" help="Maksimal 4.000 karakter. Catatan dapat dibaca oleh pendaftar." />
            </form>
        </x-confirm-modal>
    @elseif(in_array($registration->status,[\App\Enums\PpdbRegistrationStatus::ACCEPTED,\App\Enums\PpdbRegistrationStatus::REJECTED],true))
        <x-status-badge :status="$registration->status" />
        <p class="text-sm text-muted">Diputuskan oleh {{ $registration->decidedBy?->name ?? 'Panitia' }} pada {{ $registration->decided_at?->locale('id')->translatedFormat('j F Y H:i') ?? 'waktu tidak tersedia' }}.</p>
        @if($registration->student)<dl class="space-y-2 text-sm"><div><dt class="text-muted">NIS</dt><dd class="font-semibold">{{ $registration->student->nis }}</dd></div><div><dt class="text-muted">Kelas</dt><dd class="font-semibold">{{ $registration->student->classroom->name }}</dd></div></dl>@endif
        <p class="text-xs text-muted">Keputusan akhir sudah tersimpan. Aksi keputusan ulang dinonaktifkan.</p>
    @else
        <p class="text-sm text-muted">Pendaftaran harus dikirim untuk verifikasi dan seluruh berkas wajib disetujui sebelum keputusan akhir.</p>
    @endif
</section>
