<?php

namespace App\Models;

use App\Helpers\TerbilangHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kwitansi extends Model
{
    use HasFactory;

    protected $table = 'kwitansis';

    protected $fillable = [
        'nomor_kwitansi',
        'telah_terima_dari',
        'nominal_uang',
        'terbilang',
        'untuk_pembayaran',
        'tanggal',
        'tempat',
        'penandatangan',
        'pic_handle',
    ];

    protected $casts = [
        'nominal_uang' => 'decimal:2',
        'tanggal' => 'date',
    ];

    protected static function booted(): void
    {
        static::creating(function (Kwitansi $kwitansi) {
            if (empty($kwitansi->nomor_kwitansi)) {
                $kwitansi->nomor_kwitansi = static::generateNextNomor($kwitansi->tanggal);
            }
        });
    }

    /**
     * Generate sequential receipt number in format: xx/KWT/GMDP/tahunbulan
     */
    public static function generateNextNomor(?\DateTimeInterface $date = null): string
    {
        $carbon = $date ? \Carbon\Carbon::parse($date) : now();
        $tahunbulan = $carbon->format('Ym');

        $prefixPattern = '%/KWT/GMDP/' . $tahunbulan;
        $existing = static::where('nomor_kwitansi', 'like', $prefixPattern)
            ->pluck('nomor_kwitansi');

        $maxSeq = 0;
        foreach ($existing as $no) {
            if (preg_match('/^(\d+)\/KWT\/GMDP\/' . $tahunbulan . '$/i', trim($no), $matches)) {
                $seq = (int) $matches[1];
                if ($seq > $maxSeq) {
                    $maxSeq = $seq;
                }
            }
        }

        if ($maxSeq === 0) {
            $count = static::whereYear('tanggal', $carbon->year)
                ->whereMonth('tanggal', $carbon->month)
                ->count();
            $maxSeq = $count;
        }

        $nextSeq = $maxSeq + 1;
        $xx = str_pad((string) $nextSeq, 2, '0', STR_PAD_LEFT);

        return sprintf('%s/KWT/GMDP/%s', $xx, $tahunbulan);
    }

    /**
     * Get display receipt number (e.g. "No. : 01/KWT/GMDP/202610")
     */
    public function getDisplayNomorAttribute(): string
    {
        if (!empty($this->nomor_kwitansi)) {
            $num = trim($this->nomor_kwitansi);
            return stripos($num, 'no.') === 0 ? $num : 'No. : ' . $num;
        }

        $carbon = $this->tanggal ? \Carbon\Carbon::parse($this->tanggal) : ($this->created_at ?? now());
        $xx = str_pad((string) ($this->id ?: 1), 2, '0', STR_PAD_LEFT);
        return 'No. : ' . sprintf('%s/KWT/GMDP/%s', $xx, $carbon->format('Ym'));
    }

    /**
     * Get formatted nominal with rupiah suffix (e.g. "3.115.144,-")
     */
    public function getFormattedNominalAttribute(): string
    {
        return number_format((float) $this->nominal_uang, 0, ',', '.') . ',-';
    }

    /**
     * Get terbilang words, computing automatically if not explicitly saved
     */
    public function getTerbilangAttribute($value): string
    {
        if (!empty($value)) {
            return str_replace(',', '', $value);
        }

        return TerbilangHelper::make($this->nominal_uang);
    }

    /**
     * Get signature image filename based on pic_handle
     */
    public function getSignatureImageAttribute(): ?string
    {
        $pic = trim($this->pic_handle ?? '');

        return match ($pic) {
            'Mutiara Zahwa' => 'ttd-rara.png',
            'Lia Lestari'   => 'ttd-lia.png',
            'Yohana'        => 'ttd-rara.png', // pakai rara dlu
            default         => null,
        };
    }

    /**
     * Get effective signer name for display
     */
    public function getSignerNameAttribute(): string
    {
        return $this->pic_handle ?: ($this->penandatangan ?: 'Finance');
    }
}
