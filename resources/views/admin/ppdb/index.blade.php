<x-layouts.dashboard title="Pendaftar PPDB">
    <x-page-header title="Pendaftar PPDB" />
    @include('admin.content.errors')
    <form method="GET" action="{{ route('admin.ppdb.index') }}" class="card mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <x-form-field name="search" label="Cari Nama / Nomor Pendaftaran" :value="$filters['search'] ?? ''" maxlength="150" />
        <x-form-field name="year_id" label="Tahun Ajaran" type="select"><option value="">Semua Tahun Ajaran</option>@foreach($academicYears as $year)<option value="{{ $year->id }}" @selected(($filters['year_id']??null)==$year->id)>{{ $year->name }}</option>@endforeach</x-form-field>
        <x-form-field name="wave_id" label="Gelombang" type="select"><option value="">Semua Gelombang</option>@foreach($waves as $wave)<option value="{{ $wave->id }}" @selected(($filters['wave_id']??null)==$wave->id)>{{ $wave->name }} · {{ $wave->academicYear->name }}</option>@endforeach</x-form-field>
        <x-form-field name="track_id" label="Jalur" type="select"><option value="">Semua Jalur</option>@foreach($tracks as $track)<option value="{{ $track->id }}" @selected(($filters['track_id']??null)==$track->id)>{{ $track->name }}</option>@endforeach</x-form-field>
        <x-form-field name="status" label="Status Pendaftaran" type="select"><option value="">Semua Status</option>@foreach(\App\Enums\PpdbRegistrationStatus::cases() as $status)<option value="{{ $status->value }}" @selected(($filters['status']??null)===$status->value)>{{ $status->label() }}</option>@endforeach</x-form-field>
        <div class="flex items-end gap-3"><button class="btn-primary">Terapkan Filter</button><a href="{{ route('admin.ppdb.index') }}" class="btn-ghost">Atur Ulang</a></div>
    </form>
    <p class="mb-4 text-sm text-muted">Pendaftaran menunggu verifikasi ditampilkan lebih dahulu.</p>
    <x-data-table :paginator="$registrations" emptyTitle="Belum ada pendaftar" emptyDescription="Pendaftar akan tampil setelah registrasi, atau ubah filter yang dipilih.">
        <thead><tr><th>Pendaftaran</th><th>Tahun Ajaran / Gelombang</th><th>Jalur</th><th>Status</th><th>Berkas Wajib</th><th>Dikirim</th><th>Aksi</th></tr></thead>
        <tbody>@foreach($registrations as $registration)
            @php
                $requiredTypes=$registration->getRequiredDocumentTypes();
                $requiredDocuments=$registration->documents->filter(fn($doc)=>in_array($doc->type,$requiredTypes,true));
                $approved=$requiredDocuments->where('status',\App\Enums\PpdbDocumentStatus::APPROVED)->count();
            @endphp
            <tr><td><p class="font-semibold">{{ $registration->full_name }}</p><p class="mt-1 text-xs text-muted">{{ $registration->registration_number }}</p><p class="mt-1 text-xs text-muted">NISN: {{ $registration->nisn }}</p></td><td>{{ $registration->academicYear->name }}<br><span class="text-muted">{{ $registration->wave->name }}</span></td><td>{{ $registration->track->name }}</td><td><x-status-badge :status="$registration->status" /></td><td>{{ $requiredDocuments->count() }} / {{ count($requiredTypes) }} diunggah<br><span class="text-xs text-primary">{{ $approved }} disetujui</span></td><td>{{ $registration->submitted_at?->locale('id')->translatedFormat('j F Y H:i') ?? 'Belum dikirim' }}</td><td><a href="{{ route('admin.ppdb.show',$registration) }}" class="btn-outline">Lihat Detail</a></td></tr>
        @endforeach</tbody>
    </x-data-table>
</x-layouts.dashboard>
