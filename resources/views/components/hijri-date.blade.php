@props(['date' => null, 'format' => 'full'])
@php
    $day = $date ? \Carbon\Carbon::parse($date) : now();
    $gregorian = $day->copy()->locale('id')->isoFormat('dddd, D MMMM Y');
    $hijri = \App\Helpers\HijriHelper::formatHijri($day);
    if (class_exists(\IntlDateFormatter::class)) {
        $formatter = new \IntlDateFormatter('id_ID@calendar=islamic-civil', \IntlDateFormatter::FULL, \IntlDateFormatter::NONE, $day->timezoneName, \IntlDateFormatter::TRADITIONAL, 'd MMMM y');
        $formatted = $formatter->format($day->timestamp);
        if ($formatted !== false) $hijri = $formatted.' H';
    }
@endphp
<time datetime="{{ $day->toDateString() }}" {{ $attributes }}>{{ match ($format) { 'hijri' => $hijri, 'gregorian' => $gregorian, default => $gregorian.' · '.$hijri } }}</time>
