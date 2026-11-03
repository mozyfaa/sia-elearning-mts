<x-layouts.dashboard title="Profil Santri">
    <x-page-header
        title="Profil Data Santri"
        :breadcrumbs="['Santri' => null, 'Profil' => null]"
    />

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Kolom Kiri: Kartu Identitas -->
        <div class="card text-center p-6 flex flex-col items-center">
            @if($user->avatar && file_exists(public_path('storage/' . $user->avatar)))
                <img src="{{ asset('storage/' . $user->avatar) }}" alt="" class="size-24 rounded-full object-cover border-4 border-primary/20 shadow-sm">
            @else
                <div class="size-24 rounded-full bg-primary/10 text-primary font-bold flex items-center justify-center text-3xl mb-3 shadow-inner">
                    {{ substr($student->full_name, 0, 2) }}
                </div>
            @endif

            <h3 class="text-lg font-bold text-ink mt-2">{{ $student->full_name }}</h3>
            <p class="text-xs text-muted font-mono mt-0.5">NIS: {{ $student->nis }} &bull; NISN: {{ $student->nisn ?? '-' }}</p>

            <div class="mt-4 flex flex-wrap gap-2 justify-center">
                <span class="badge badge-info">Kelas {{ $student->classroom->name ?? '-' }}</span>
                <span class="badge badge-success">Santri Aktif</span>
            </div>

            <div class="w-full mt-6 pt-4 border-t border-line text-xs text-left space-y-2">
                <div class="flex justify-between">
                    <span class="text-muted">Tahun Masuk:</span>
                    <strong class="text-ink">{{ $student->entryAcademicYear->name ?? '-' }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-muted">Wali Kelas:</span>
                    <strong class="text-ink">{{ $student->classroom->homeroomTeacher->user->name ?? '-' }}</strong>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Detail Biodata & Orang Tua -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Biodata Diri -->
            <div class="card">
                <h4 class="font-bold text-sm text-ink mb-4 pb-2 border-b border-line flex items-center gap-2">
                    <x-icon name="user" class="size-4 text-primary" />
                    <span>Data Diri Santri</span>
                </h4>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <dt class="text-muted">Nama Lengkap</dt>
                        <dd class="font-semibold text-ink mt-0.5">{{ $student->full_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Jenis Kelamin</dt>
                        <dd class="font-semibold text-ink mt-0.5">{{ $student->gender === 'L' ? 'Laki-laki (Ikhwan)' : 'Perempuan (Akhwat)' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Tempat, Tanggal Lahir</dt>
                        <dd class="font-semibold text-ink mt-0.5">
                            {{ $student->birth_place }}, {{ $student->birth_date ? $student->birth_date->translatedFormat('d F Y') : '-' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted">Email Akun</dt>
                        <dd class="font-semibold text-ink mt-0.5">{{ $user->email }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-muted">Alamat Domisili</dt>
                        <dd class="font-semibold text-ink mt-0.5 leading-relaxed">{{ $student->address ?? '-' }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Data Orang Tua / Wali -->
            <div class="card">
                <h4 class="font-bold text-sm text-ink mb-4 pb-2 border-b border-line flex items-center gap-2">
                    <x-icon name="users" class="size-4 text-primary" />
                    <span>Data Orang Tua / Wali</span>
                </h4>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <dt class="text-muted">Nama Orang Tua / Wali</dt>
                        <dd class="font-semibold text-ink mt-0.5">{{ $student->parent_name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Nomor WhatsApp / Telepon</dt>
                        <dd class="font-semibold text-ink mt-0.5 font-mono">{{ $student->parent_phone ?? '-' }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</x-layouts.dashboard>
