<?php

namespace App\Services;

class Terbilang
{
    private static array $bilangan = [
        '',
        'Satu',
        'Dua',
        'Tiga',
        'Empat',
        'Lima',
        'Enam',
        'Tujuh',
        'Delapan',
        'Sembilan',
        'Sepuluh',
        'Sebelas',
    ];

    public static function make(int|float $angka): string
    {
        $angka = abs((int) $angka);

        if ($angka < 12) {
            $hasil = self::$bilangan[$angka];
        } elseif ($angka < 20) {
            $hasil = self::make($angka - 10) . ' Belas';
        } elseif ($angka < 100) {
            $hasil = self::make((int) ($angka / 10)) . ' Puluh ' . self::make($angka % 10);
        } elseif ($angka < 200) {
            $hasil = 'Seratus ' . self::make($angka - 100);
        } elseif ($angka < 1000) {
            $hasil = self::make((int) ($angka / 100)) . ' Ratus ' . self::make($angka % 100);
        } elseif ($angka < 2000) {
            $hasil = 'Seribu ' . self::make($angka - 1000);
        } elseif ($angka < 1000000) {
            $hasil = self::make((int) ($angka / 1000)) . ' Ribu ' . self::make($angka % 1000);
        } elseif ($angka < 1000000000) {
            $hasil = self::make((int) ($angka / 1000000)) . ' Juta ' . self::make($angka % 1000000);
        } elseif ($angka < 1000000000000) {
            $hasil = self::make((int) ($angka / 1000000000)) . ' Miliar ' . self::make(fmod($angka, 1000000000));
        } else {
            $hasil = 'Nilai terlalu besar';
        }

        return trim(preg_replace('/\s+/', ' ', $hasil)) . ' Rupiah';
    }
}
