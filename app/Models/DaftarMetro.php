<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DaftarMetro extends Model
{
    protected $fillable = [
        'nama_pelanggan',
        'nama_metro',
        'site_metro',
        'status_metro',
        'kapasitas_metro',
        'id_metro',
        'nama_sales',
        'aktivasi_metro',
        'alamat_originate',
        'alamat_terminate',
    ];

    /**
     * Daftar nama metro standar dalam format PT dan konfigurasi pencarian / normalisasinya.
     */
    public static function getKnownMetros(): array
    {
        return [
            'PT Aplikanusa Lintasarta' => [
                'short'  => 'LintasArta',
                'regex'  => '/aplikanusa|lintas\s*arta|lintasarta|\bla\b/i',
                'search' => ['%aplikanusa%', '%lintasarta%', '%lintas arta%', '%lintas%arta%', '%la%'],
            ],
            'PT iForte Solusi Infotek' => [
                'short'  => 'iForte',
                'regex'  => '/i\s*forte/i',
                'search' => ['%iforte%', '%i forte%'],
            ],
            'PT Mega Akses Persada' => [
                'short'  => 'FiberStar / Rising8',
                'regex'  => '/mega\s*akses|persada|fiber\s*star|fiberstar|rising\s*8|rising8/i',
                'search' => ['%mega%akses%', '%persada%', '%fiberstar%', '%fiber star%', '%rising8%', '%rising 8%'],
            ],
            'PT Indonesia Comnets Plus' => [
                'short'  => 'ICON+',
                'regex'  => '/indonesia\s*comnets|comnets|icon/i',
                'search' => ['%comnets%', '%icon%'],
            ],
            'PT Trans Indonesia Superkoridor' => [
                'short'  => 'TIS',
                'regex'  => '/trans\s*indonesia|superkoridor|\btis\b|^tis$/i',
                'search' => ['%superkoridor%', '%tis%'],
            ],
            'PT Telekomunikasi Indonesia' => [
                'short'  => 'Telkom',
                'regex'  => '/telekomunikasi\s*indonesia|telkom/i',
                'search' => ['%telekomunikasi%', '%telkom%'],
            ],
            'PT Fiber Media Indonesia' => [
                'short'  => 'FMI',
                'regex'  => '/fiber\s*media|\bfmi\b|^fmi$/i',
                'search' => ['%fiber%media%', '%fmi%'],
            ],
            'PT Indosat Tbk' => [
                'short'  => 'Indosat',
                'regex'  => '/indosat|\bisat\b/i',
                'search' => ['%indosat%', '%isat%'],
            ],
            'PT Parsaoran Global Datatrans' => [
                'short'  => 'HSP',
                'regex'  => '/parsaoran|global\s*datatrans|\bhsp\b|^hsp/i',
                'search' => ['%parsaoran%', '%datatrans%', '%hsp%'],
            ],
            'PT XLSMART Telecom Sejahtera Tbk' => [
                'short'  => 'XL',
                'regex'  => '/xlsmart|^xl\b|\bxl\s*axiata\b|^xl$/i',
                'search' => ['%xlsmart%', '%xl%'],
            ],
            'PT Ekamas Mora Republik Tbk' => [
                'short'  => 'Moratel',
                'regex'  => '/ekamas|mora\s*republik|moratel/i',
                'search' => ['%ekamas%', '%mora%republik%', '%moratel%'],
            ],
            'PT NAP Info Lintas Nusa' => [
                'short'  => 'Matrix',
                'regex'  => '/nap\s*info|lintas\s*nusa|matrix/i',
                'search' => ['%nap%info%', '%lintas%nusa%', '%matrix%'],
            ],
            'SEAX Global' => [
                'short'  => 'SEAX',
                'regex'  => '/seax/i',
                'search' => ['%seax%'],
            ],
            'CBN' => [
                'short'  => 'CBN',
                'regex'  => '/\bcbn\b|cyberindo/i',
                'search' => ['%cbn%', '%cyberindo%'],
            ],
            'MVNet' => [
                'short'  => 'MVNet',
                'regex'  => '/mv\s*net|\bmvnet\b|\bmv\b/i',
                'search' => ['%mvnet%', '%mv net%', '%mv%'],
            ],
        ];
    }

    public static function normalizeNamaMetro(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return $value;
        }

        $trimmed = trim($value);

        foreach (static::getKnownMetros() as $canonical => $config) {
            if (preg_match($config['regex'], $trimmed)) {
                return $canonical;
            }
        }

        return $trimmed;
    }

    public function setNamaMetroAttribute($value): void
    {
        $this->attributes['nama_metro'] = static::normalizeNamaMetro($value);
    }

    protected static function booted()
    {
        static::saving(function ($model) {
            if (isset($model->nama_metro)) {
                $model->nama_metro = static::normalizeNamaMetro($model->nama_metro);
            }
        });
    }
}
