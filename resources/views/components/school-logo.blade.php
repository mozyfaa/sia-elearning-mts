@props(['class' => 'size-10', 'school' => null, 'framed' => false])

@php
    $school = $school ?? \App\Models\SchoolProfile::first();
    $schoolName = $school?->name ?? 'Madrasah';
    $uploadedLogo = is_string($school?->logo) && ! str_contains($school->logo, '..') && file_exists(public_path('storage/' . $school->logo))
        ? asset('storage/' . $school->logo)
        : null;
    $defaultLogo = file_exists(public_path('images/school-logo.jpg'))
        ? asset('images/school-logo.jpg')
        : null;
    $logoUrl = $uploadedLogo ?? $defaultLogo;
@endphp

@if ($framed)
    <div {{ $attributes->merge(['class' => $class . ' flex shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white/95 p-1 shadow-xs ring-1 ring-white/25']) }}>
        @if ($logoUrl)
            <img src="{{ $logoUrl }}" alt="Logo {{ $schoolName }}" class="size-full rounded-lg object-contain">
        @else
            <div class="flex size-full items-center justify-center rounded-lg bg-primary text-white">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-3/5 text-secondary">
                    <path d="M11.25 4.533A9.707 9.707 0 0 0 6 3a9.735 9.735 0 0 0-3.25.555.75.75 0 0 0-.5.707v14.25a.75.75 0 0 0 1 .707A8.237 8.237 0 0 1 6 18.75c1.995 0 3.823.707 5.25 1.886V4.533ZM12.75 20.636A8.214 8.214 0 0 1 18 18.75c.966 0 1.89.166 2.75.47a.75.75 0 0 0 1-.708V4.262a.75.75 0 0 0-.5-.707A9.735 9.735 0 0 0 18 3a9.707 9.707 0 0 0-5.25 1.533v16.103Z" />
                </svg>
            </div>
        @endif
    </div>
@elseif ($logoUrl)
    <img loading="lazy" src="{{ $logoUrl }}" alt="Logo {{ $schoolName }}" {{ $attributes->merge(['class' => $class . ' shrink-0 object-contain rounded-lg']) }}>
@else
    <div {{ $attributes->merge(['class' => $class . ' flex items-center justify-center rounded-xl bg-primary text-white shadow-xs shrink-0 font-bold']) }}>
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-3/5 text-secondary">
            <!-- Islamic Book & Dome Icon Emblem -->
            <path d="M11.25 4.533A9.707 9.707 0 0 0 6 3a9.735 9.735 0 0 0-3.25.555.75.75 0 0 0-.5.707v14.25a.75.75 0 0 0 1 .707A8.237 8.237 0 0 1 6 18.75c1.995 0 3.823.707 5.25 1.886V4.533ZM12.75 20.636A8.214 8.214 0 0 1 18 18.75c.966 0 1.89.166 2.75.47a.75.75 0 0 0 1-.708V4.262a.75.75 0 0 0-.5-.707A9.735 9.735 0 0 0 18 3a9.707 9.707 0 0 0-5.25 1.533v16.103Z" />
        </svg>
    </div>
@endif
