@if($errors->any())
    <div role="alert" class="mb-6 rounded-xl border border-danger/20 bg-danger-soft p-4 text-sm text-danger"><p class="font-semibold">Periksa kembali data yang Anda masukkan.</p><ul class="mt-2 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
