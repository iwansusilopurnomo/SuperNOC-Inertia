<?php

namespace App\Services;

use App\Models\ActivityLogs;
use App\Models\DaftarAktivasiClient;
use App\Models\DaftarMetro;
use App\Models\DataInterkoneksi;
use App\Models\InvoicePembelian;
use App\Models\MetroFollowUpReminder;
use App\Models\PemutusanLayananPelanggan;
use App\Models\PerubahanDataPelanggan;
use App\Models\PurchaseOrder;
use App\Models\Reseller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Aggregates every module record that belongs to one reseller/customer.
 *
 * Most modules store the customer as free text, so records are matched by the
 * reseller's name, full name, and code (case-insensitive substring match).
 */
class CustomerProfileService
{
    private const ROW_LIMIT = 50;

    private const TIMELINE_LIMIT = 8;

    private const MIN_TERM_LENGTH = 3;

    /** Legacy PO rows stored in daftar_aktivasi_clients are shown under Purchase Order instead. */
    private const EXCLUDED_AKTIVASI_SERVICES = [
        'po layanan baru',
        'po upgrade',
        'po downgrade',
    ];

    /** Section key => Spatie permission subject used to authorize it. */
    private const SECTION_PERMISSIONS = [
        'metros' => 'DaftarMetro',
        'aktivasi' => 'DaftarAktivasiClient',
        'interkoneksi' => 'DataInterkoneksi',
        'tickets' => 'ActivityLogs',
        'reminders' => 'MetroFollowUpReminder',
        'purchaseOrders' => 'PurchaseOrder',
        'perubahanData' => 'PerubahanDataPelanggan',
        'pemutusan' => 'PemutusanLayananPelanggan',
        'invoices' => 'InvoicePembelian',
    ];

    public function build(Reseller $reseller, User $viewer): array
    {
        $terms = $this->matchTerms($reseller);
        $sections = [];

        foreach (array_keys(self::SECTION_PERMISSIONS) as $section) {
            if ($this->canViewSection($viewer, $section)) {
                $sections[$section] = $this->loadSection($section, $reseller, $terms);
            }
        }

        return [
            'matchTerms' => $terms,
            'summary' => $this->summarize($sections, $terms),
            'sections' => $sections,
            'timeline' => $this->buildTimeline($sections),
        ];
    }

    /** @return list<string> */
    private function matchTerms(Reseller $reseller): array
    {
        $candidates = [$reseller->full_name, $reseller->name, $reseller->code];
        $terms = [];

        foreach ($candidates as $candidate) {
            $term = mb_strtolower(trim((string) $candidate));
            if (mb_strlen($term) >= self::MIN_TERM_LENGTH && ! in_array($term, $terms, true)) {
                $terms[] = $term;
            }
        }

        return $terms;
    }

    private function canViewSection(User $viewer, string $section): bool
    {
        if ($viewer->hasRole('super_admin')) {
            return true;
        }

        $subject = self::SECTION_PERMISSIONS[$section];

        return $viewer->can("ViewAny:{$subject}") || $viewer->can("View:{$subject}");
    }

    private function loadSection(string $section, Reseller $reseller, array $terms): array
    {
        return match ($section) {
            'metros' => $this->metros($terms),
            'aktivasi' => $this->aktivasi($terms),
            'interkoneksi' => $this->interkoneksi($terms),
            'tickets' => $this->tickets($terms),
            'reminders' => $this->reminders($terms),
            'purchaseOrders' => $this->purchaseOrders($terms),
            'perubahanData' => $this->perubahanData($reseller, $terms),
            'pemutusan' => $this->pemutusan($terms),
            'invoices' => $this->invoices($terms),
        };
    }

    /**
     * Restricts the query to rows whose given columns contain any match term.
     * Column names are internal constants, never user input.
     */
    private function whereMatches(Builder $query, array $columns, array $terms): Builder
    {
        if ($terms === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $nested) use ($columns, $terms) {
            foreach ($columns as $column) {
                foreach ($terms as $term) {
                    $nested->orWhereRaw("LOWER({$column}) LIKE ?", ["%{$term}%"]);
                }
            }
        });
    }

    /** @return array{total:int, rows:array} */
    private function paginateSection(Builder $query, string $orderColumn, callable $mapRow): array
    {
        $total = (clone $query)->count();
        $rows = $query
            ->orderByDesc($orderColumn)
            ->orderByDesc('id')
            ->limit(self::ROW_LIMIT)
            ->get()
            ->map($mapRow)
            ->values()
            ->all();

        return ['total' => $total, 'rows' => $rows];
    }

    private function metros(array $terms): array
    {
        $query = $this->whereMatches(DaftarMetro::query(), ['nama_pelanggan'], $terms);

        return $this->paginateSection($query, 'id', fn (DaftarMetro $row) => [
            'id' => $row->id,
            'nama_pelanggan' => $row->nama_pelanggan,
            'nama_metro' => $row->nama_metro,
            'site_metro' => $row->site_metro,
            'id_metro' => $row->id_metro,
            'kapasitas_metro' => $row->kapasitas_metro,
            'status_metro' => $row->status_metro,
            'date' => $this->formatDate($row->aktivasi_metro),
        ]);
    }

    private function aktivasi(array $terms): array
    {
        $excluded = self::EXCLUDED_AKTIVASI_SERVICES;
        $placeholders = implode(', ', array_fill(0, count($excluded), '?'));

        $aktivasiQuery = $this->whereMatches(DaftarAktivasiClient::query(), ['nama_pelanggan'], $terms)
            ->where(function (Builder $q) use ($placeholders, $excluded) {
                $q->whereNull('nama_layanan')
                    ->orWhereRaw("LOWER(TRIM(nama_layanan)) NOT IN ({$placeholders})", $excluded);
            })
            ->select(['id', 'slug', 'nama_pelanggan', 'nama_layanan', 'kapasitas_layanan', 'vlan_id', 'nama_metro', 'site_metro', 'activation_date']);

        $upgradeQuery = $this->whereMatches(ActivityLogs::query(), ['nama_pelanggan'], $terms)
            ->whereRaw("LOWER(TRIM(issue_category)) = 'upgrade'")
            ->select(['id', 'nama_pelanggan', 'issue_category', 'issue_description', 'nama_metro', 'site_metro', 'time_start']);

        $total = (clone $aktivasiQuery)->count() + (clone $upgradeQuery)->count();

        $aktivasiRows = $aktivasiQuery
            ->orderByDesc('activation_date')
            ->orderByDesc('id')
            ->limit(self::ROW_LIMIT)
            ->get()
            ->map(fn (DaftarAktivasiClient $row) => [
                'id' => $row->id,
                'nama_pelanggan' => $row->nama_pelanggan,
                'nama_layanan' => $row->nama_layanan,
                'kapasitas_layanan' => $row->kapasitas_layanan,
                'vlan_id' => $row->vlan_id,
                'nama_metro' => $row->nama_metro,
                'site_metro' => $row->site_metro,
                'date' => $this->formatDate($row->activation_date),
            ]);

        $upgradeRows = $upgradeQuery
            ->orderByDesc('time_start')
            ->orderByDesc('id')
            ->limit(self::ROW_LIMIT)
            ->get()
            ->map(fn (ActivityLogs $row) => [
                'id' => "upgrade-{$row->id}",
                'nama_pelanggan' => $row->nama_pelanggan,
                'nama_layanan' => $row->issue_category ?: 'Upgrade',
                'kapasitas_layanan' => $row->issue_description ?: null,
                'vlan_id' => null,
                'nama_metro' => $row->nama_metro,
                'site_metro' => $row->site_metro,
                'date' => $this->formatDate($row->time_start),
            ]);

        $rows = $aktivasiRows
            ->concat($upgradeRows)
            ->sortByDesc(fn (array $row) => $row['date'] ?? '')
            ->take(self::ROW_LIMIT)
            ->values()
            ->all();

        return ['total' => $total, 'rows' => $rows];
    }

    private function interkoneksi(array $terms): array
    {
        $query = $this->whereMatches(DataInterkoneksi::query(), ['nama_pelanggan', 'tenant_interkoneksi'], $terms);

        return $this->paginateSection($query, 'id', fn (DataInterkoneksi $row) => [
            'id' => $row->id,
            'label_interkoneksi' => $row->label_interkoneksi,
            'nama_pelanggan' => $row->nama_pelanggan,
            'dest_interkoneksi' => $row->dest_interkoneksi,
            'kapasitas_interkoneksi' => $row->kapasitas_interkoneksi,
            'status_interkoneksi' => $row->status_interkoneksi,
            'date' => $this->formatDate($row->tanggal_interkoneksi),
        ]);
    }

    private function tickets(array $terms): array
    {
        $query = $this->whereMatches(ActivityLogs::query(), ['nama_pelanggan'], $terms)
            ->select(['id', 'nama_pelanggan', 'nomor_ticket', 'issue_category', 'issue_description', 'nama_metro', 'time_start', 'time_resolved', 'duration', 'status_report']);

        return $this->paginateSection($query, 'time_start', fn (ActivityLogs $row) => [
            'id' => $row->id,
            'nama_pelanggan' => $row->nama_pelanggan,
            'nomor_ticket' => $row->nomor_ticket,
            'issue_category' => $row->issue_category,
            'issue_description' => $row->issue_description,
            'nama_metro' => $row->nama_metro,
            'duration' => $row->duration !== null ? (int) $row->duration : null,
            'status_report' => $row->status_report,
            'date' => $this->formatDate($row->time_start, true),
            'resolved_at' => $this->formatDate($row->time_resolved, true),
        ]);
    }

    private function reminders(array $terms): array
    {
        $query = $this->whereMatches(MetroFollowUpReminder::query(), ['nama_pelanggan'], $terms);

        return $this->paginateSection($query, 'started_at', fn (MetroFollowUpReminder $row) => [
            'id' => $row->id,
            'nomor_tiket' => $row->nomor_tiket,
            'nama_metro' => $row->nama_metro,
            'deskripsi_kendala' => $row->deskripsi_kendala,
            'status' => $row->status,
            'notification_count' => (int) $row->notification_count,
            'date' => $this->formatDate($row->started_at, true),
        ]);
    }

    private function purchaseOrders(array $terms): array
    {
        $query = $this->whereMatches(PurchaseOrder::query(), ['nama_pelanggan'], $terms);

        return $this->paginateSection($query, 'created_at', fn (PurchaseOrder $row) => [
            'id' => $row->id,
            'jenis_po' => $row->jenis_po,
            'nama_vendor' => $row->nama_vendor,
            'kapasitas_po' => $row->kapasitas_po,
            'alamat_lastmile' => $row->alamat_lastmile,
            'monthly_po' => $row->monthly_po,
            'status' => $row->status_po ?: $row->status,
            'date' => $this->formatDate($row->created_at),
        ]);
    }

    private function perubahanData(Reseller $reseller, array $terms): array
    {
        $query = PerubahanDataPelanggan::query()->where(function (Builder $nested) use ($reseller, $terms) {
            $nested->where('reseller_id', $reseller->id);
            if ($terms !== []) {
                $nested->orWhere(fn (Builder $byName) => $this->whereMatches($byName, ['nama_pelanggan_lama', 'nama_pelanggan_baru'], $terms));
            }
        });

        return $this->paginateSection($query, 'created_at', fn (PerubahanDataPelanggan $row) => [
            'id' => $row->id,
            'nomor_form' => $row->nomor_form,
            'nama_pelanggan_lama' => $row->nama_pelanggan_lama,
            'nama_pelanggan_baru' => $row->nama_pelanggan_baru,
            'status' => $row->status,
            'tanggal_efektif' => $this->formatDate($row->tanggal_efektif),
            'date' => $this->formatDate($row->created_at),
        ]);
    }

    private function pemutusan(array $terms): array
    {
        $query = $this->whereMatches(PemutusanLayananPelanggan::query(), ['nama_pelanggan'], $terms);

        return $this->paginateSection($query, 'tanggal_terminate', fn (PemutusanLayananPelanggan $row) => [
            'id' => $row->id,
            'no_surat' => $row->no_surat,
            'jenis_layanan' => $row->jenis_layanan,
            'kecepatan' => $row->kecepatan,
            'lokasi_pemasangan' => $row->lokasi_pemasangan,
            'alasan' => $row->alasan,
            'date' => $this->formatDate($row->tanggal_terminate),
        ]);
    }

    private function invoices(array $terms): array
    {
        $query = $this->whereMatches(InvoicePembelian::query(), ['nama_pelanggan'], $terms);

        return $this->paginateSection($query, 'tanggal_pembelian', fn (InvoicePembelian $row) => [
            'id' => $row->id,
            'total_pembelian' => $row->total_pembelian,
            'status_pembayaran' => $row->status_pembayaran,
            'keterangan_pembelian' => $row->keterangan_pembelian,
            'date' => $this->formatDate($row->tanggal_pembelian),
        ]);
    }

    private function summarize(array $sections, array $terms): array
    {
        $ticketStats = isset($sections['tickets']) ? $this->ticketStats($terms) : null;

        return [
            'metro_links' => $sections['metros']['total'] ?? null,
            'aktivasi' => $sections['aktivasi']['total'] ?? null,
            'total_tickets' => $ticketStats['total'] ?? null,
            'open_tickets' => $ticketStats['open'] ?? null,
            'mttr_minutes' => $ticketStats['mttr_minutes'] ?? null,
            'open_reminders' => isset($sections['reminders'])
                ? collect($sections['reminders']['rows'])->where('status', 'open')->count()
                : null,
            'purchase_orders' => $sections['purchaseOrders']['total'] ?? null,
        ];
    }

    /** @return array{total:int, open:int, mttr_minutes:?int} */
    private function ticketStats(array $terms): array
    {
        $base = $this->whereMatches(ActivityLogs::query(), ['nama_pelanggan'], $terms);

        $average = (clone $base)
            ->where('status_report', 'Closed')
            ->whereNotNull('duration')
            ->avg('duration');

        return [
            'total' => (clone $base)->count(),
            'open' => (clone $base)->where(fn (Builder $q) => $q->where('status_report', '!=', 'Closed')->orWhereNull('status_report'))->count(),
            'mttr_minutes' => $average !== null ? (int) round((float) $average) : null,
        ];
    }

    private function buildTimeline(array $sections): array
    {
        $describers = [
            'tickets' => fn (array $r) => ['Gangguan', trim(($r['issue_category'] ?? '') . ' · ' . ($r['nomor_ticket'] ?? '-'), ' ·'), $r['status_report'] ?? null],
            'aktivasi' => fn (array $r) => ['Aktivasi', trim(($r['nama_layanan'] ?? '-') . ' ' . ($r['kapasitas_layanan'] ?? '')), null],
            'metros' => fn (array $r) => ['Link Metro', trim(($r['nama_metro'] ?? '-') . ' · ' . ($r['id_metro'] ?? '-')), $r['status_metro'] ?? null],
            'purchaseOrders' => fn (array $r) => ['Purchase Order', trim(($r['jenis_po'] ?? 'PO') . ' · ' . ($r['nama_vendor'] ?? '-')), $r['status'] ?? null],
            'perubahanData' => fn (array $r) => ['Perubahan Data', $r['nomor_form'] ?? 'FPDP', $r['status'] ?? null],
            'pemutusan' => fn (array $r) => ['Pemutusan Layanan', trim(($r['jenis_layanan'] ?? '-') . ' · ' . ($r['alasan'] ?? '-')), null],
            'invoices' => fn (array $r) => ['Invoice', 'Invoice #' . $r['id'], $r['status_pembayaran'] ?? null],
        ];

        $events = [];
        foreach ($describers as $section => $describe) {
            foreach ($sections[$section]['rows'] ?? [] as $row) {
                if (empty($row['date'])) {
                    continue;
                }
                [$type, $title, $status] = $describe($row);
                $events[] = ['type' => $type, 'section' => $section, 'title' => $title, 'status' => $status, 'date' => $row['date']];
            }
        }

        usort($events, fn (array $a, array $b) => strcmp($b['date'], $a['date']));

        return array_slice($events, 0, self::TIMELINE_LIMIT);
    }

    private function formatDate(mixed $value, bool $withTime = false): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->format($withTime ? 'Y-m-d H:i' : 'Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
