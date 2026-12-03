<x-layouts.dashboard title="Data Santri & Siswa">
    <x-page-header
        title="Data Santri Aktif & Terdaftar"
        :breadcrumbs="['Kesiswaan' => null, 'Data Santri' => null]"
    >
        <x-slot:actions>
            <a href="{{ route('admin.ppdb.index') }}" class="btn-outline">
                <x-icon name="user-plus" class="size-4" />
                <span>Penerimaan PPDB</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <!-- Filter Bar -->
    <div class="card mb-6">
        <form method="GET" action="{{ route('admin.students.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label for="ui-search" class="label text-xs">Pencarian Nama / NIS / NISN</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-muted">
                        <x-icon name="search" class="size-4" />
                    </span>
                    <input id="ui-search" aria-label="Pencarian Nama / NIS / NISN" type="text" name="search" value="{{ $search }}" placeholder="Cari santri..." class="input pl-9 text-xs">
                </div>
            </div>

            <div>
                <label for="ui-classroom_id" class="label text-xs">Filter Kelas</label>
                <select id="ui-classroom_id" aria-label="Filter Kelas" name="classroom_id" class="input text-xs" onchange="this.form.dispatchEvent(new Event('page-loader:submit', { bubbles: true })); this.form.submit()">
                    <option value="">Semua Kelas</option>
                    @foreach($classrooms as $cls)
                        <option value="{{ $cls->id }}" {{ $classroomId == $cls->id ? 'selected' : '' }}>
                            Kelas {{ $cls->name }} (Tingkat {{ $cls->grade_level }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="ui-academic_year_id" class="label text-xs">Tahun Masuk</label>
                <select id="ui-academic_year_id" aria-label="Tahun Masuk" name="academic_year_id" class="input text-xs" onchange="this.form.dispatchEvent(new Event('page-loader:submit', { bubbles: true })); this.form.submit()">
                    <option value="">Semua Tahun Masuk</option>
                    @foreach($academicYears as $ay)
                        <option value="{{ $ay->id }}" {{ $academicYearId == $ay->id ? 'selected' : '' }}>
                            {{ $ay->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="ui-status" class="label text-xs">Status Keaktifan</label>
                <div class="flex gap-2">
                    <select id="ui-status" aria-label="Status" name="status" class="input text-xs" onchange="this.form.dispatchEvent(new Event('page-loader:submit', { bubbles: true })); this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Tidak Aktif</option>
                    </select>
                    @if($search || $classroomId || $academicYearId || $status !== 'active')
                        <a href="{{ route('admin.students.index') }}" class="btn-ghost text-xs px-2.5" title="Reset filter">
                            <x-icon name="refresh" class="size-4" />
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    @if($students->isEmpty())
        <x-empty-state
            icon="users"
            title="Tidak Ada Data Santri"
            description="Tidak ditemukan santri dengan kriteria filter yang Anda tentukan."
            actionLabel="Reset Pencarian"
            :actionUrl="route('admin.students.index')"
        />
    @else
        <div class="card p-0 overflow-hidden">
            <x-data-table :paginator="$students">
                <thead>
                    <tr>
                        <th class="w-16">Foto</th>
                        <th>NIS & NISN</th>
                        <th>Nama Lengkap Santri</th>
                        <th>Kelas</th>
                        <th>Tahun Masuk</th>
                        <th>Status</th>
                        <th class="w-24 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($students as $student)
                        <tr>
                            <td>
                                @if($student->user && $student->user->avatar && file_exists(public_path('storage/' . $student->user->avatar)))
                                    <img src="{{ asset('storage/' . $student->user->avatar) }}" alt="" class="size-10 rounded-full object-cover border border-line">
                                @else
                                    <div class="size-10 rounded-full bg-primary/10 text-primary font-bold flex items-center justify-center text-xs">
                                        {{ substr($student->full_name, 0, 2) }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="font-bold text-ink font-mono text-xs">{{ $student->nis }}</div>
                                <div class="text-[11px] text-muted">NISN: {{ $student->nisn ?? '-' }}</div>
                            </td>
                            <td>
                                <div class="font-bold text-ink text-sm">{{ $student->full_name }}</div>
                                <div class="text-xs text-muted">
                                    {{ $student->gender->label() }} &bull;
                                    {{ $student->birth_place }}, {{ $student->birth_date ? $student->birth_date->format('d/m/Y') : '-' }}
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-info font-medium">
                                    Kelas {{ $student->classroom->name ?? '-' }}
                                </span>
                            </td>
                            <td class="text-xs text-ink font-medium">
                                {{ $student->entryAcademicYear->name ?? '-' }}
                            </td>
                            <td>
                                @if($student->isActive())
                                    <span class="badge badge-success">Aktif</span>
                                @else
                                    <span class="badge badge-info">Tidak Aktif</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <a href="{{ route('admin.students.show', $student) }}" class="btn-outline py-1 px-3 text-xs">
                                    <span>Detail</span>
                                    <x-icon name="chevron-right" class="size-3.5" />
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-data-table>
        </div>
    @endif
</x-layouts.dashboard>
