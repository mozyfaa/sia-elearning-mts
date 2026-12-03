<x-layouts.dashboard title="Ubah Tarif SPP">
@include('admin.content.errors')
    <x-page-header
        title="Ubah Besaran Tarif SPP"
        :breadcrumbs="['Master Data' => null, 'Tarif SPP' => route('admin.spp-tariffs.index'), 'Ubah' => null]"
    >
        <x-slot:actions>
            <a href="{{ route('admin.spp-tariffs.index', ['academic_year_id' => $sppTariff->academic_year_id]) }}" class="btn-secondary">
                <x-icon name="arrow-left" class="size-4" />
                <span>Kembali</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="max-w-2xl">
        <form method="POST" action="{{ route('admin.spp-tariffs.update', $sppTariff) }}" class="card space-y-5" x-data="{ submitting:false }" @submit="submitting=true">
            @csrf
            @method('PUT')

            <div class="p-4 bg-surface rounded-lg border border-line text-xs space-y-2">
                <div class="flex justify-between">
                    <span class="text-muted">Tahun Ajaran:</span>
                    <strong class="text-ink">{{ $sppTariff->academicYear->name }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-muted">Gelombang:</span>
                    <strong class="text-primary">{{ $sppTariff->wave->name }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-muted">Jalur:</span>
                    <strong class="text-ink">{{ $sppTariff->track->name }}</strong>
                </div>
            </div>

            <div>
                <label class="label text-xs">Nominal SPP per Bulan (Rp) <span class="text-danger">*</span></label>
                <input id="ui-amount_per_month" aria-label="Nominal per Bulan (Rp)" type="number" name="amount_per_month" value="{{ old('amount_per_month', $sppTariff->amount_per_month) }}" min="0" step="5000" class="input text-xs" required>
                @error('amount_per_month') <p class="error-text text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="pt-4 border-t border-line flex items-center justify-end gap-3">
                <a href="{{ route('admin.spp-tariffs.index', ['academic_year_id' => $sppTariff->academic_year_id]) }}" class="btn-ghost text-xs">Batal</a>
                <button type="submit" :disabled="submitting" :aria-busy="submitting" class="btn-primary text-xs">
                    <x-icon name="check" class="size-4" />
                    <span>Perbarui Tarif</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
