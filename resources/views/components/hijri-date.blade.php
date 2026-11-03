@props(['date' => null, 'format' => 'full'])

@php
    $output = match($format) {
        'hijri' => \App\Helpers\HijriHelper::formatHijri($date),
        'gregorian' => \App\Helpers\HijriHelper::formatGregorian($date),
        default => \App\Helpers\HijriHelper::formatFull($date),
    };
@endphp

<span {{ $attributes }}>
    {{ $output }}
</span>
