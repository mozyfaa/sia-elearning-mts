<x-layouts.dashboard title="Pendaftar PPDB">
    <x-page-header
        title="Daftar Pendaftar PPDB"
        :breadcrumbs="['PPDB' => null, 'Pendaftar' => null]"
    />

    <!-- Filter Card -->
    <div class="card p-4 mb-6">
        <form method="GET" action="{{ route('admin.ppdb.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div>
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Nama / No. PPDB / NISN..."
                    class="input text-xs"
                >
            </div>
            <div>
                <select name="wave_id" class="input text-xs">
                    <option value="">Semua Gelombang</option>
                    @foreach($waves as $w)
                        <option value="{{ $w->id }}" {{ $waveId == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="track_id" class="input text-xs">
                    <option value="">Semua Jalur</option>
                    @foreach($tracks as $t)
                        <option value="{{ $t->id }}" {{ $trackId == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="status" class="input text-xs">
                    <option value="">Semua Status</option>
                    <option value="pending_documents" {{ $status === 'pending_documents' ? 'selected' : '' }}>Berkas Belum Lengkap</option>
                    <option value="waiting_verification" {{ $status === 'waiting_verification' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                    <option value="revision" {{ $status === 'revision' ? 'selected' : '' }}>Perlu Perbaikan</option>
                    <option value="accepted" {{ $status === 'accepted' ? 'selected' : '' }}>Diterima</option>
                    <option value="rejected" {{ $status === 'rejected' ? 'selected' : '' }}>Tidak Diterima</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="btn-primary text-xs py-2 w-full">
                    <x-icon name="magnifying-glass" class="size-4" />
                    <span>Filter</span>
                </button>
                @if($search || $waveId || $trackId || $status)
                    <a href="{{ route('admin.ppdb.index') }}" class="btn-ghost text-xs py-2">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Data Table -->
    @if($registrations->isEmpty())
        <x-empty-state
            icon="document-check"
            title="Tidak Ada Data Pendaftar"
            description="Belum ada pendaftar PPDB yang sesuai dengan filter pencarian."
        />
    @else
        <div class="card p-0 overflow-hidden">
            <x-data-table :paginator="$registrations">
                <thead>
                    <tr>
                        <th>No. Pendaftaran</th>
                        <th>Nama Calon Santri</th>
                        <th>Jalur & Gelombang</th>
                        <th>Asal Sekolah</th>
                        <th>Status</th>
                        <th>Waktu Daftar</th>
                        <th class="w-24 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($registrations as $reg)
                        <tr>
                            <td class="font-bold text-primary font-mono text-xs">
                                {{ $reg->registration_number }}
                            </td>
                            <td>
                                <div class="font-bold text-ink">{{ $reg->full_name }}</div>
                                <div class="text-[11px] text-muted">NISN: {{ $reg->nisn }} &bull; {{ $reg->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</div>
                            </td>
                            <td class="text-xs">
                                <span class="badge badge-info">{{ $reg->track->name }}</span>
                                <div class="text-[11px] text-muted mt-0.5">{{ $reg->wave->name }}</div>
                            </td>
                            <td class="text-xs text-muted">
                                {{ $reg->previous_school }}
                            </td>
                            <td>
                                <x-status-badge :status="$reg->status" type="ppdb" />
                            </td>
                            <td class="text-xs text-muted">
                                {{ $reg->created_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="text-right">
                                <a href="{{ route('admin.ppdb.show', $reg) }}" class="btn-outline text-xs py-1.5 px-3">
                                    <span>Periksa</span>
                                    <x-icon name="arrow-right" class="size-3.5" />
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-data-table>
        </div>
    @endif
</x-layouts.dashboard>
