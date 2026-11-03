<x-layouts.dashboard title="Laporan Rekap Pendaftar PPDB">
    <x-page-header
        title="Laporan Rekap Pendaftar PPDB"
        :breadcrumbs="['Laporan' => null, 'Rekap PPDB' => null]"
    >
        <x-slot:actions>
            <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn-primary">
                <x-icon name="arrow-down-tray" class="size-4" />
                <span>Export ke Excel (.xlsx)</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <!-- Filter Bar -->
    <div class="card mb-6">
        <form method="GET" action="{{ route('admin.reports.ppdb') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div>
                <label class="form-label text-xs">Tahun Ajaran</label>
                <select name="academic_year_id" class="form-input text-xs" onchange="this.form.submit()">
                    @foreach($academicYears as $ay)
                        <option value="{{ $ay->id }}" {{ $selectedYearId == $ay->id ? 'selected' : '' }}>
                            {{ $ay->name }} {{ $ay->is_active ? '(Aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="form-label text-xs">Gelombang</label>
                <select name="wave_id" class="form-input text-xs" onchange="this.form.submit()">
                    <option value="">Semua Gelombang</option>
                    @foreach($waves as $w)
                        <option value="{{ $w->id }}" {{ $waveId == $w->id ? 'selected' : '' }}>
                            {{ $w->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="form-label text-xs">Jalur</label>
                <select name="track_id" class="form-input text-xs" onchange="this.form.submit()">
                    <option value="">Semua Jalur</option>
                    @foreach($tracks as $t)
                        <option value="{{ $t->id }}" {{ $trackId == $t->id ? 'selected' : '' }}>
                            {{ $t->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="form-label text-xs">Status Pendaftaran</label>
                <select name="status" class="form-input text-xs" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="pending_documents" {{ $status === 'pending_documents' ? 'selected' : '' }}>Berkas Belum Lengkap</option>
                    <option value="waiting_verification" {{ $status === 'waiting_verification' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                    <option value="revision" {{ $status === 'revision' ? 'selected' : '' }}>Perlu Perbaikan</option>
                    <option value="accepted" {{ $status === 'accepted' ? 'selected' : '' }}>Diterima</option>
                    <option value="rejected" {{ $status === 'rejected' ? 'selected' : '' }}>Tidak Diterima</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="btn-secondary text-xs w-full justify-center">
                    <x-icon name="funnel" class="size-4" />
                    <span>Filter</span>
                </button>
                @if($waveId || $trackId || $status)
                    <a href="{{ route('admin.reports.ppdb', ['academic_year_id' => $selectedYearId]) }}" class="btn-ghost text-xs px-2.5" title="Reset filter">
                        <x-icon name="refresh" class="size-4" />
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Ringkasan Total Pendaftar -->
    <div class="mb-6 p-4 rounded-xl bg-surface border border-line flex items-center justify-between">
        <div>
            <span class="text-xs text-muted">Total Pendaftar Terfilter:</span>
            <div class="text-2xl font-extrabold text-primary">{{ $totalRegistrations }} Calon Santri</div>
        </div>
        <div class="text-xs text-muted">
            Tahun Ajaran {{ optional($academicYears->firstWhere('id', $selectedYearId))->name }}
        </div>
    </div>

    @if($registrations->isEmpty())
        <x-empty-state
            icon="clipboard-check"
            title="Tidak Ada Data Pendaftar"
            description="Tidak ada data pendaftaran PPDB yang sesuai dengan filter."
        />
    @else
        <div class="card p-0 overflow-hidden">
            <x-data-table :paginator="$registrations">
                <thead>
                    <tr>
                        <th>No. Pendaftaran</th>
                        <th>Tanggal Daftar</th>
                        <th>Nama & NISN</th>
                        <th>Asal Sekolah</th>
                        <th>Gelombang & Jalur</th>
                        <th>Status</th>
                        <th>Kelas Penempatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($registrations as $reg)
                        <tr>
                            <td class="font-mono font-bold text-primary text-xs">
                                {{ $reg->registration_number }}
                            </td>
                            <td class="text-xs">{{ $reg->created_at ? $reg->created_at->format('d/m/Y') : '-' }}</td>
                            <td>
                                <div class="font-bold text-ink text-xs">{{ $reg->full_name }}</div>
                                <div class="text-[11px] text-muted font-mono">NISN: {{ $reg->nisn }} &bull; {{ $reg->gender === 'L' ? 'L' : 'P' }}</div>
                            </td>
                            <td class="text-xs text-ink">{{ $reg->previous_school }}</td>
                            <td>
                                <div class="text-xs font-semibold text-primary">{{ $reg->wave->name ?? '-' }}</div>
                                <div class="text-[11px] text-muted">{{ $reg->track->name ?? '-' }}</div>
                            </td>
                            <td>
                                <x-status-badge :status="$reg->status" type="ppdb" />
                            </td>
                            <td>
                                @if($reg->classroom)
                                    <span class="badge badge-success text-[10px]">Kelas {{ $reg->classroom->name }}</span>
                                @else
                                    <span class="text-muted text-[11px]">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-data-table>
        </div>
    @endif
</x-layouts.dashboard>
