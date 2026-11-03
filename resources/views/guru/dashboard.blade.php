<x-layouts.dashboard title="Dashboard Guru">
    <x-page-header
        title="Dashboard Pendidik"
        :breadcrumbs="['Dashboard' => null]"
    />

    <!-- Welcome banner -->
    <div class="card-highlight p-6 mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <span class="badge badge-success mb-2">Portal Guru & Wali Kelas</span>
            <h2 class="text-xl md:text-2xl font-bold text-ink">
                Assalamu'alaikum, {{ auth()->user()->name }}
            </h2>
            <p class="text-xs sm:text-sm text-muted mt-1">
                Selamat datang di portal akademik guru. Pantau absensi, data santri, dan status kewajiban SPP kelas yang Anda ampu.
            </p>
        </div>
        <div>
            <a href="{{ route('guru.classes.index') }}" class="btn-primary">
                <x-icon name="building-library" class="size-4" />
                <span>Buka Kelas Saya</span>
            </a>
        </div>
    </div>

    <!-- Stat cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
        <x-stat-card
            title="Kelas Yang Diampu"
            :value="$classrooms->count() . ' Rombel'"
            icon="building-library"
            description="Sebagai wali kelas"
            highlight="true"
        />
        <x-stat-card
            title="Total Santri di Kelas"
            :value="$totalStudents . ' Siswa'"
            icon="users"
            description="Santri terdaftar aktif"
        />
        <x-stat-card
            title="Tunggakan SPP Kelas"
            :value="'Rp ' . number_format($totalArrears, 0, ',', '.')"
            icon="banknote"
            description="Total kewajiban menunggak"
        />
    </div>

    <!-- Classrooms list -->
    <div class="card p-6">
        <h3 class="font-bold text-base text-ink mb-4">Daftar Kelas Binaan Anda</h3>
        @if($classrooms->isEmpty())
            <x-empty-state
                icon="building-library"
                title="Belum Menjadi Wali Kelas"
                description="Anda saat ini belum ditugaskan sebagai wali kelas untuk rombongan belajar aktif."
            />
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($classrooms as $cls)
                    <div class="card bg-surface p-4 flex items-center justify-between border border-line">
                        <div>
                            <span class="text-xs text-muted block">Tingkat {{ $cls->grade_level }}</span>
                            <h4 class="font-bold text-lg text-ink">Kelas {{ $cls->name }}</h4>
                            <span class="text-xs text-primary font-medium mt-1 block">
                                {{ $cls->students->count() }} dari {{ $cls->capacity }} Santri
                            </span>
                        </div>
                        <a href="{{ route('guru.classes.show', $cls) }}" class="btn-primary text-xs py-2 px-3">
                            <span>Buka Rekap Siswa</span>
                            <x-icon name="arrow-right" class="size-3.5" />
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.dashboard>
