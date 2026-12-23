<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLogs extends Model
{
    protected $fillable = [
        'nama_pelanggan',
        'issue_category',
        'issue_description',
        'time_start',
        'time_resolved',
        'rfo_sent_at',
        'duration',
        'has_change',
        'type',
        'nama_noc',
        'nama_router',
        'ip_router',
        'detail_perubahan',
        'action_repair',
        'analysis',
        'nama_metro',
        'site_metro',
        'status_report',
        'nomor_ticket',
    ];

    protected $casts = [
    'has_change'       => 'boolean',
    'nama_noc'         => 'array',
    'nama_router'      => 'array',
    'ip_router'        => 'array',
    'detail_perubahan' => 'array',
    'analysis'         => 'array',
    'time_start'       => 'datetime',
    'time_resolved'    => 'datetime',
    'rfo_sent_at'      => 'datetime',
];

    /**
     * Daftar nama metro standar dan konfigurasi pencarian / normalisasinya.
     */
    public static function getKnownMetros(): array
    {
        return [
            'iForte' => [
                'regex'  => '/i\s*forte/i',
                'search' => ['%iforte%', '%i forte%', '%iForte%', '%IFORTE%'],
            ],
            'FiberStar' => [
                'regex'  => '/mega\s*akses|persada|fiber\s*star|fiberstar|\bfs\b/i',
                'search' => ['%fiberstar%', '%fiber star%', '%fiber%star%', '%FiberStar%', '%fs%'],
            ],
            'ICON+' => [
                'regex'  => '/indonesia\s*comnets|comnets|icon/i',
                'search' => ['%icon%', '%ICON%', '%Icon%'],
            ],
            'TIS' => [
                'regex'  => '/trans\s*indonesia|superkoridor|\btis\b|^tis$/i',
                'search' => ['%tis%', '%TIS%', '%Tis%'],
            ],
            'Telkom' => [
                'regex'  => '/telekomunikasi\s*indonesia|telekomunikasi|telkom/i',
                'search' => ['%telkom%', '%TELKOM%', '%Telkom%'],
            ],
            'LintasArta' => [
                'regex'  => '/aplikanusa|lintas\s*arta|lintasarta|\bla\b/i',
                'search' => ['%lintasarta%', '%lintas arta%', '%lintas%arta%', '%LintasArta%', '%LINTASARTA%', '%la%'],
            ],
            'FMI' => [
                'regex'  => '/fiber\s*media|\bfmi\b|^fmi$/i',
                'search' => ['%fmi%', '%FMI%'],
            ],
            'Indosat' => [
                'regex'  => '/indosat|\bisat\b/i',
                'search' => ['%indosat%', '%isat%', '%INDOSAT%', '%ISAT%'],
            ],
            'HSP' => [
                'regex'  => '/parsaoran|global\s*datatrans|\bhsp\b|^hsp/i',
                'search' => ['%hsp%', '%HSP%'],
            ],
            'XL' => [
                'regex'  => '/xlsmart|^xl\b|\bxl\s*axiata\b|^xl$/i',
                'search' => ['%xl%', '%XL%'],
            ],
            'Rising8' => [
                'regex'  => '/rising\s*8|rising8/i',
                'search' => ['%rising8%', '%rising 8%', '%rising%8%', '%Rising8%'],
            ],
            'Moratel' => [
                'regex'  => '/ekamas|mora\s*republik|moratel/i',
                'search' => ['%moratel%', '%MORATEL%', '%Moratel%'],
            ],
            'Matrix' => [
                'regex'  => '/nap\s*info|lintas\s*nusa|matrix/i',
                'search' => ['%matrix%', '%MATRIX%', '%Matrix%'],
            ],
            'SEAX' => [
                'regex'  => '/\bseax\b|^seax$/i',
                'search' => ['%seax%', '%SEAX%'],
            ],
            'CBN' => [
                'regex'  => '/\bcbn\b|cyberindo/i',
                'search' => ['%cbn%', '%CBN%', '%cyberindo%'],
            ],
            'MVNet' => [
                'regex'  => '/mv\s*net|\bmvnet\b|\bmv\b/i',
                'search' => ['%mvnet%', '%mv net%', '%MVNET%', '%MV%'],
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
            if ($model->time_start && $model->time_resolved) {
                $start = \Carbon\Carbon::parse($model->time_start);
                $end = \Carbon\Carbon::parse($model->time_resolved);

                $model->duration = (int) floor($start->diffInSeconds($end) / 60);
            }

            if (isset($model->nama_metro)) {
                $model->nama_metro = static::normalizeNamaMetro($model->nama_metro);
            }
        });
    }
}
