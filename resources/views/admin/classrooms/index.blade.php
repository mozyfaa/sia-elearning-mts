<x-layouts.dashboard title="Rombel / Kelas">
@include('admin.content.errors')
    <x-page-header
        title="Master Rombongan Belajar (Kelas)"
        :breadcrumbs="['Master Data' => null, 'Kelas' => null]"
    >
        <x-slot:actions>
            <a href="{{ route('admin.classrooms.create') }}" class="btn-primary">
                <x-icon name="plus" class="size-4" />
                <span>Tambah Kelas Baru</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <!-- Filter Tahun Ajaran -->
    <div class="card p-4 mb-6">
        <form method="GET" action="{{ route('admin.classrooms.index') }}" class="flex items-center gap-4">
            <label for="ui-academic_year_id" class="text-xs font-semibold text-ink whitespace-nowrap">Tahun Ajaran:</label>
            <select id="ui-academic_year_id" aria-label="Tahun Ajaran" name="academic_year_id" onchange="this.form.dispatchEvent(new Event('page-loader:submit', { bubbles: true })); this.form.submit()" class="input text-xs py-1.5 max-w-xs">
                @foreach($academicYears as $ay)
                    <option value="{{ $ay->id }}" {{ $selectedYearId == $ay->id ? 'selected' : '' }}>
                        {{ $ay->name }} {{ $ay->is_active ? '(Aktif)' : '' }}
                    </option>
                @endforeach
            </select>
        </form>
    </div>

    @if($classrooms->isEmpty())
        <x-empty-state
            icon="building-library"
            title="Belum Ada Kelas"
            description="Tambahkan rombongan belajar untuk tahun ajaran yang dipilih."
            actionLabel="Tambah Kelas"
            :actionUrl="route('admin.classrooms.create')"
        />
    @else
        <div class="card p-0 overflow-hidden">
            <x-data-table :paginator="$classrooms">
                <thead>
                    <tr>
                        <th>Tingkat</th>
                        <th>Nama Kelas</th>
                        <th>Tahun Ajaran</th>
                        <th>Wali Kelas</th>
                        <th>Kapasitas / Siswa</th>
                        <th class="w-24 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($classrooms as $room)
                        <tr>
                            <td class="font-bold text-ink">
                                Kelas {{ $room->grade_level }}
                            </td>
                            <td class="font-bold text-primary">
                                {{ $room->name }}
                            </td>
                            <td class="text-xs text-muted">
                                {{ $room->academicYear->name }}
                            </td>
                            <td class="text-xs">
                                @if($room->homeroomTeacher)
                                    <span class="font-semibold text-ink">{{ $room->homeroomTeacher->name }}</span>
                                @else
                                    <span class="text-slate-400 italic">Belum ditentukan</span>
                                @endif
                            </td>
                            <td class="text-xs">
                                <span class="font-bold {{ $room->students_count >= $room->capacity ? 'text-danger' : 'text-ink' }}">
                                    {{ $room->students_count }}
                                </span>
                                <span class="text-muted">/ {{ $room->capacity }} Santri</span>
                            </td>
                            <td class="text-right">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('admin.classrooms.edit', $room) }}" class="btn-ghost p-1.5 text-muted hover:text-primary" title="Ubah">
                                        <x-icon name="pencil" class="size-4" />
                                    </a>
                                    <form method="POST" action="{{ route('admin.classrooms.destroy', $room) }}" x-data="{ busy:false, submitting:false }" @submit.prevent="$dispatch('open-modal', { name: 'master-confirm', data: $el.id })" x-init="$el.id = 'master-' + Math.random().toString(36).slice(2)" @confirmed.window="if ($event.detail.data === $el.id) { busy=true; submitting=true; HTMLFormElement.prototype.submit.call($el) }">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" :disabled="submitting" :aria-busy="submitting" class="btn-ghost p-1.5 text-danger hover:bg-danger-soft" title="Hapus">
                                            <x-icon name="trash" class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-data-table>
        </div>
    @endif
<x-confirm-modal name="master-confirm" title="Konfirmasi Tindakan" message="Anda yakin ingin melanjutkan? Data yang masih digunakan akan dilindungi oleh sistem." /></x-layouts.dashboard>
