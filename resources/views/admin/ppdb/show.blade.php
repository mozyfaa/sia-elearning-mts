<x-layouts.dashboard title="Verifikasi Pendaftar PPDB">
    <x-page-header
        title="Detail & Verifikasi Berkas Pendaftar"
        :breadcrumbs="['PPDB' => route('admin.ppdb.index'), 'Verifikasi' => null]"
    >
        <x-slot:actions>
            <a href="{{ route('admin.ppdb.index') }}" class="btn-ghost">
                <x-icon name="arrow-left" class="size-4" />
                <span>Kembali ke Daftar</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- KOLOM KIRI (2/3): BIODATA LENGKAP -->
        <div class="lg:col-span-2 space-y-6">
            <!-- 1. Biodata Pribadi -->
            <div class="card p-6 bg-white">
                <div class="flex items-center justify-between border-b border-line pb-3 mb-4">
                    <h3 class="font-bold text-base text-ink flex items-center gap-2">
                        <x-icon name="user" class="size-5 text-primary" />
                        <span>Data Pribadi Calon Siswa</span>
                    </h3>
                    <span class="text-xs text-muted">Akun: {{ $registration->user->email }}</span>
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-xs">
                    <div>
                        <dt class="text-muted">Nama Lengkap:</dt>
                        <dd class="font-bold text-ink text-sm mt-0.5">{{ $registration->full_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">NISN:</dt>
                        <dd class="font-semibold text-ink mt-0.5">{{ $registration->nisn }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">NIK (Kependudukan):</dt>
                        <dd class="font-semibold text-ink mt-0.5">{{ $registration->nik }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Nomor Kartu Keluarga:</dt>
                        <dd class="font-semibold text-ink mt-0.5">{{ $registration->family_card_number }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Jenis Kelamin:</dt>
                        <dd class="font-semibold text-ink mt-0.5">{{ $registration->gender === 'L' ? 'Laki-laki (Ikhwan)' : 'Perempuan (Akhwat)' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Tempat, Tanggal Lahir:</dt>
                        <dd class="font-semibold text-ink mt-0.5">{{ $registration->birth_place }}, {{ $registration->birth_date->format('d F Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Nomor Telepon / WhatsApp:</dt>
                        <dd class="font-semibold text-ink mt-0.5">{{ $registration->phone }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-muted">Alamat Tempat Tinggal:</dt>
                        <dd class="font-medium text-ink mt-0.5 leading-relaxed">{{ $registration->address }}</dd>
                    </div>
                </dl>
            </div>

            <!-- 2. Asal Sekolah -->
            <div class="card p-6 bg-white">
                <div class="border-b border-line pb-3 mb-4">
                    <h3 class="font-bold text-base text-ink flex items-center gap-2">
                        <x-icon name="academic-cap" class="size-5 text-primary" />
                        <span>Data Sekolah Asal</span>
                    </h3>
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-3 gap-x-6 gap-y-3 text-xs">
                    <div class="sm:col-span-2">
                        <dt class="text-muted">Nama Sekolah (SD/MI):</dt>
                        <dd class="font-bold text-ink text-sm mt-0.5">{{ $registration->previous_school }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Tahun Kelulusan:</dt>
                        <dd class="font-semibold text-ink mt-0.5">{{ $registration->graduation_year }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Rata-rata Rapor:</dt>
                        <dd class="font-bold text-primary text-sm mt-0.5">{{ $registration->report_average ?? '-' }}</dd>
                    </div>
                </dl>
            </div>

            <!-- 3. Data Orang Tua / Wali -->
            <div class="card p-6 bg-white">
                <div class="border-b border-line pb-3 mb-4">
                    <h3 class="font-bold text-base text-ink flex items-center gap-2">
                        <x-icon name="users" class="size-5 text-primary" />
                        <span>Data Orang Tua & Wali</span>
                    </h3>
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-xs">
                    <div>
                        <dt class="text-muted">Nama Ayah:</dt>
                        <dd class="font-semibold text-ink mt-0.5">{{ $registration->father_name }} ({{ $registration->father_job }})</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Nama Ibu:</dt>
                        <dd class="font-semibold text-ink mt-0.5">{{ $registration->mother_name }} ({{ $registration->mother_job }})</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Nama Wali:</dt>
                        <dd class="font-semibold text-ink mt-0.5">{{ $registration->guardian_name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Nomor Telepon Orang Tua / Wali:</dt>
                        <dd class="font-semibold text-ink mt-0.5">{{ $registration->guardian_phone }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <!-- KOLOM KANAN (1/3): STATUS, BERKAS & KEPUTUSAN -->
        <div class="space-y-6">
            <!-- Kartu Status PPDB -->
            <div class="card p-6 bg-white">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs text-muted">Status Seleksi:</span>
                    <x-status-badge :status="$registration->status" type="ppdb" />
                </div>
                <div class="space-y-2 text-xs">
                    <div class="flex items-center justify-between py-1 border-b border-line">
                        <span class="text-muted">Nomor Pendaftaran:</span>
                        <strong class="font-mono text-primary font-bold">{{ $registration->registration_number }}</strong>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-line">
                        <span class="text-muted">Gelombang:</span>
                        <strong class="text-ink">{{ $registration->wave->name }}</strong>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-line">
                        <span class="text-muted">Jalur:</span>
                        <strong class="text-ink">{{ $registration->track->name }}</strong>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-line">
                        <span class="text-muted">Sisa Kuota Jalur:</span>
                        <strong class="{{ $quotaRemaining > 0 ? 'text-primary' : 'text-danger' }}">
                            {{ $quotaRemaining }} Kursi Tersisa
                        </strong>
                    </div>
                </div>

                @if($registration->admin_note)
                    <div class="mt-4 p-3 rounded-lg bg-surface border border-line text-xs">
                        <span class="font-bold text-ink block mb-1">Catatan Verifikator:</span>
                        <p class="text-muted leading-relaxed">{{ $registration->admin_note }}</p>
                    </div>
                @endif
            </div>

            <!-- Kartu Verifikasi Dokumen Berkas -->
            <div class="card p-6 bg-white space-y-4">
                <h4 class="font-bold text-sm text-ink border-b border-line pb-2 flex items-center justify-between">
                    <span>Dokumen Berkas Calon Siswa</span>
                    <span class="text-xs font-normal text-muted">{{ $registration->documents->count() }} Terunggah</span>
                </h4>

                <div class="space-y-3">
                    @forelse($registration->documents as $doc)
                        <div class="p-3 rounded-xl border border-line bg-surface text-xs space-y-2" x-data="{ rejectOpen: false }">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-ink">{{ $doc->type->label() }}</span>
                                <x-status-badge :status="$doc->status" type="document" />
                            </div>

                            <div class="flex items-center justify-between gap-2 pt-1">
                                <a href="{{ route('siswa.ppdb.view-document', $doc) }}" target="_blank" class="btn-outline py-1 px-2 text-[11px] font-bold">
                                    <x-icon name="eye" class="size-3" />
                                    <span>Lihat Berkas</span>
                                </a>

                                @if($registration->status !== \App\Enums\PpdbRegistrationStatus::ACCEPTED)
                                    <div class="flex items-center gap-1">
                                        @if($doc->status !== \App\Enums\PpdbDocumentStatus::APPROVED)
                                            <form method="POST" action="{{ route('admin.ppdb.verify-document', $doc) }}">
                                                @csrf
                                                <input type="hidden" name="status" value="approved">
                                                <button type="submit" class="btn-primary py-1 px-2 text-[11px]">
                                                    Setujui
                                                </button>
                                            </form>
                                        @endif

                                        @if($doc->status !== \App\Enums\PpdbDocumentStatus::REJECTED)
                                            <button type="button" @click="rejectOpen = !rejectOpen" class="btn-ghost text-danger hover:bg-danger-soft py-1 px-2 text-[11px]">
                                                Tolak
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <!-- Form Alasan Penolakan Berkas -->
                            <div x-show="rejectOpen" class="pt-2 border-t border-line" style="display: none;">
                                <form method="POST" action="{{ route('admin.ppdb.verify-document', $doc) }}" class="space-y-2">
                                    @csrf
                                    <input type="hidden" name="status" value="rejected">
                                    <input type="text" name="note" placeholder="Alasan penolakan (mis: scan buram)..." class="input text-xs py-1" required>
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" @click="rejectOpen = false" class="btn-ghost text-[10px] py-0.5 px-2">Batal</button>
                                        <button type="submit" class="btn-danger text-[10px] py-0.5 px-2">Kirim Penolakan</button>
                                    </div>
                                </form>
                            </div>

                            @if($doc->note)
                                <p class="text-[11px] text-danger italic">Catatan: {{ $doc->note }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-muted text-center py-4">Belum ada berkas yang diunggah oleh calon siswa.</p>
                    @endforelse
                </div>
            </div>

            <!-- Kartu Keputusan Seleksi -->
            @if($registration->status !== \App\Enums\PpdbRegistrationStatus::ACCEPTED)
                <div class="card p-6 bg-white space-y-4" x-data="{ acceptModal: false, rejectModal: false, revisionModal: false }">
                    <h4 class="font-bold text-sm text-ink border-b border-line pb-2">Keputusan Seleksi</h4>

                    <!-- 1. Tombol Terima & Jadikan Siswa (Membuka Modal Pilih Kelas) -->
                    <div>
                        <button
                            type="button"
                            @click="acceptModal = true"
                            {{ !$allApproved ? 'disabled' : '' }}
                            class="btn-primary btn-lg w-full text-center shadow-md justify-center"
                            title="{{ !$allApproved ? 'Semua berkas wajib harus disetujui terlebih dahulu' : '' }}"
                        >
                            <x-icon name="check-circle" class="size-5" />
                            <span>Terima & Jadikan Siswa</span>
                        </button>
                        @if(!$allApproved)
                            <p class="help text-[11px] text-center mt-1">
                                Tombol aktif otomatis setelah semua berkas wajib disetujui panitia.
                            </p>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-2">
                        <!-- 2. Minta Perbaikan -->
                        <button
                            type="button"
                            @click="revisionModal = true"
                            {{ !$hasRejected ? 'disabled' : '' }}
                            class="btn-outline text-xs py-2 w-full justify-center"
                            title="{{ !$hasRejected ? 'Tolak setidaknya satu berkas untuk meminta perbaikan' : '' }}"
                        >
                            <span>Minta Perbaikan</span>
                        </button>

                        <!-- 3. Tolak Pendaftaran -->
                        <button
                            type="button"
                            @click="rejectModal = true"
                            class="btn-danger text-xs py-2 w-full justify-center"
                        >
                            <span>Tolak Calon</span>
                        </button>
                    </div>

                    <!-- MODAL: TERIMA & JADIKAN SISWA -->
                    <div x-show="acceptModal" class="relative z-50" style="display: none;">
                        <div class="fixed inset-0 bg-ink/50 backdrop-blur-xs" @click="acceptModal = false"></div>
                        <div class="fixed inset-0 z-10 overflow-y-auto flex items-center justify-center p-4">
                            <div class="card max-w-md w-full p-6 bg-white shadow-xl" @click.stop>
                                <h3 class="font-bold text-lg text-ink mb-2">Terima Calon Santri</h3>
                                <p class="text-xs text-muted mb-4 leading-relaxed">
                                    Calon siswa <strong>{{ $registration->full_name }}</strong> akan resmi diterima, dibuatkan data Siswa dengan nomor NIS baru, dan tagihan SPP 12 bulan otomatis dibangkitkan.
                                </p>

                                <form method="POST" action="{{ route('admin.ppdb.accept', $registration) }}" class="space-y-4">
                                    @csrf
                                    <div>
                                        <label class="label text-xs">Pilih Penempatan Rombel / Kelas <span class="text-danger">*</span></label>
                                        <select name="classroom_id" class="input text-xs" required>
                                            <option value="">-- Pilih Kelas --</option>
                                            @foreach($classrooms as $cls)
                                                <option value="{{ $cls->id }}" {{ $cls->students_count >= $cls->capacity ? 'disabled' : '' }}>
                                                    Kelas {{ $cls->name }} (Terisi {{ $cls->students_count }}/{{ $cls->capacity }}) {{ $cls->students_count >= $cls->capacity ? '[PENUH]' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="p-3 rounded-lg bg-secondary text-xs text-primary-dark">
                                        <span class="block font-bold">Informasi Kuota:</span>
                                        <span>Kuota tersisa untuk jalur ini: <strong>{{ $quotaRemaining }} Kursi</strong>.</span>
                                    </div>

                                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-line">
                                        <button type="button" @click="acceptModal = false" class="btn-ghost text-xs">Batal</button>
                                        <button type="submit" class="btn-primary text-xs">Proses Penerimaan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- MODAL: PERBAIKAN BERKAS -->
                    <div x-show="revisionModal" class="relative z-50" style="display: none;">
                        <div class="fixed inset-0 bg-ink/50 backdrop-blur-xs" @click="revisionModal = false"></div>
                        <div class="fixed inset-0 z-10 overflow-y-auto flex items-center justify-center p-4">
                            <div class="card max-w-md w-full p-6 bg-white shadow-xl" @click.stop>
                                <h3 class="font-bold text-lg text-ink mb-2">Kirim Permintaan Perbaikan</h3>
                                <p class="text-xs text-muted mb-4">
                                    Status pendaftaran akan diubah menjadi <strong>Perlu Perbaikan</strong>. Calon santri dapat mengunggah ulang berkas yang ditolak.
                                </p>

                                <form method="POST" action="{{ route('admin.ppdb.request-revision', $registration) }}" class="space-y-4">
                                    @csrf
                                    <div>
                                        <label class="label text-xs">Catatan Instruksi untuk Calon Siswa</label>
                                        <textarea name="admin_note" rows="3" class="input text-xs" placeholder="Tulis instruksi perbaikan..." required></textarea>
                                    </div>

                                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-line">
                                        <button type="button" @click="revisionModal = false" class="btn-ghost text-xs">Batal</button>
                                        <button type="submit" class="btn-accent text-xs">Kirim Instruksi</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- MODAL: TOLAK PENDAFTARAN -->
                    <div x-show="rejectModal" class="relative z-50" style="display: none;">
                        <div class="fixed inset-0 bg-ink/50 backdrop-blur-xs" @click="rejectModal = false"></div>
                        <div class="fixed inset-0 z-10 overflow-y-auto flex items-center justify-center p-4">
                            <div class="card max-w-md w-full p-6 bg-white shadow-xl" @click.stop>
                                <h3 class="font-bold text-lg text-danger mb-2">Tolak Pendaftaran</h3>
                                <p class="text-xs text-muted mb-4">
                                    Pendaftaran calon santri akan berstatus <strong>Tidak Diterima</strong>. Tindakan ini akan tercatat dalam sistem.
                                </p>

                                <form method="POST" action="{{ route('admin.ppdb.reject', $registration) }}" class="space-y-4">
                                    @csrf
                                    <div>
                                        <label class="label text-xs">Alasan Penolakan (Opsional)</label>
                                        <textarea name="admin_note" rows="3" class="input text-xs" placeholder="Alasan tidak lulus seleksi..."></textarea>
                                    </div>

                                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-line">
                                        <button type="button" @click="rejectModal = false" class="btn-ghost text-xs">Batal</button>
                                        <button type="submit" class="btn-danger text-xs">Tolak Pendaftaran</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <!-- Sudah Diterima -->
                <div class="card p-6 bg-secondary border border-primary/30 text-center">
                    <x-icon name="check-circle" class="size-10 text-primary mx-auto mb-2" />
                    <h4 class="font-bold text-primary-dark text-base">Siswa Resmi Diterima</h4>
                    <p class="text-xs text-ink/80 mt-1">
                        Diterima oleh {{ $registration->decidedBy?->name ?? 'Admin' }} pada {{ $registration->decided_at?->format('d M Y') }}.
                    </p>
                    <div class="mt-4">
                        <a href="{{ route('admin.students.show', $registration->student) }}" class="btn-primary text-xs w-full justify-center">
                            <span>Buka Profil Siswa Aktif</span>
                            <x-icon name="arrow-right" class="size-4" />
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-layouts.dashboard>
