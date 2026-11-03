<x-layouts.dashboard title="Status PPDB & Berkas">
    <x-page-header
        title="Status Pendaftaran & Berkas PPDB"
        :breadcrumbs="['PPDB' => null, 'Status & Berkas' => null]"
    >
        <x-slot:actions>
            <a href="{{ route('siswa.ppdb.print-proof') }}" target="_blank" class="btn-outline">
                <x-icon name="printer" class="size-4" />
                <span>Cetak Bukti Pendaftaran</span>
            </a>
            @if(in_array($registration->status, [\App\Enums\PpdbRegistrationStatus::PENDING_DOCUMENTS, \App\Enums\PpdbRegistrationStatus::REVISION]))
                <a href="{{ route('siswa.ppdb.edit-biodata') }}" class="btn-ghost">
                    <x-icon name="pencil" class="size-4" />
                    <span>Ubah Biodata</span>
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <!-- STEPPER 4 LANGKAH -->
    @php
        $currentStep = 1;
        if ($registration->status === \App\Enums\PpdbRegistrationStatus::PENDING_DOCUMENTS) {
            $currentStep = 2;
        } elseif ($registration->status === \App\Enums\PpdbRegistrationStatus::WAITING_VERIFICATION || $registration->status === \App\Enums\PpdbRegistrationStatus::REVISION) {
            $currentStep = 3;
        } elseif ($registration->status === \App\Enums\PpdbRegistrationStatus::ACCEPTED || $registration->status === \App\Enums\PpdbRegistrationStatus::REJECTED) {
            $currentStep = 4;
        }
    @endphp
    <div class="card p-4 sm:p-6 mb-8">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-center">
            <div class="flex flex-col items-center">
                <div class="size-9 rounded-full flex items-center justify-center text-xs font-bold mb-1.5 {{ $currentStep >= 1 ? 'bg-primary text-white' : 'bg-slate-200 text-slate-600' }}">
                    1
                </div>
                <span class="text-xs font-bold text-ink">Isi Formulir</span>
                <span class="text-[10px] text-primary">Selesai</span>
            </div>

            <div class="flex flex-col items-center">
                <div class="size-9 rounded-full flex items-center justify-center text-xs font-bold mb-1.5 {{ $currentStep >= 2 ? ($allUploaded ? 'bg-primary text-white' : 'bg-accent text-white') : 'bg-slate-200 text-slate-600' }}">
                    2
                </div>
                <span class="text-xs font-bold text-ink">Unggah Berkas</span>
                <span class="text-[10px] text-muted">{{ $uploadedCount }} / {{ $totalRequired }} Dokumen</span>
            </div>

            <div class="flex flex-col items-center">
                <div class="size-9 rounded-full flex items-center justify-center text-xs font-bold mb-1.5 {{ $currentStep >= 3 ? 'bg-primary text-white' : 'bg-slate-200 text-slate-600' }}">
                    3
                </div>
                <span class="text-xs font-bold text-ink">Verifikasi Panitia</span>
                <span class="text-[10px] text-muted">
                    @if($registration->status === \App\Enums\PpdbRegistrationStatus::WAITING_VERIFICATION)
                        Sedang Ditinjau
                    @elseif($registration->status === \App\Enums\PpdbRegistrationStatus::REVISION)
                        Perlu Perbaikan
                    @else
                        {{ $currentStep > 3 ? 'Selesai' : 'Menunggu' }}
                    @endif
                </span>
            </div>

            <div class="flex flex-col items-center">
                <div class="size-9 rounded-full flex items-center justify-center text-xs font-bold mb-1.5 {{ $currentStep == 4 ? ($registration->status === \App\Enums\PpdbRegistrationStatus::ACCEPTED ? 'bg-primary text-white' : 'bg-danger text-white') : 'bg-slate-200 text-slate-600' }}">
                    4
                </div>
                <span class="text-xs font-bold text-ink">Keputusan Kelulusan</span>
                <span class="text-[10px] text-muted">
                    @if($registration->status === \App\Enums\PpdbRegistrationStatus::ACCEPTED)
                        Diterima
                    @elseif($registration->status === \App\Enums\PpdbRegistrationStatus::REJECTED)
                        Tidak Diterima
                    @else
                        Belum Diumumkan
                    @endif
                </span>
            </div>
        </div>
    </div>

    <!-- STATUS HIGHLIGHT BANNER -->
    @if($registration->status === \App\Enums\PpdbRegistrationStatus::ACCEPTED)
        <div class="card bg-secondary border-primary/30 p-6 md:p-8 mb-8">
            <div class="flex items-start gap-4">
                <div class="size-12 rounded-2xl bg-primary text-white flex items-center justify-center shrink-0">
                    <x-icon name="check" class="size-6" />
                </div>
                <div>
                    <span class="badge badge-success mb-2">Selamat! Anda Resmi Diterima</span>
                    <h3 class="text-xl md:text-2xl font-extrabold text-primary-dark">
                        Alhamdulillah, Anda Dinyatakan Lulus Seleksi PPDB
                    </h3>
                    <p class="text-sm text-ink/80 mt-2 leading-relaxed">
                        Selamat kepada <strong>{{ $registration->full_name }}</strong>! Anda telah diterima sebagai santri baru {{ $registration->academicYear->name }} pada <strong>Kelas {{ $registration->classroom?->name ?? 'VII' }}</strong>.
                    </p>
                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <a href="{{ route('siswa.ppdb.print-proof') }}" target="_blank" class="btn-primary">
                            <x-icon name="printer" class="size-4" />
                            <span>Unduh Bukti Diterima (PDF)</span>
                        </a>
                        <a href="{{ route('siswa.spp.index') }}" class="btn-outline">
                            <x-icon name="banknote" class="size-4" />
                            <span>Lihat Jadwal Tagihan SPP</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @elseif($registration->status === \App\Enums\PpdbRegistrationStatus::REJECTED)
        <div class="card bg-danger-soft border-danger/30 p-6 md:p-8 mb-8">
            <div class="flex items-start gap-4">
                <div class="size-12 rounded-2xl bg-danger text-white flex items-center justify-center shrink-0">
                    <x-icon name="x-mark" class="size-6" />
                </div>
                <div>
                    <span class="badge badge-danger mb-2">Tidak Diterima</span>
                    <h3 class="text-xl font-bold text-danger">
                        Mohon Maaf, Anda Belum Lulus Seleksi PPDB Tahun Ini
                    </h3>
                    <p class="text-sm text-ink/80 mt-2">
                        {{ $registration->admin_note ?? 'Terima kasih telah mendaftar di MTs SA Raudhotut Tholibin Kembaran. Tetap semangat dalam menuntut ilmu di masa mendatang.' }}
                    </p>
                </div>
            </div>
        </div>
    @elseif($registration->status === \App\Enums\PpdbRegistrationStatus::REVISION)
        <div class="card bg-warning-soft border-accent/40 p-6 mb-8">
            <div class="flex items-start gap-4">
                <div class="size-11 rounded-2xl bg-accent text-white flex items-center justify-center shrink-0">
                    <x-icon name="exclamation-triangle" class="size-6" />
                </div>
                <div>
                    <span class="badge badge-warning mb-1">Perlu Perbaikan Berkas</span>
                    <h3 class="text-lg font-bold text-ink">Catatan Perbaikan dari Panitia PPDB</h3>
                    <p class="text-sm text-ink/80 mt-1">
                        {{ $registration->admin_note ?? 'Mohon perbaiki dan unggah ulang berkas yang ditolak panitia di bawah ini, kemudian kirimkan kembali verifikasi.' }}
                    </p>
                </div>
            </div>
        </div>
    @elseif($registration->status === \App\Enums\PpdbRegistrationStatus::WAITING_VERIFICATION)
        <div class="card-highlight p-6 mb-8">
            <div class="flex items-start gap-4">
                <div class="size-11 rounded-2xl bg-primary text-white flex items-center justify-center shrink-0">
                    <x-icon name="clock" class="size-6" />
                </div>
                <div>
                    <span class="badge badge-info mb-1">Berkas Dalam Antrean Verifikasi</span>
                    <h3 class="text-lg font-bold text-ink">Menunggu Pemeriksaan Panitia</h3>
                    <p class="text-sm text-muted mt-1">
                        Berkas Anda telah terkirim pada {{ $registration->submitted_at?->format('d M Y H:i') }}. Panitia PPDB sedang meninjau dokumen Anda. Pantau halaman ini secara berkala.
                    </p>
                </div>
            </div>
        </div>
    @else
        <div class="card bg-white p-6 mb-8 border-line">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <span class="badge badge-warning mb-1">Langkah 2: Lengkapi Berkas</span>
                    <h3 class="text-lg font-bold text-ink">Silakan Unggah Seluruh Berkas Wajib</h3>
                    <p class="text-xs text-muted mt-1">
                        Anda telah mengunggah <strong>{{ $uploadedCount }}</strong> dari <strong>{{ $totalRequired }}</strong> dokumen wajib.
                    </p>
                </div>

                @if($allUploaded)
                    <form method="POST" action="{{ route('siswa.ppdb.submit-verification') }}">
                        @csrf
                        <button type="submit" class="btn-primary btn-lg shadow-sm">
                            <x-icon name="check" class="size-5" />
                            <span>Kirim untuk Verifikasi</span>
                        </button>
                    </form>
                @else
                    <button type="button" disabled class="btn-ghost bg-slate-100 text-slate-400 cursor-not-allowed">
                        Kirim untuk Verifikasi
                    </button>
                @endif
            </div>
        </div>
    @endif

    <!-- GRID DOKUMEN BERKAS -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Kolom Kiri: Unggah Dokumen (2/3) -->
        <div class="lg:col-span-2 space-y-6">
            <div class="flex items-center justify-between border-b border-line pb-3">
                <h3 class="text-base font-bold text-ink">Kelengkapan Dokumen Persyaratan</h3>
                <span class="text-xs text-muted">Format: JPG, PNG, PDF (Maks. 2 MB)</span>
            </div>

            <div class="space-y-4">
                @foreach($requiredTypes as $reqType)
                    @php
                        $typeName = $reqType instanceof \App\Enums\PpdbDocumentType ? $reqType->value : $reqType;
                        $typeLabel = $reqType instanceof \App\Enums\PpdbDocumentType ? $reqType->label() : $typeName;
                        $doc = $documents[$typeName] ?? null;
                        $canUpload = in_array($registration->status, [\App\Enums\PpdbRegistrationStatus::PENDING_DOCUMENTS, \App\Enums\PpdbRegistrationStatus::REVISION]);
                    @endphp

                    <div class="card p-5 bg-white border border-line {{ $doc && $doc->status === \App\Enums\PpdbDocumentStatus::REJECTED ? 'border-danger/40 bg-danger-soft/20' : '' }}">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-3">
                            <div class="flex items-center gap-2">
                                <x-icon name="document-text" class="size-4 text-primary" />
                                <span class="font-bold text-sm text-ink">{{ $typeLabel }}</span>
                                <span class="text-danger text-xs">*</span>
                            </div>

                            @if($doc)
                                <x-status-badge :status="$doc->status" type="document" />
                            @else
                                <span class="badge badge-warning text-[10px]">Belum Diunggah</span>
                            @endif
                        </div>

                        <!-- Current File info & Actions -->
                        @if($doc)
                            <div class="flex items-center justify-between bg-surface rounded-lg p-2.5 mb-3 text-xs border border-line">
                                <div class="truncate flex items-center gap-2">
                                    <x-icon name="check-circle" class="size-4 text-primary shrink-0" />
                                    <span class="font-medium text-ink truncate">{{ $doc->original_name }}</span>
                                </div>
                                <a href="{{ route('siswa.ppdb.view-document', $doc) }}" target="_blank" class="btn-ghost text-xs text-primary font-bold py-1 px-2.5 shrink-0">
                                    Lihat Berkas
                                </a>
                            </div>
                        @endif

                        @if($doc && $doc->note)
                            <div class="p-2.5 rounded-lg bg-danger-soft text-danger text-xs flex items-start gap-2 mb-3">
                                <x-icon name="exclamation-triangle" class="size-4 shrink-0 mt-0.5" />
                                <div>
                                    <strong>Catatan Panitia:</strong> {{ $doc->note }}
                                </div>
                            </div>
                        @endif

                        <!-- Form Unggah / Ganti Berkas -->
                        @if($canUpload)
                            <form method="POST" action="{{ route('siswa.ppdb.upload-document') }}" enctype="multipart/form-data" class="flex items-center gap-2">
                                @csrf
                                <input type="hidden" name="type" value="{{ $typeName }}">

                                <label class="btn-outline cursor-pointer text-xs py-1.5 px-3">
                                    <x-icon name="arrow-up-tray" class="size-3.5" />
                                    <span>{{ $doc ? 'Ganti Berkas' : 'Unggah Berkas' }}</span>
                                    <input
                                        type="file"
                                        name="file"
                                        accept="{{ $typeName === 'photo' ? 'image/jpeg,image/png' : 'image/jpeg,image/png,application/pdf' }}"
                                        onchange="this.form.submit()"
                                        class="sr-only"
                                    >
                                </label>
                                <span class="text-[11px] text-muted">
                                    {{ $typeName === 'photo' ? 'Pas foto formal 3x4 (JPG/PNG)' : 'Scan berkas asli (JPG/PNG/PDF)' }}
                                </span>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>

            <!-- Tombol Kirim Verifikasi di Bawah Dokumen -->
            @if(in_array($registration->status, [\App\Enums\PpdbRegistrationStatus::PENDING_DOCUMENTS, \App\Enums\PpdbRegistrationStatus::REVISION]))
                <div class="card p-6 bg-secondary/50 border-primary/20 text-center">
                    <p class="text-xs text-muted mb-4">
                        Pastikan seluruh dokumen wajib telah Anda unggah dan dapat terbaca dengan jelas sebelum mengirim ke panitia.
                    </p>
                    <form method="POST" action="{{ route('siswa.ppdb.submit-verification') }}">
                        @csrf
                        <button
                            type="submit"
                            {{ !$allUploaded ? 'disabled' : '' }}
                            class="btn-primary btn-lg shadow-sm"
                        >
                            <x-icon name="check" class="size-5" />
                            <span>Kirim untuk Verifikasi Panitia</span>
                        </button>
                    </form>
                </div>
            @endif
        </div>

        <!-- Kolom Kanan: Rangkuman Biodata (1/3) -->
        <div class="space-y-6">
            <div class="card p-6 bg-white">
                <div class="flex items-center justify-between border-b border-line pb-3 mb-4">
                    <h3 class="font-bold text-base text-ink">Ringkasan Pendaftaran</h3>
                    <span class="badge badge-info">{{ $registration->track->name }}</span>
                </div>

                <div class="space-y-3 text-xs">
                    <div>
                        <span class="text-muted block">Nomor Pendaftaran:</span>
                        <strong class="text-sm text-primary font-bold">{{ $registration->registration_number }}</strong>
                    </div>

                    <div>
                        <span class="text-muted block">Nama Lengkap:</span>
                        <strong class="text-ink text-sm">{{ $registration->full_name }}</strong>
                    </div>

                    <div>
                        <span class="text-muted block">NISN / NIK:</span>
                        <span class="text-ink">{{ $registration->nisn }} / {{ $registration->nik }}</span>
                    </div>

                    <div>
                        <span class="text-muted block">Tempat, Tanggal Lahir:</span>
                        <span class="text-ink">{{ $registration->birth_place }}, {{ $registration->birth_date->format('d F Y') }}</span>
                    </div>

                    <div>
                        <span class="text-muted block">Asal Sekolah:</span>
                        <span class="text-ink">{{ $registration->previous_school }} (Lulus {{ $registration->graduation_year }})</span>
                    </div>

                    <div>
                        <span class="text-muted block">Nama Orang Tua / Wali:</span>
                        <span class="text-ink">{{ $registration->father_name }} & {{ $registration->mother_name }}</span>
                    </div>

                    <div>
                        <span class="text-muted block">Nomor Kontak:</span>
                        <span class="text-ink">{{ $registration->phone }}</span>
                    </div>
                </div>

                <div class="mt-6 pt-4 border-t border-line flex flex-col gap-2">
                    <a href="{{ route('siswa.ppdb.print-proof') }}" target="_blank" class="btn-outline w-full text-xs text-center">
                        <x-icon name="printer" class="size-4" />
                        <span>Cetak Bukti Pendaftaran (PDF)</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-layouts.dashboard>
