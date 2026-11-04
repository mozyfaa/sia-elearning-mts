<x-layouts.dashboard title="Dasbor Siswa">
    <x-page-header title="{{ $isActiveStudent?'Dasbor Siswa':'Dasbor Pendaftar' }}" />
    <p class="mb-6 text-sm text-muted">Assalamu'alaikum, {{ $user->name }}.</p>
    @if($isActiveStudent)
        <section class="card-highlight mb-6">
            <h2 class="text-xl font-bold">{{ $student->full_name }}</h2>
            <p class="mt-2 break-words text-sm">NIS {{ $student->nis }} · {{ $student->classroom->name }} · {{ $student->classroom->academicYear->name }}</p>
            <p class="help mt-2">Tahun masuk {{ $student->entryAcademicYear->name }} · status akademik {{ $student->status->label() }}</p>
        </section>
        <div class="grid gap-5 lg:grid-cols-3">
            <section class="card min-w-0">
                <h2 class="text-lg font-bold">SPP {{ today()->locale('id')->translatedFormat('F Y') }}</h2>
                @if($billThisMonth)
                    <p class="my-4 text-2xl font-bold text-primary">Rp {{ number_format($billThisMonth->amount,0,',','.') }}</p>
                    <x-status-badge :status="$billThisMonth->computed_status" type="spp" />
                    <p class="help mt-3">Jatuh tempo {{ $billThisMonth->due_date->format('d/m/Y') }}</p>
                @else <p class="my-4 text-sm text-muted">Tagihan belum tersedia</p> @endif
                <a class="btn-outline mt-5" href="{{ route('siswa.spp.index') }}">Lihat Tagihan</a>
            </section>
            <x-stat-card label="Total Tunggakan" :value="'Rp '.number_format($totalArrears,0,',','.')" description="Seluruh tagihan Anda yang telah lewat jatuh tempo" />
            <section class="card min-w-0">
                <h2 class="text-lg font-bold">Pembayaran Terakhir Sah</h2>
                @if($lastPayment)
                    <p class="my-4 text-2xl font-bold text-primary">Rp {{ number_format($lastPayment->total_amount,0,',','.') }}</p>
                    <p class="break-words text-sm">{{ $lastPayment->receipt_number }}</p>
                    <p class="help mt-2">{{ $lastPayment->paid_at->format('d/m/Y') }} · {{ $lastPayment->method->label() }}</p>
                @else <p class="my-4 text-sm text-muted">Belum ada riwayat pembayaran.</p> @endif
                <a class="btn-outline mt-5" href="{{ route('siswa.spp.history') }}">Riwayat Pembayaran</a>
            </section>
        </div>
    @elseif($registration)
        <section class="card-highlight mb-6">
            <h2 class="text-xl font-bold">{{ $registration->registration_number }}</h2>
            <p class="my-3 text-sm">{{ $registration->wave->name }} · {{ $registration->track->name }} · {{ $registration->academicYear->name }}</p>
            <x-status-badge :status="$registration->status" />
            <p class="mt-4 text-sm">{{ match($registration->status){
                \App\Enums\PpdbRegistrationStatus::PENDING_DOCUMENTS=>'Lengkapi biodata dan berkas wajib, lalu kirim untuk verifikasi.',
                \App\Enums\PpdbRegistrationStatus::WAITING_VERIFICATION=>'Berkas sedang diperiksa panitia. Pantau hasilnya di halaman status PPDB.',
                \App\Enums\PpdbRegistrationStatus::REVISION=>'Perbaiki berkas sesuai catatan panitia, lalu ajukan kembali.',
                \App\Enums\PpdbRegistrationStatus::ACCEPTED=>'Selamat, pendaftaran Anda diterima. Informasi status akademik tersedia melalui madrasah.',
                \App\Enums\PpdbRegistrationStatus::REJECTED=>'Pendaftaran Anda belum diterima. Silakan baca catatan panitia pada halaman PPDB.'
            } }}</p>
            @if(in_array($registration->status,[\App\Enums\PpdbRegistrationStatus::REVISION,\App\Enums\PpdbRegistrationStatus::REJECTED],true) && $registration->admin_note)
                <p class="mt-4 whitespace-pre-line break-words text-sm">Catatan Panitia: {{ $registration->admin_note }}</p>
            @endif
            <a class="btn-primary mt-5" href="{{ route('siswa.ppdb.index') }}">Buka Status & Berkas PPDB</a>
        </section>
        <section class="card">
            <h2 class="text-lg font-bold">Kelengkapan & Verifikasi Berkas</h2>
            <p class="my-3 text-sm text-muted">{{ $documentProgress->where('ready',true)->count() }} dari {{ $documentProgress->count() }} berkas wajib siap diajukan · {{ $documentProgress->where('approved',true)->count() }} disetujui.</p>
            <ul class="divide-y divide-line">
                @foreach($documentProgress as $item)
                    <li class="py-4"><div class="flex flex-wrap items-center justify-between gap-3"><span class="font-medium">{{ $item['type']->label() }}</span>
                    @if($item['document'])<x-status-badge :status="$item['document']->status" type="document" />@else<span class="badge-warning">Belum diunggah</span>@endif</div>
                    @if($registration->status===\App\Enums\PpdbRegistrationStatus::REVISION && $item['document']?->status===\App\Enums\PpdbDocumentStatus::REJECTED && $item['document']->note)
                        <p class="mt-3 whitespace-pre-line break-words text-sm text-danger">{{ $item['document']->note }}</p>
                    @endif</li>
                @endforeach
            </ul>
        </section>
    @else
        <x-empty-state title="Belum ada pendaftaran PPDB" description="Akun ini belum memiliki data pendaftaran. Hubungi panitia madrasah untuk bantuan." />
    @endif
</x-layouts.dashboard>
