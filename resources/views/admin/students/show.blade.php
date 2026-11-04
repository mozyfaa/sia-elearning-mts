<x-layouts.dashboard title="Detail Santri - {{ $student->full_name }}">
    <x-page-header
        title="Detail Data Santri"
        :breadcrumbs="['Kesiswaan' => null, 'Data Santri' => route('admin.students.index'), $student->full_name => null]"
    >
        <x-slot:actions>
            <a href="{{ route('admin.students.index') }}" class="btn-outline">
                <x-icon name="arrow-left" class="size-4" />
                <span>Kembali</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    @include('admin.content.errors')
    <!-- Header Profil Santri -->
    <div class="card mb-6">
        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                @if($student->user && $student->user->avatar && file_exists(public_path('storage/' . $student->user->avatar)))
                    <img src="{{ asset('storage/' . $student->user->avatar) }}" alt="" class="size-16 rounded-full object-cover border-2 border-primary/20">
                @else
                    <div class="size-16 rounded-full bg-primary/10 text-primary font-bold flex items-center justify-center text-xl">
                        {{ substr($student->full_name, 0, 2) }}
                    </div>
                @endif
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-xl font-bold text-ink">{{ $student->full_name }}</h2>
                        @if($student->isActive())
                            <span class="badge badge-success">Aktif</span>
                        @else
                            <span class="badge badge-info">Tidak Aktif</span>
                        @endif
                    </div>
                    <p class="text-xs text-muted mt-1">
                        NIS: <span class="font-mono font-bold text-ink">{{ $student->nis }}</span> &bull;
                        NISN: <span class="font-mono">{{ $student->nisn ?? '-' }}</span> &bull;
                        Kelas: <span class="font-bold text-primary">{{ $student->classroom->name ?? '-' }}</span>
                        @if($student->classroom && $student->classroom->homeroomTeacher)
                            (Wali: {{ $student->classroom->homeroomTeacher->name }})
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <!-- Toggle Status Modal/Form -->
                <form method="POST" action="{{ route('admin.students.update-status', $student) }}" id="student-status">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="original_status" value="{{ $student->status->value }}">
                    @if($student->isActive())
                        <input type="hidden" name="status" value="inactive">
                        <button type="button" @click="$dispatch('open-modal',{name:'change-status',form:'student-status'})" class="btn-ghost text-xs text-danger hover:bg-danger-soft">
                            <x-icon name="user-x" class="size-4" />
                            <span>Nonaktifkan Santri</span>
                        </button>
                    @else
                        <input type="hidden" name="status" value="active">
                        <button type="button" @click="$dispatch('open-modal',{name:'change-status',form:'student-status'})" class="btn-outline text-xs text-primary">
                            <x-icon name="check-circle" class="size-4" />
                            <span>Aktifkan Santri</span>
                        </button>
                    @endif
                </form>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Kolom Kiri: Biodata Lengkap (2 cols) -->
        <div class="lg:col-span-2 min-w-0 space-y-6">
            <!-- Biodata Pribadi -->
            <div class="card">
                <h3 class="text-base font-bold text-ink mb-4 pb-2 border-b border-line flex items-center gap-2">
                    <x-icon name="user" class="size-4 text-primary" />
                    <span>Data Pribadi Santri</span>
                </h3>
                <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-3 text-xs">
                    <div>
                        <dt class="text-muted">Nama Lengkap</dt>
                        <dd class="font-semibold text-ink mt-0.5">{{ $student->full_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Jenis Kelamin</dt>
                        <dd class="font-semibold text-ink mt-0.5">{{ $student->gender->label() }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Tempat, Tanggal Lahir</dt>
                        <dd class="font-semibold text-ink mt-0.5">
                            {{ $student->birth_place }}, {{ $student->birth_date ? $student->birth_date->translatedFormat('d F Y') : '-' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted">Tahun Masuk</dt>
                        <dd class="font-semibold text-ink mt-0.5">{{ $student->entryAcademicYear->name ?? '-' }}</dd>
                    </div>
                    <div class="md:col-span-2">
                        <dt class="text-muted">Alamat Tempat Tinggal</dt>
                        <dd class="font-semibold text-ink mt-0.5">{{ $student->address ?? '-' }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Data Orang Tua / Wali -->
            <div class="card">
                <h3 class="text-base font-bold text-ink mb-4 pb-2 border-b border-line flex items-center gap-2">
                    <x-icon name="users" class="size-4 text-primary" />
                    <span>Data Orang Tua / Wali</span>
                </h3>
                <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-3 text-xs">
                    <div>
                        <dt class="text-muted">Nama Ayah</dt><dd>{{ $student->father_name }}</dd>
                        <dt class="text-muted">Nama Ibu</dt><dd>{{ $student->mother_name }}</dd>
                        <dt class="text-muted">Nama Wali</dt>
                        <dd class="font-semibold text-ink mt-0.5">{{ $student->guardian_name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Telepon Wali</dt>
                        <dd class="font-semibold text-ink mt-0.5 font-mono">
                            @if($student->guardian_phone)
                                <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^\d]/', '', $student->guardian_phone)) }}" target="_blank" class="text-primary hover:underline">
                                    {{ $student->guardian_phone }}
                                </a>
                            @else
                                -
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>

            <!-- Riwayat Tagihan SPP (12 Bulan) -->
            <div class="card">
                <h3 class="text-base font-bold text-ink mb-4 pb-2 border-b border-line flex items-center justify-between">
                    <span class="flex items-center gap-2">
                        <x-icon name="credit-card" class="size-4 text-primary" />
                        <span>Status Tagihan SPP Bulanan</span>
                    </span>
                    <span class="text-xs font-normal text-muted">
                        Seluruh tahun ajaran
                    </span>
                </h3>

                @if($student->sppBills->isEmpty())
                    <p class="text-xs text-muted italic">Belum ada tagihan SPP yang di-generate untuk santri ini.</p>
                @else
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                        @foreach($student->sppBills as $bill)
                            <div class="border rounded-lg p-3 text-xs transition-all {{ $bill->status === \App\Enums\SppBillStatus::PAID ? 'bg-emerald-50/50 border-emerald-200' : 'bg-surface border-line' }}">
                                <div class="font-bold text-ink">{{ $bill->month_name }} {{ $bill->year }} · {{ $bill->academicYear->name }}</div>
                                <div class="text-[11px] text-muted mt-0.5">Rp {{ number_format($bill->amount, 0, ',', '.') }}</div>
                                <div class="mt-2">
                                    <span class="{{ $bill->status_badge }}">{{ $bill->status_label }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Riwayat Transaksi Pembayaran SPP -->
            @if($student->payments->isNotEmpty())
                <div class="card">
                    <h3 class="text-base font-bold text-ink mb-4 pb-2 border-b border-line flex items-center gap-2">
                        <x-icon name="file-text" class="size-4 text-primary" />
                        <span>Riwayat Pembayaran & Kwitansi</span>
                    </h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-surface-alt text-muted uppercase border-b border-line">
                                <tr>
                                    <th class="py-2 px-3">No. Kwitansi</th>
                                    <th class="py-2 px-3">Tanggal</th>
                                    <th class="py-2 px-3">Jumlah</th>
                                    <th class="py-2 px-3">Metode</th>
                                    <th class="py-2 px-3">Penerima</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach($student->payments as $payment)
                                    <tr>
                                        <td class="py-2 px-3 font-mono font-bold text-primary">{{ $payment->receipt_number }} @if($payment->isVoided())<span class="badge-danger">Dibatalkan</span>@endif</td>
                                        <td class="py-2 px-3">{{ $payment->paid_at ? $payment->paid_at->format('d/m/Y') : '-' }}</td>
                                        <td class="py-2 px-3 font-semibold text-ink">Rp {{ number_format($payment->total_amount, 0, ',', '.') }}</td>
                                        <td class="py-2 px-3 uppercase text-[10px] font-bold">{{ $payment->method->label() }}</td>
                                        <td class="py-2 px-3 text-muted">{{ $payment->receiver->name ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <p class="card text-sm text-muted">Belum ada riwayat pembayaran.</p>
            @endif
        </div>

        <!-- Kolom Kanan: Pindah Kelas & Asal PPDB (1 col) -->
        <div class="space-y-6">
            <!-- Pindah Kelas -->
            <div class="card">
                <h3 class="text-sm font-bold text-ink mb-3 flex items-center gap-2">
                    <x-icon name="arrow-right-left" class="size-4 text-primary" />
                    <span>Pindahkan Rombel / Kelas</span>
                </h3>
                <p class="text-xs text-muted mb-4">
                    Pindahkan santri ke rombongan belajar lain pada tahun ajaran yang sama. Kapasitas kelas akan diperiksa secara otomatis.
                </p>

                <form method="POST" action="{{ route('admin.students.transfer-classroom', $student) }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="original_classroom_id" value="{{ $student->classroom_id }}">
                    <div>
                        <label for="classroom_id" class="label text-xs">Pilih Kelas Baru</label>
                        <select id="classroom_id" name="classroom_id" class="input text-xs" required>
                            @foreach($availableClassrooms as $cls)
                                <option value="{{ $cls->id }}" {{ old('classroom_id', $student->classroom_id) == $cls->id ? 'selected' : '' }}>
                                    Kelas {{ $cls->name }} ({{ $cls->students_count }}/{{ $cls->capacity }} Santri)
                                    @if($cls->id == $student->classroom_id) - Kelas Saat Ini @endif
                                </option>
                            @endforeach
                        </select>
                        @error('classroom_id')<p class="error-text">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="btn-primary w-full text-xs justify-center">
                        <x-icon name="check" class="size-4" />
                        <span>Simpan Pemindahan Kelas</span>
                    </button>
                </form>
            </div>

            <!-- Asal Pendaftaran PPDB -->
            @if($student->registration)
                <div class="card">
                    <h3 class="text-sm font-bold text-ink mb-3 flex items-center gap-2">
                        <x-icon name="clipboard-check" class="size-4 text-primary" />
                        <span>Data Pendaftaran PPDB</span>
                    </h3>
                    <dl class="space-y-2 text-xs">
                        <div>
                            <dt class="text-muted">Nomor Registrasi</dt>
                            <dd class="font-mono font-bold text-ink mt-0.5">{{ $student->registration->registration_number }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted">Gelombang & Jalur</dt>
                            <dd class="font-semibold text-ink mt-0.5">
                                {{ $student->registration->wave->name ?? '-' }} &bull;
                                {{ $student->registration->track->name ?? '-' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-muted">Asal Sekolah</dt>
                            <dd class="font-semibold text-ink mt-0.5">{{ $student->registration->previous_school ?? '-' }}</dd>
                        </div>
                    </dl>
                    <div class="mt-4 pt-3 border-t border-line">
                        <a href="{{ route('admin.ppdb.show', $student->registration) }}" class="btn-outline w-full text-xs justify-center">
                            <x-icon name="eye" class="size-3.5" />
                            <span>Lihat Berkas PPDB</span>
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>
    <x-confirm-modal name="change-status" title="Ubah status siswa?" message="Perubahan berlaku pada status akademik siswa dan akses menu SPP." confirmText="Ya, Ubah Status" />
</x-layouts.dashboard>
