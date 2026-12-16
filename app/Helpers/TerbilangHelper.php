<?php

namespace App\Helpers;

class TerbilangHelper
{
    private static array $satuan = [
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

    public static function make(float|int|string|null $angka): string
    {
        if ($angka === null || $angka === '') {
            return '';
        }

        // Clean any non-numeric except digits and negative sign
        $clean = preg_replace('/[^\d]/', '', (string) $angka);
        if ($clean === '' || (float) $clean == 0) {
            return 'Nol Rupiah';
        }

        $num = (float) $clean;
        $terbilang = trim(self::convertGrouped($num));

        return $terbilang . ' Rupiah';
    }

    private static function convertGrouped(float|int $angka): string
    {
        $parts = [];

        if ($angka >= 1000000000000) {
            $triliun = intdiv((int) $angka, 1000000000000);
            $parts[] = self::convertHundreds($triliun) . ' Triliun';
            $angka = fmod($angka, 1000000000000);
        }

        if ($angka >= 1000000000) {
            $miliar = intdiv((int) $angka, 1000000000);
            $parts[] = self::convertHundreds($miliar) . ' Miliar';
            $angka = fmod($angka, 1000000000);
        }

        if ($angka >= 1000000) {
            $juta = intdiv((int) $angka, 1000000);
            $parts[] = self::convertHundreds($juta) . ' Juta';
            $angka = fmod($angka, 1000000);
        }

        if ($angka >= 1000) {
            $ribu = intdiv((int) $angka, 1000);
            if ($ribu === 1) {
                $parts[] = 'Seribu';
            } else {
                $parts[] = self::convertHundreds($ribu) . ' Ribu';
            }
            $angka = fmod($angka, 1000);
        }

        if ($angka > 0) {
            $parts[] = self::convertHundreds((int) $angka);
        }

        return implode(' ', $parts);
    }

    private static function convertHundreds(int $angka): string
    {
        $hasil = '';

        if ($angka < 12) {
            $hasil = self::$satuan[$angka];
        } elseif ($angka < 20) {
            $hasil = self::$satuan[$angka - 10] . ' Belas';
        } elseif ($angka < 100) {
            $puluh = intdiv($angka, 10);
            $sisa = $angka % 10;
            $hasil = self::$satuan[$puluh] . ' Puluh' . ($sisa > 0 ? ' ' . self::$satuan[$sisa] : '');
        } elseif ($angka < 200) {
            $sisa = $angka - 100;
            $hasil = 'Seratus' . ($sisa > 0 ? ' ' . self::convertHundreds($sisa) : '');
        } elseif ($angka < 1000) {
            $ratus = intdiv($angka, 100);
            $sisa = $angka % 100;
            $hasil = self::$satuan[$ratus] . ' Ratus' . ($sisa > 0 ? ' ' . self::convertHundreds($sisa) : '');
        }

        return trim($hasil);
    }
}
