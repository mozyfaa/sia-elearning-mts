<x-layouts.dashboard title="Ubah Kelas">
@include('admin.content.errors')
    <x-page-header
        title="Ubah Rombel / Kelas"
        :breadcrumbs="['Master Data' => null, 'Kelas' => route('admin.classrooms.index'), 'Ubah' => null]"
    />

    <div class="card max-w-xl">
        <form method="POST" action="{{ route('admin.classrooms.update', $classroom) }}" class="space-y-6" x-data="{ submitting:false }" @submit="submitting=true">
            @csrf
            @method('PUT')

            <x-form-field name="academic_year_id" label="Tahun Ajaran" type="select" required>
                @foreach($academicYears as $ay)
                    <option value="{{ $ay->id }}" {{ old('academic_year_id', $classroom->academic_year_id) == $ay->id ? 'selected' : '' }}>
                        {{ $ay->name }} {{ $ay->is_active ? '(Aktif)' : '' }}
                    </option>
                @endforeach
            </x-form-field>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-field name="grade_level" label="Tingkat Kelas" type="select" required>
                    <option value="7" {{ old('grade_level', $classroom->grade_level) == 7 ? 'selected' : '' }}>Kelas 7 (VII)</option>
                    <option value="8" {{ old('grade_level', $classroom->grade_level) == 8 ? 'selected' : '' }}>Kelas 8 (VIII)</option>
                    <option value="9" {{ old('grade_level', $classroom->grade_level) == 9 ? 'selected' : '' }}>Kelas 9 (IX)</option>
                </x-form-field>

                <x-form-field name="name" label="Nama Rombel / Kelas" :value="$classroom->name" required />
            </div>

            <x-form-field name="homeroom_teacher_id" label="Wali Kelas" type="select">
                <option value="">-- Pilih Guru Wali Kelas (Opsional) --</option>
                @foreach($teachers as $teacher)
                    <option value="{{ $teacher->id }}" {{ old('homeroom_teacher_id', $classroom->homeroom_teacher_id) == $teacher->id ? 'selected' : '' }}>
                        {{ $teacher->name }}
                    </option>
                @endforeach
            </x-form-field>

            <x-form-field name="capacity" label="Daya Tampung / Kapasitas Siswa" type="number" :value="old('capacity', $classroom->capacity)" required />

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-line">
                <a href="{{ route('admin.classrooms.index') }}" class="btn-ghost">Batal</a>
                <button type="submit" :disabled="submitting" :aria-busy="submitting" class="btn-primary">
                    <x-icon name="check" class="size-4" />
                    <span>Perbarui Kelas</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
