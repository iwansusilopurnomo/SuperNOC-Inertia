<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\DaftarAktivasiClient;
use App\Models\DataCenterVisit;
use App\Models\KunjunganPerusahaan;
use App\Models\MetroFollowUpReminder;
use App\Models\PemasanganEndUser;
use App\Models\User;
use Illuminate\Support\Carbon;

class OperationalCalendarService
{
    private const SOURCE_PERMISSIONS = [
        'dc_visit' => 'DataCenterVisit',
        'company_visit' => 'KunjunganPerusahaan',
        'activation' => 'DaftarAktivasiClient',
        'end_user_install' => 'PemasanganEndUser',
        'metro_reminder' => 'MetroFollowUpReminder',
    ];

    private const EXCLUDED_AKTIVASI_SERVICES = [
        'po layanan baru',
        'po upgrade',
        'po downgrade',
    ];

    /** @return array{month:string,events:list<array>,counts:array<string,int>,sources:list<string>} */
    public function build(string $monthParam, User $viewer): array
    {
        $tz = 'Asia/Jakarta';
        $monthDate = preg_match('/^\d{4}-\d{2}$/', $monthParam)
            ? Carbon::createFromFormat('Y-m-d', "{$monthParam}-01", $tz)->startOfMonth()
            : Carbon::now($tz)->startOfMonth();

        $start = $monthDate->copy()->startOfMonth();
        $end = $monthDate->copy()->endOfMonth();

        $events = $this->loadManualEvents($start, $end);
        $allowedSources = ['manual'];

        foreach (array_keys(self::SOURCE_PERMISSIONS) as $source) {
            if (! $this->canView($viewer, $source)) {
                continue;
            }
            $allowedSources[] = $source;
            $events = array_merge($events, $this->loadSource($source, $start, $end, $tz));
        }

        usort($events, fn (array $a, array $b) => strcmp($a['date'] . ' ' . ($a['time'] ?? ''), $b['date'] . ' ' . ($b['time'] ?? '')));

        $counts = array_fill_keys($allowedSources, 0);
        foreach ($events as $event) {
            $counts[$event['source']] = ($counts[$event['source']] ?? 0) + 1;
        }

        return [
            'month' => $monthDate->format('Y-m'),
            'events' => $events,
            'counts' => $counts,
            'sources' => $allowedSources,
        ];
    }

    private function canView(User $viewer, string $source): bool
    {
        if ($viewer->hasRole('super_admin')) {
            return true;
        }

        $subject = self::SOURCE_PERMISSIONS[$source];

        return $viewer->can("ViewAny:{$subject}") || $viewer->can("View:{$subject}");
    }

    private function loadSource(string $source, Carbon $start, Carbon $end, string $tz): array
    {
        return match ($source) {
            'dc_visit' => $this->loadDcVisits($start, $end),
            'company_visit' => $this->loadCompanyVisits($start, $end),
            'activation' => $this->loadActivations($start, $end, $tz),
            'end_user_install' => $this->loadEndUserInstalls($start, $end, $tz),
            'metro_reminder' => $this->loadMetroReminders($start, $end, $tz),
        };
    }

    private function loadManualEvents(Carbon $start, Carbon $end): array
    {
        return CalendarEvent::query()
            ->with('creator:id,name')
            ->whereBetween('event_date', [$start->toDateString(), $end->toDateString()])
            ->get(['id', 'title', 'category', 'event_date', 'event_time', 'description', 'send_wa_reminder', 'wa_recipients', 'reminder_sent_at', 'created_by'])
            ->map(function (CalendarEvent $row) {
                $creator = $row->creator?->name;
                return [
                    'id' => "manual-{$row->id}",
                    'raw_id' => $row->id,
                    'source' => 'manual',
                    'title' => $row->title,
                    'category' => $row->category ?: 'Umum',
                    'date' => Carbon::parse($row->event_date)->format('Y-m-d'),
                    'time' => $row->event_time,
                    'status' => $row->category ?: 'Umum',
                    'subtitle' => $creator ? "Dibuat oleh: {$creator}" : null,
                    'detail' => $row->description,
                    'send_wa_reminder' => (bool) $row->send_wa_reminder,
                    'wa_recipients' => array_values((array) ($row->wa_recipients ?? [])),
                    'reminder_sent_at' => $row->reminder_sent_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') . ($row->reminder_sent_at ? ' WIB' : ''),
                    'url' => null,
                    'editable' => true,
                ];
            })
            ->all();
    }

    private function loadDcVisits(Carbon $start, Carbon $end): array
    {
        return DataCenterVisit::query()
            ->whereBetween('tanggal_kunjungan', [$start->toDateString(), $end->toDateString()])
            ->get(['id', 'nama_perusahaan', 'lokasi_datacenter', 'nama_rack', 'tujuan_kunjungan', 'tanggal_kunjungan', 'status_kunjungan'])
            ->map(function (DataCenterVisit $row) {
                $rack = is_array($row->nama_rack) ? implode(', ', $row->nama_rack) : (string) ($row->nama_rack ?? '');
                $company = $row->nama_perusahaan ?: 'Data Center Visit';
                return [
                    'id' => "dc_visit-{$row->id}",
                    'source' => 'dc_visit',
                    'title' => $company,
                    'date' => Carbon::parse($row->tanggal_kunjungan)->format('Y-m-d'),
                    'time' => null,
                    'status' => $row->status_kunjungan,
                    'subtitle' => trim(($row->lokasi_datacenter ?? '') . ($rack ? " · {$rack}" : '')),
                    'detail' => $row->tujuan_kunjungan,
                    'url' => '/data-center-visits?search=' . urlencode($company),
                ];
            })
            ->all();
    }

    private function loadCompanyVisits(Carbon $start, Carbon $end): array
    {
        return KunjunganPerusahaan::query()
            ->whereBetween('tanggal_kunjungan', [$start->toDateString(), $end->toDateString()])
            ->get(['id', 'nama_perusahaan', 'nama_teknisi', 'pic_perusahaan', 'tujuan_kunjungan', 'tanggal_kunjungan'])
            ->map(function (KunjunganPerusahaan $row) {
                $company = $row->nama_perusahaan ?: 'Kunjungan Perusahaan';
                return [
                    'id' => "company_visit-{$row->id}",
                    'source' => 'company_visit',
                    'title' => $company,
                    'date' => Carbon::parse($row->tanggal_kunjungan)->format('Y-m-d'),
                    'time' => null,
                    'status' => null,
                    'subtitle' => trim(($row->nama_teknisi ?? '') . ($row->pic_perusahaan ? " · PIC: {$row->pic_perusahaan}" : '')),
                    'detail' => $row->tujuan_kunjungan,
                    'url' => '/kunjungan-perusahaan?search=' . urlencode($company),
                ];
            })
            ->all();
    }

    private function loadActivations(Carbon $start, Carbon $end, string $tz): array
    {
        $excluded = self::EXCLUDED_AKTIVASI_SERVICES;
        $placeholders = implode(', ', array_fill(0, count($excluded), '?'));

        return DaftarAktivasiClient::query()
            ->whereNotNull('activation_date')
            ->whereBetween('activation_date', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->where(function ($q) use ($placeholders, $excluded) {
                $q->whereNull('nama_layanan')
                    ->orWhereRaw("LOWER(TRIM(nama_layanan)) NOT IN ({$placeholders})", $excluded);
            })
            ->get(['id', 'nama_pelanggan', 'nama_layanan', 'kapasitas_layanan', 'nama_metro', 'site_metro', 'activation_date'])
            ->map(function (DaftarAktivasiClient $row) use ($tz) {
                $dt = Carbon::parse($row->activation_date)->timezone($tz);
                $customer = $row->nama_pelanggan ?: 'Aktivasi Client';
                return [
                    'id' => "activation-{$row->id}",
                    'source' => 'activation',
                    'title' => $customer,
                    'date' => $dt->format('Y-m-d'),
                    'time' => $dt->format('H:i'),
                    'status' => null,
                    'subtitle' => trim(($row->nama_layanan ?? '') . ($row->kapasitas_layanan ? " · {$row->kapasitas_layanan}" : '')),
                    'detail' => trim(($row->nama_metro ?? '') . ($row->site_metro ? " · {$row->site_metro}" : '')) ?: null,
                    'url' => '/aktivasi-client?search=' . urlencode($customer),
                ];
            })
            ->all();
    }

    private function loadEndUserInstalls(Carbon $start, Carbon $end, string $tz): array
    {
        $rows = PemasanganEndUser::query()
            ->where(function ($q) use ($start, $end) {
                $q->whereBetween('request_enduser', [$start->toDateTimeString(), $end->toDateTimeString()])
                    ->orWhereBetween('active_enduser', [$start->toDateTimeString(), $end->toDateTimeString()]);
            })
            ->get(['id', 'nama_enduser', 'alamat_enduser', 'request_enduser', 'active_enduser', 'bulanan_enduser']);

        $events = [];
        foreach ($rows as $row) {
            $name = $row->nama_enduser ?: 'End User';
            $dateVal = $row->active_enduser ?: $row->request_enduser;
            if (! $dateVal) {
                continue;
            }
            $dt = Carbon::parse($dateVal)->timezone($tz);
            $events[] = [
                'id' => "end_user_install-{$row->id}",
                'source' => 'end_user_install',
                'title' => $name,
                'date' => $dt->format('Y-m-d'),
                'time' => $dt->format('H:i'),
                'status' => $row->active_enduser ? 'Aktif' : 'Request',
                'subtitle' => $row->alamat_enduser,
                'detail' => $row->bulanan_enduser ? "Bulanan: {$row->bulanan_enduser}" : null,
                'url' => '/pemasangan-end-user?search=' . urlencode($name),
            ];
        }

        return $events;
    }

    private function loadMetroReminders(Carbon $start, Carbon $end, string $tz): array
    {
        return MetroFollowUpReminder::query()
            ->whereNotNull('started_at')
            ->whereBetween('started_at', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->get(['id', 'nama_pelanggan', 'nama_metro', 'nomor_tiket', 'deskripsi_kendala', 'status', 'started_at'])
            ->map(function (MetroFollowUpReminder $row) use ($tz) {
                $dt = Carbon::parse($row->started_at)->timezone($tz);
                $label = trim(($row->nama_metro ?? '') . ($row->nama_pelanggan ? " · {$row->nama_pelanggan}" : '')) ?: 'Reminder Metro';
                return [
                    'id' => "metro_reminder-{$row->id}",
                    'source' => 'metro_reminder',
                    'title' => $label,
                    'date' => $dt->format('Y-m-d'),
                    'time' => $dt->format('H:i'),
                    'status' => $row->status,
                    'subtitle' => $row->nomor_tiket ? "Tiket: {$row->nomor_tiket}" : null,
                    'detail' => $row->deskripsi_kendala,
                    'url' => '/metro-reminders',
                ];
            })
            ->all();
    }
}
