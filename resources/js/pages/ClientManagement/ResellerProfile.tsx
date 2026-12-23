import { Head, Link } from '@inertiajs/react';
import {
    Activity,
    AlertTriangle,
    ArrowRight,
    BellRing,
    CableLink,
    ChevronLeft,
    Clock,
    FileText,
    MapPin,
    Network,
    Phone,
    User,
    Zap,
} from '@/components/icons';
import { useState, type ComponentType, type ReactNode } from 'react';
import AppLayout from '@/layouts/AppLayout';

type Row = Record<string, string | number | null>;

interface Section {
    total: number;
    rows: Row[];
}

type SectionKey =
    | 'metros'
    | 'aktivasi'
    | 'interkoneksi'
    | 'tickets'
    | 'reminders'
    | 'purchaseOrders'
    | 'perubahanData'
    | 'pemutusan'
    | 'invoices';

interface TimelineEvent {
    type: string;
    section: SectionKey;
    title: string;
    status: string | null;
    date: string;
}

interface Props {
    reseller: {
        id: number;
        code: string | null;
        name: string | null;
        full_name: string | null;
        owner_name: string | null;
        nik: string | null;
        npwp: string | null;
        nib: string | null;
        phone: string | null;
        address: string | null;
    };
    profile: {
        matchTerms: string[];
        summary: {
            metro_links: number | null;
            aktivasi: number | null;
            total_tickets: number | null;
            open_tickets: number | null;
            mttr_minutes: number | null;
            open_reminders: number | null;
            purchase_orders: number | null;
        };
        sections: Partial<Record<SectionKey, Section>>;
        timeline: TimelineEvent[];
    };
}

interface Column {
    key: string;
    label: string;
    render?: (row: Row) => ReactNode;
}

interface SectionConfig {
    title: string;
    href: string;
    icon: ComponentType<{ className?: string }>;
    columns: Column[];
}

type TabKey = 'overview' | 'services' | 'incidents' | 'documents';

const TABS: { key: TabKey; label: string; sections: SectionKey[] }[] = [
    { key: 'overview', label: 'Ringkasan', sections: [] },
    { key: 'services', label: 'Layanan', sections: ['metros', 'aktivasi', 'interkoneksi'] },
    { key: 'incidents', label: 'Gangguan', sections: ['tickets', 'reminders'] },
    { key: 'documents', label: 'Dokumen & Request', sections: ['purchaseOrders', 'perubahanData', 'pemutusan', 'invoices'] },
];

const formatDuration = (minutes: number | null | undefined): string => {
    if (minutes === null || minutes === undefined) return '-';
    if (minutes < 60) return `${minutes} mnt`;
    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;
    if (hours < 24) return rest ? `${hours} j ${rest} mnt` : `${hours} jam`;
    const days = Math.floor(hours / 24);
    const restHours = hours % 24;
    return restHours ? `${days} h ${restHours} j` : `${days} hari`;
};

const statusTone = (status: string | number | null | undefined): string => {
    const value = String(status ?? '').toLowerCase();
    if (!value) return 'bg-[#f3f4f6] text-[#4b5563] border-[#e5e7eb]';
    if (['closed', 'aktif', 'active', 'lunas', 'approved', 'selesai', 'done'].some((s) => value.includes(s))) {
        return 'bg-emerald-50 text-emerald-700 border-emerald-200';
    }
    if (['open', 'progress', 'pending', 'proses', 'belum'].some((s) => value.includes(s))) {
        return 'bg-amber-50 text-amber-700 border-amber-200';
    }
    if (['dismantle', 'terminate', 'reject', 'batal', 'putus'].some((s) => value.includes(s))) {
        return 'bg-rose-50 text-rose-700 border-rose-200';
    }
    return 'bg-sky-50 text-sky-700 border-sky-200';
};

function StatusBadge({ value }: { value: string | number | null | undefined }) {
    if (value === null || value === undefined || value === '') return <span className="text-[#70747d]">-</span>;
    return (
        <span className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold capitalize ${statusTone(value)}`}>
            {value}
        </span>
    );
}

const text = (key: string) => (row: Row): ReactNode => row[key] ?? '-';

const SECTIONS: Record<SectionKey, SectionConfig> = {
    metros: {
        title: 'Link Metro',
        href: '/daftar-metro',
        icon: Network,
        columns: [
            { key: 'nama_metro', label: 'Metro' },
            { key: 'id_metro', label: 'ID Metro', render: (r) => <span className="font-mono">{r.id_metro ?? '-'}</span> },
            { key: 'site_metro', label: 'Site' },
            { key: 'kapasitas_metro', label: 'Kapasitas' },
            { key: 'status_metro', label: 'Status', render: (r) => <StatusBadge value={r.status_metro} /> },
            { key: 'date', label: 'Aktivasi' },
        ],
    },
    aktivasi: {
        title: 'Aktivasi Layanan',
        href: '/aktivasi-client',
        icon: Zap,
        columns: [
            { key: 'nama_layanan', label: 'Layanan' },
            { key: 'kapasitas_layanan', label: 'Kapasitas' },
            { key: 'vlan_id', label: 'VLAN', render: (r) => <span className="font-mono">{r.vlan_id ?? '-'}</span> },
            { key: 'nama_metro', label: 'Metro' },
            { key: 'site_metro', label: 'Site' },
            { key: 'date', label: 'Tanggal Aktivasi' },
        ],
    },
    interkoneksi: {
        title: 'Interkoneksi Data Center',
        href: '/data-interkoneksi',
        icon: CableLink,
        columns: [
            { key: 'label_interkoneksi', label: 'Label', render: (r) => <span className="font-mono">{r.label_interkoneksi ?? '-'}</span> },
            { key: 'dest_interkoneksi', label: 'Destinasi' },
            { key: 'kapasitas_interkoneksi', label: 'Kapasitas' },
            { key: 'status_interkoneksi', label: 'Status', render: (r) => <StatusBadge value={r.status_interkoneksi} /> },
            { key: 'date', label: 'Tanggal' },
        ],
    },
    tickets: {
        title: 'Riwayat Gangguan (Reseller Logs)',
        href: '/activity-logs',
        icon: AlertTriangle,
        columns: [
            { key: 'date', label: 'Mulai' },
            { key: 'nomor_ticket', label: 'Tiket', render: (r) => <span className="font-mono">{r.nomor_ticket ?? '-'}</span> },
            { key: 'issue_category', label: 'Kategori' },
            { key: 'nama_metro', label: 'Metro' },
            {
                key: 'issue_description',
                label: 'Deskripsi',
                render: (r) => (
                    <span className="block max-w-[260px] truncate mx-auto" title={String(r.issue_description ?? '')}>
                        {r.issue_description ?? '-'}
                    </span>
                ),
            },
            { key: 'duration', label: 'Durasi', render: (r) => formatDuration(r.duration as number | null) },
            { key: 'status_report', label: 'Status', render: (r) => <StatusBadge value={r.status_report} /> },
        ],
    },
    reminders: {
        title: 'Reminder Follow-Up Metro',
        href: '/metro-reminders',
        icon: BellRing,
        columns: [
            { key: 'date', label: 'Mulai' },
            { key: 'nomor_tiket', label: 'Tiket', render: (r) => <span className="font-mono">{r.nomor_tiket ?? '-'}</span> },
            { key: 'nama_metro', label: 'Metro' },
            {
                key: 'deskripsi_kendala',
                label: 'Kendala',
                render: (r) => (
                    <span className="block max-w-[260px] truncate mx-auto" title={String(r.deskripsi_kendala ?? '')}>
                        {r.deskripsi_kendala ?? '-'}
                    </span>
                ),
            },
            { key: 'notification_count', label: 'Notifikasi' },
            { key: 'status', label: 'Status', render: (r) => <StatusBadge value={r.status} /> },
        ],
    },
    purchaseOrders: {
        title: 'Purchase Order',
        href: '/purchase-orders',
        icon: FileText,
        columns: [
            { key: 'date', label: 'Tanggal' },
            { key: 'jenis_po', label: 'Jenis' },
            { key: 'nama_vendor', label: 'Vendor' },
            { key: 'kapasitas_po', label: 'Kapasitas' },
            { key: 'monthly_po', label: 'Bulanan' },
            { key: 'status', label: 'Status', render: (r) => <StatusBadge value={r.status} /> },
            {
                key: 'print',
                label: 'PDF',
                render: (r) => (
                    <a href={`/print-purchase-order/${r.id}`} target="_blank" rel="noreferrer" className="text-[#2142e7] hover:underline">
                        Cetak
                    </a>
                ),
            },
        ],
    },
    perubahanData: {
        title: 'Perubahan Data Pelanggan (FPDP)',
        href: '/perubahan-data-pelanggan',
        icon: User,
        columns: [
            { key: 'date', label: 'Dibuat' },
            { key: 'nomor_form', label: 'Nomor Form', render: (r) => <span className="font-mono">{r.nomor_form ?? '-'}</span> },
            { key: 'nama_pelanggan_lama', label: 'Nama Lama' },
            { key: 'nama_pelanggan_baru', label: 'Nama Baru' },
            { key: 'tanggal_efektif', label: 'Efektif' },
            { key: 'status', label: 'Status', render: (r) => <StatusBadge value={r.status} /> },
            {
                key: 'print',
                label: 'PDF',
                render: (r) => (
                    <a href={`/print-fpdp/${r.id}`} target="_blank" rel="noreferrer" className="text-[#2142e7] hover:underline">
                        Cetak
                    </a>
                ),
            },
        ],
    },
    pemutusan: {
        title: 'Pemutusan Layanan',
        href: '/pemutusan-layanan',
        icon: AlertTriangle,
        columns: [
            { key: 'date', label: 'Terminate' },
            { key: 'no_surat', label: 'No. Surat', render: (r) => <span className="font-mono">{r.no_surat ?? '-'}</span> },
            { key: 'jenis_layanan', label: 'Layanan' },
            { key: 'kecepatan', label: 'Kecepatan' },
            { key: 'alasan', label: 'Alasan' },
            {
                key: 'print',
                label: 'PDF',
                render: (r) => (
                    <a href={`/print-pemutusan-layanan/${r.id}`} target="_blank" rel="noreferrer" className="text-[#2142e7] hover:underline">
                        Cetak
                    </a>
                ),
            },
        ],
    },
    invoices: {
        title: 'Invoice Pembelian',
        href: '/invoice-pembelian',
        icon: FileText,
        columns: [
            { key: 'date', label: 'Tanggal' },
            { key: 'id', label: 'No.', render: (r) => <span className="font-mono">#{r.id}</span> },
            {
                key: 'total_pembelian',
                label: 'Total',
                render: (r) =>
                    r.total_pembelian !== null && r.total_pembelian !== ''
                        ? `Rp ${Number(r.total_pembelian).toLocaleString('id-ID')}`
                        : '-',
            },
            { key: 'status_pembayaran', label: 'Pembayaran', render: (r) => <StatusBadge value={r.status_pembayaran} /> },
            {
                key: 'print',
                label: 'PDF',
                render: (r) => (
                    <a href={`/print-invoice-pembelian/${r.id}`} target="_blank" rel="noreferrer" className="text-[#2142e7] hover:underline">
                        Cetak
                    </a>
                ),
            },
        ],
    },
};

function StatCard({ label, value, hint, tone = 'text-[#111827]' }: { label: string; value: ReactNode; hint?: string; tone?: string }) {
    return (
        <div className="arcade-card p-4">
            <p className="text-[11px] text-[#70747d]">{label}</p>
            <p className={`mt-1 text-xl font-bold ${tone}`}>{value}</p>
            {hint && <p className="mt-0.5 text-[10px] text-[#70747d]">{hint}</p>}
        </div>
    );
}

function SectionTable({ sectionKey, section, searchTerm }: { sectionKey: SectionKey; section: Section; searchTerm: string }) {
    const config = SECTIONS[sectionKey];
    const Icon = config.icon;

    return (
        <div className="arcade-card">
            <div className="px-5 py-3.5 border-b border-[#e5e7eb] flex items-center justify-between gap-3">
                <div className="flex items-center gap-2">
                    <Icon className="h-4 w-4 text-[#2142e7]" />
                    <h3 className="text-[13px] font-semibold text-[#111827]">{config.title}</h3>
                    <span className="rounded-full bg-[#f3f4f6] px-2 py-0.5 text-[10px] font-semibold text-[#4b5563]">
                        {section.total}
                    </span>
                </div>
                <Link
                    href={`${config.href}?search=${encodeURIComponent(searchTerm)}`}
                    className="inline-flex items-center gap-1 text-[11px] font-medium text-[#2142e7] hover:underline"
                >
                    Buka modul <ArrowRight className="h-3 w-3" />
                </Link>
            </div>
            <div className="overflow-x-auto">
                <table className="w-full text-xs text-center">
                    <thead className="bg-[#f9fafb] border-b border-[#e5e7eb] text-[#4b5563]">
                        <tr>
                            {config.columns.map((col) => (
                                <th key={col.key} className="px-3 py-2.5 font-semibold whitespace-nowrap">
                                    {col.label}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-[#e5e7eb]">
                        {section.rows.length === 0 ? (
                            <tr>
                                <td colSpan={config.columns.length} className="px-4 py-8 text-center text-[#70747d]">
                                    Belum ada data terkait pelanggan ini.
                                </td>
                            </tr>
                        ) : (
                            section.rows.map((row) => (
                                <tr key={String(row.id)} className="hover:bg-[#f9fafb]">
                                    {config.columns.map((col) => (
                                        <td key={col.key} className="px-3 py-2.5 text-[#374151]">
                                            {(col.render ?? text(col.key))(row)}
                                        </td>
                                    ))}
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>
            {section.total > section.rows.length && (
                <p className="px-5 py-2.5 border-t border-[#e5e7eb] text-[11px] text-[#70747d]">
                    Menampilkan {section.rows.length} dari {section.total} data terbaru.
                </p>
            )}
        </div>
    );
}

function Timeline({ events }: { events: TimelineEvent[] }) {
    return (
        <div className="arcade-card">
            <div className="px-5 py-3.5 border-b border-[#e5e7eb] flex items-center gap-2">
                <Activity className="h-4 w-4 text-[#2142e7]" />
                <h3 className="text-[13px] font-semibold text-[#111827]">Aktivitas Terbaru</h3>
            </div>
            {events.length === 0 ? (
                <p className="px-5 py-8 text-center text-xs text-[#70747d]">Belum ada aktivitas tercatat.</p>
            ) : (
                <ol className="px-5 py-4 space-y-3">
                    {events.map((event, index) => (
                        <li key={`${event.section}-${index}`} className="flex gap-3">
                            <div className="flex flex-col items-center">
                                <span className="mt-1 h-2 w-2 rounded-full bg-[#2142e7]" />
                                {index < events.length - 1 && <span className="mt-1 w-px flex-1 bg-[#e5e7eb]" />}
                            </div>
                            <div className="flex-1 pb-1">
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="text-[10px] font-semibold uppercase tracking-wide text-[#2142e7]">{event.type}</span>
                                    <span className="text-[10px] text-[#70747d] inline-flex items-center gap-1">
                                        <Clock className="h-3 w-3" /> {event.date}
                                    </span>
                                    {event.status && <StatusBadge value={event.status} />}
                                </div>
                                <p className="mt-0.5 text-xs text-[#111827]">{event.title || '-'}</p>
                            </div>
                        </li>
                    ))}
                </ol>
            )}
        </div>
    );
}

function stripLeadingCode(value: string | null, code: string | null): string {
    const raw = (value ?? '').trim();
    const prefix = (code ?? '').trim();
    if (!raw || !prefix) return raw;
    const escaped = prefix.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    return raw.replace(new RegExp(`^${escaped}[\\s\\-–—_:]*`, 'i'), '').trim() || raw;
}

function IdentityCard({ reseller }: { reseller: Props['reseller'] }) {
    const [showLegal, setShowLegal] = useState(false);
    const cleanedFullName = stripLeadingCode(reseller.full_name, reseller.code);
    const cleanedShortName = stripLeadingCode(reseller.name, reseller.code);
    const displayName = cleanedFullName || cleanedShortName || 'Tanpa Nama';
    const showAlias =
        Boolean(cleanedShortName) &&
        cleanedShortName.toLowerCase() !== displayName.toLowerCase();
    const initials = displayName
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0]?.toUpperCase())
        .join('');
    const category = reseller.code?.toUpperCase().startsWith('COR') ? 'Corporate' : reseller.code?.toUpperCase().startsWith('SUB') ? 'Sub-Reseller' : null;

    return (
        <div className="arcade-card p-5">
            <div className="flex flex-col md:flex-row md:items-start gap-4">
                <div className="h-14 w-14 shrink-0 rounded-2xl bg-[#2142e7] text-white flex items-center justify-center text-lg font-bold">
                    {initials || '?'}
                </div>
                <div className="flex-1 min-w-0">
                    <div className="flex flex-wrap items-center gap-2">
                        <h2 className="text-lg font-bold text-[#111827] tracking-[-0.015em]">{displayName}</h2>
                        {reseller.code && (
                            <span className="rounded-full bg-[#2142e7]/10 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-[#2142e7]">
                                {reseller.code}
                            </span>
                        )}
                        {category && (
                            <span className="rounded-full bg-[#f3f4f6] px-2.5 py-0.5 text-[11px] font-semibold text-[#4b5563]">{category}</span>
                        )}
                    </div>
                    {showAlias && (
                        <p className="mt-0.5 text-xs text-[#70747d]">Alias: {cleanedShortName}</p>
                    )}
                    <div className="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div className="flex items-start gap-2">
                            <User className="h-3.5 w-3.5 mt-0.5 text-[#70747d]" />
                            <div>
                                <p className="text-[10px] text-[#70747d]">Pemilik</p>
                                <p className="font-medium text-[#111827]">{reseller.owner_name || '-'}</p>
                            </div>
                        </div>
                        <div className="flex items-start gap-2">
                            <Phone className="h-3.5 w-3.5 mt-0.5 text-[#70747d]" />
                            <div>
                                <p className="text-[10px] text-[#70747d]">Telepon</p>
                                <p className="font-medium text-[#111827]">{reseller.phone || '-'}</p>
                            </div>
                        </div>
                        <div className="flex items-start gap-2">
                            <MapPin className="h-3.5 w-3.5 mt-0.5 text-[#70747d]" />
                            <div>
                                <p className="text-[10px] text-[#70747d]">Alamat</p>
                                <p className="font-medium text-[#111827]">{reseller.address || '-'}</p>
                            </div>
                        </div>
                    </div>
                    <div className="mt-3">
                        <button
                            type="button"
                            onClick={() => setShowLegal((prev) => !prev)}
                            className="text-[11px] font-medium text-[#2142e7] hover:underline"
                        >
                            {showLegal ? 'Sembunyikan' : 'Tampilkan'} NIK / NPWP / NIB
                        </button>
                        {showLegal && (
                            <div className="mt-2 grid grid-cols-1 sm:grid-cols-3 gap-2 font-mono text-[11px] text-[#374151]">
                                <span>NIK: {reseller.nik || '-'}</span>
                                <span>NPWP: {reseller.npwp || '-'}</span>
                                <span>NIB: {reseller.nib || '-'}</span>
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}

export default function ResellerProfile({ reseller, profile }: Props) {
    const [activeTab, setActiveTab] = useState<TabKey>('overview');
    const { summary, sections, timeline, matchTerms } = profile;
    const searchTerm = reseller.full_name || reseller.name || reseller.code || '';
    const visibleTabs = TABS.filter((tab) => tab.key === 'overview' || tab.sections.some((key) => sections[key]));
    const activeSections = TABS.find((tab) => tab.key === activeTab)?.sections ?? [];
    const valueOrLock = (value: number | null) => (value === null ? '—' : value);

    return (
        <AppLayout title="Profil 360° Pelanggan">
            <Head title={`Profil 360° · ${searchTerm || 'Pelanggan'}`} />

            <div className="space-y-4">
                <div className="flex items-center justify-between gap-2">
                    <Link href="/data-reseller" className="inline-flex items-center gap-1 text-xs font-medium text-[#4b5563] hover:text-[#111827]">
                        <ChevronLeft className="h-3.5 w-3.5" /> Kembali ke Data Reseller
                    </Link>
                    <p className="text-[11px] text-[#70747d]">
                        Dicocokkan berdasarkan: {matchTerms.length ? matchTerms.join(', ') : 'tidak ada (nama/kode kosong)'}
                    </p>
                </div>

                <IdentityCard reseller={reseller} />

                <div className="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3">
                    <StatCard label="Link Metro" value={valueOrLock(summary.metro_links)} />
                    <StatCard label="Aktivasi Layanan" value={valueOrLock(summary.aktivasi)} />
                    <StatCard
                        label="Gangguan Open"
                        value={valueOrLock(summary.open_tickets)}
                        tone={summary.open_tickets ? 'text-amber-600' : 'text-[#111827]'}
                        hint={summary.total_tickets !== null ? `dari ${summary.total_tickets} total tiket` : undefined}
                    />
                    <StatCard label="MTTR (Closed)" value={formatDuration(summary.mttr_minutes)} hint="Rata-rata durasi perbaikan" />
                    <StatCard
                        label="Reminder Open"
                        value={valueOrLock(summary.open_reminders)}
                        tone={summary.open_reminders ? 'text-rose-600' : 'text-[#111827]'}
                    />
                    <StatCard label="Purchase Order" value={valueOrLock(summary.purchase_orders)} />
                </div>

                <div className="flex flex-wrap gap-1 rounded-[12px] bg-[#f3f4f6] p-1 w-fit">
                    {visibleTabs.map((tab) => (
                        <button
                            key={tab.key}
                            type="button"
                            onClick={() => setActiveTab(tab.key)}
                            className={`h-8 px-3.5 rounded-[9px] text-xs font-semibold transition-all ${
                                activeTab === tab.key ? 'bg-white text-[#111827] shadow-xs' : 'text-[#4b5563] hover:text-[#111827]'
                            }`}
                        >
                            {tab.label}
                        </button>
                    ))}
                </div>

                {activeTab === 'overview' ? (
                    <div className="grid grid-cols-1 xl:grid-cols-3 gap-4">
                        <div className="xl:col-span-2 space-y-4">
                            {sections.metros && <SectionTable sectionKey="metros" section={sections.metros} searchTerm={searchTerm} />}
                            {sections.tickets && (
                                <SectionTable
                                    sectionKey="tickets"
                                    section={{ total: sections.tickets.total, rows: sections.tickets.rows.slice(0, 5) }}
                                    searchTerm={searchTerm}
                                />
                            )}
                        </div>
                        <Timeline events={timeline} />
                    </div>
                ) : (
                    <div className="space-y-4">
                        {activeSections.map((key) => {
                            const section = sections[key];
                            return section ? <SectionTable key={key} sectionKey={key} section={section} searchTerm={searchTerm} /> : null;
                        })}
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
