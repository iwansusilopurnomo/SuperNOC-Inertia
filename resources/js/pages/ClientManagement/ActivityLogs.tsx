import { Head, router, useForm } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import {
    ChevronDown,
    Clock,
    Copy,
    Download,
    Eye,
    FileSpreadsheet,
    MapPin,
    Pencil,
    Plus,
    Search,
    Settings,
    Trash2,
    Upload,
    UserCircle,
    Wrench,
    X,
} from '@/components/icons';
import { useEffect, useRef, useState, type FormEvent } from 'react';
import { createPortal } from 'react-dom';
import { toast } from 'sonner';
import { copyTextToClipboard, formatResellerWaReport } from '@/lib/waReportTemplate';
import AppLayout from '@/layouts/AppLayout';
import DatePicker, { toLocalDateTimeInput } from '@/components/DatePicker';
import Modal from '@/components/Modal';
import Pagination from '@/components/Pagination';
import Select from '@/components/Select';
import type { Paginated } from '@/types';

type RepeaterItem = string | Record<string, string>;

interface ActivityLogRow {
    id: number;
    nama_pelanggan: string;
    issue_category: string;
    issue_description: string;
    time_start: string | null;
    time_resolved: string | null;
    rfo_sent_at: string | null;
    duration: number | null;
    has_change: boolean;
    nama_router: RepeaterItem[] | null;
    ip_router: RepeaterItem[] | null;
    detail_perubahan: RepeaterItem[] | null;
    nama_noc: string[] | string | null;
    action_repair: string | null;
    analysis: string[] | string | null;
    nama_metro: string | null;
    site_metro: string | null;
    status_report: 'Open' | 'Closed';
    nomor_ticket: string | null;
}

interface ResellerOption {
    value: string;
    label: string;
    code?: string | null;
}

interface Props {
    logs: Paginated<ActivityLogRow>;
    monthCounts: Record<string, number>;
    years: number[];
    knownMetros: string[];
    categories: string[];
    filters: {
        search: string;
        month: string;
        year: string;
        category: string;
        nama_metro: string;
        status: string;
        from: string;
        until: string;
        per_page: number;
    };
}

const monthTabs = [
    { key: 'all', label: 'Semua' },
    { key: '1', label: 'Jan' },
    { key: '2', label: 'Feb' },
    { key: '3', label: 'Mar' },
    { key: '4', label: 'Apr' },
    { key: '5', label: 'Mei' },
    { key: '6', label: 'Jun' },
    { key: '7', label: 'Jul' },
    { key: '8', label: 'Agu' },
    { key: '9', label: 'Sep' },
    { key: '10', label: 'Okt' },
    { key: '11', label: 'Nov' },
    { key: '12', label: 'Des' },
];

const metroNormalizers: Array<[RegExp, string]> = [
    [/i\s*forte/i, 'iForte'],
    [/mega\s*akses|persada|fiber\s*star|fiberstar|\bfs\b/i, 'FiberStar'],
    [/indonesia\s*comnets|comnets|icon/i, 'ICON+'],
    [/trans\s*indonesia|superkoridor|\btis\b|^tis$/i, 'TIS'],
    [/telekomunikasi\s*indonesia|telekomunikasi|telkom/i, 'Telkom'],
    [/aplikanusa|lintas\s*arta|lintasarta|\bla\b/i, 'LintasArta'],
    [/fiber\s*media|\bfmi\b|^fmi$/i, 'FMI'],
    [/indosat|\bisat\b/i, 'Indosat'],
    [/parsaoran|global\s*datatrans|\bhsp\b|^hsp/i, 'HSP'],
    [/xlsmart|^xl\b|\bxl\s*axiata\b|^xl$/i, 'XL'],
    [/rising\s*8|rising8/i, 'Rising8'],
    [/ekamas|mora\s*republik|moratel/i, 'Moratel'],
    [/nap\s*info|lintas\s*nusa|matrix/i, 'Matrix'],
    [/\bseax\b|^seax$/i, 'SEAX'],
    [/\bcbn\b|cyberindo/i, 'CBN'],
    [/mv\s*net|\bmvnet\b|\bmv\b/i, 'MVNet'],
];

function normalizeMetro(val: string): string {
    const trimmed = val.trim();
    if (!trimmed) return '';
    for (const [regex, canonical] of metroNormalizers) {
        if (regex.test(trimmed)) return canonical;
    }
    return trimmed;
}

function extractRepeaterStrings(items: RepeaterItem[] | null | undefined, key: string): string[] {
    if (!Array.isArray(items)) return [];
    return items
        .map((item) => {
            if (typeof item === 'string') return item;
            if (item && typeof item === 'object') {
                return item[key] ?? Object.values(item)[0] ?? '';
            }
            return '';
        })
        .filter((s) => s.trim() !== '');
}

function toInputDateTime(val: string | null): string {
    return toLocalDateTimeInput(val);
}

function computeDurationMinutes(start: string, end: string): string {
    if (!start || !end) return '';
    const s = new Date(start).getTime();
    const e = new Date(end).getTime();
    if (Number.isNaN(s) || Number.isNaN(e)) return '';
    return String(Math.max(0, Math.floor((e - s) / 60000)));
}

function formatDate(val: string | null): string {
    if (!val) return '-';
    const d = new Date(val);
    if (Number.isNaN(d.getTime())) return val;
    return d.toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

export default function ActivityLogs({
    logs,
    monthCounts,
    years,
    knownMetros,
    categories,
    filters,
}: Props) {
    const [search, setSearch] = useState(filters.search);
    const [filterOpen, setFilterOpen] = useState(
        Boolean(filters.year || filters.category || filters.nama_metro || filters.status || filters.from || filters.until)
    );
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<ActivityLogRow | null>(null);
    const [viewing, setViewing] = useState<ActivityLogRow | null>(null);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [importOpen, setImportOpen] = useState(false);
    const [metroExportOpen, setMetroExportOpen] = useState(false);
    const [metroExportParams, setMetroExportParams] = useState({
        nama_metro: filters.nama_metro || 'all',
        bulan_mulai: String(new Date().getMonth() + 1),
        tahun_mulai: String(new Date().getFullYear()),
        bulan_selesai: String(new Date().getMonth() + 1),
        tahun_selesai: String(new Date().getFullYear()),
    });
    const importForm = useForm<{ file: File | null }>({ file: null });

    // Searchable Reseller Combobox state
    const [resellerOpen, setResellerOpen] = useState(false);
    const [resellerQuery, setResellerQuery] = useState('');
    const [resellerOptions, setResellerOptions] = useState<ResellerOption[]>([]);
    const [resellerLoading, setResellerLoading] = useState(false);
    const [newCustomerMode, setNewCustomerMode] = useState(false);
    const [newCustomerName, setNewCustomerName] = useState('');
    const comboRef = useRef<HTMLDivElement>(null);

    const form = useForm({
        nama_pelanggan: '',
        issue_category: 'Metro-E',
        issue_description: '',
        time_start: '',
        time_resolved: '',
        rfo_sent_at: '',
        has_change: false,
        nama_router: [] as string[],
        ip_router: [] as string[],
        detail_perubahan: [] as string[],
        nama_noc: '',
        action_repair: '',
        analysis: '',
        nama_metro: '',
        site_metro: '',
        status_report: 'Open' as 'Open' | 'Closed',
        nomor_ticket: '',
    });

    // Close reseller dropdown on outside click
    useEffect(() => {
        if (!resellerOpen) return;
        const handleClick = (e: MouseEvent) => {
            if (comboRef.current && !comboRef.current.contains(e.target as Node)) {
                setResellerOpen(false);
            }
        };
        document.addEventListener('mousedown', handleClick);
        return () => document.removeEventListener('mousedown', handleClick);
    }, [resellerOpen]);

    // Fetch reseller options from cached backend endpoint
    useEffect(() => {
        if (!resellerOpen) return;
        const timer = setTimeout(async () => {
            setResellerLoading(true);
            try {
                const res = await fetch(
                    `/api-web/resellers/search?q=${encodeURIComponent(resellerQuery)}`,
                    { headers: { Accept: 'application/json' } }
                );
                if (res.ok) {
                    const data = await res.json();
                    setResellerOptions(data.options ?? []);
                }
            } finally {
                setResellerLoading(false);
            }
        }, 180);
        return () => clearTimeout(timer);
    }, [resellerQuery, resellerOpen]);

    const applyFilters = (overrides: Record<string, string | number> = {}) => {
        router.get(
            '/activity-logs',
            {
                search,
                month: filters.month,
                year: filters.year,
                category: filters.category,
                nama_metro: filters.nama_metro,
                status: filters.status,
                from: filters.from,
                until: filters.until,
                per_page: filters.per_page,
                ...overrides,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const toggleSelectAll = () => {
        if (selectedIds.length === logs.data.length) {
            setSelectedIds([]);
        } else {
            setSelectedIds(logs.data.map((r) => r.id));
        }
    };

    const toggleSelect = (id: number) => {
        setSelectedIds((prev) =>
            prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]
        );
    };

    const handleBulkDelete = async () => {
        if (selectedIds.length === 0) return;
        if (!(await confirmAction(`Hapus ${selectedIds.length} activity log yang dipilih?`))) return;
        router.post(
            '/activity-logs/bulk-delete',
            { ids: selectedIds },
            {
                preserveScroll: true,
                onSuccess: () => setSelectedIds([]),
            }
        );
    };

    const exportQueryString = new URLSearchParams(
        Object.entries({
            search,
            month: filters.month,
            year: filters.year,
            category: filters.category,
            nama_metro: filters.nama_metro,
            status: filters.status,
            from: filters.from,
            until: filters.until,
        }).filter(([, v]) => v !== '')
    ).toString();

    const openCreate = () => {
        setEditing(null);
        form.reset();
        form.setData({
            nama_pelanggan: '',
            issue_category: 'Metro-E',
            issue_description: '',
            time_start: '',
            time_resolved: '',
            rfo_sent_at: '',
            has_change: false,
            nama_router: [],
            ip_router: [],
            detail_perubahan: [],
            nama_noc: '',
            action_repair: '',
            analysis: '',
            nama_metro: '',
            site_metro: '',
            status_report: 'Open',
            nomor_ticket: '',
        });
        setResellerQuery('');
        setNewCustomerMode(false);
        setModalOpen(true);
    };

    const [menuState, setMenuState] = useState<{
        row: ActivityLogRow;
        top: number;
        left: number;
    } | null>(null);
    const menuRef = useRef<HTMLDivElement>(null);

    const openActionMenu = (e: React.MouseEvent<HTMLButtonElement>, row: ActivityLogRow) => {
        const rect = e.currentTarget.getBoundingClientRect();
        const menuW = 192;
        const left = Math.max(8, Math.min(window.innerWidth - menuW - 8, rect.right - menuW));
        const spaceBelow = window.innerHeight - rect.bottom;
        const top = spaceBelow < 180 ? Math.max(8, rect.top - 172) : rect.bottom + 6;
        setMenuState((prev) => (prev?.row.id === row.id ? null : { row, top, left }));
    };

    useEffect(() => {
        if (!menuState) return;
        const onDown = (ev: MouseEvent) => {
            if (menuRef.current && !menuRef.current.contains(ev.target as Node)) {
                setMenuState(null);
            }
        };
        const onScroll = () => setMenuState(null);
        document.addEventListener('mousedown', onDown);
        window.addEventListener('scroll', onScroll, true);
        window.addEventListener('resize', onScroll);
        return () => {
            document.removeEventListener('mousedown', onDown);
            window.removeEventListener('scroll', onScroll, true);
            window.removeEventListener('resize', onScroll);
        };
    }, [menuState]);

    const openEdit = (row: ActivityLogRow) => {
        setEditing(row);
        form.setData({
            nama_pelanggan: row.nama_pelanggan ?? '',
            issue_category: row.issue_category ?? 'Metro-E',
            issue_description: row.issue_description ?? '',
            time_start: toInputDateTime(row.time_start),
            time_resolved: toInputDateTime(row.time_resolved),
            rfo_sent_at: toInputDateTime(row.rfo_sent_at),
            has_change: Boolean(row.has_change),
            nama_router: extractRepeaterStrings(row.nama_router, 'nama_router'),
            ip_router: extractRepeaterStrings(row.ip_router, 'ip_router'),
            detail_perubahan: extractRepeaterStrings(row.detail_perubahan, 'detail_perubahan'),
            nama_noc: Array.isArray(row.nama_noc) ? row.nama_noc.join(', ') : (row.nama_noc ?? ''),
            action_repair: row.action_repair ?? '',
            analysis: Array.isArray(row.analysis) ? row.analysis.join(', ') : (row.analysis ?? ''),
            nama_metro: row.nama_metro ?? '',
            site_metro: row.site_metro ?? '',
            status_report: row.status_report === 'Closed' ? 'Closed' : 'Open',
            nomor_ticket: row.nomor_ticket ?? '',
        });
        setResellerQuery('');
        setNewCustomerMode(false);
        setModalOpen(true);
    };

    const openDuplicate = (row: ActivityLogRow) => {
        setEditing(null);
        form.setData({
            nama_pelanggan: '',
            issue_category: row.issue_category ?? 'Metro-E',
            issue_description: row.issue_description ?? '',
            time_start: toInputDateTime(row.time_start),
            time_resolved: toInputDateTime(row.time_resolved),
            rfo_sent_at: '',
            has_change: Boolean(row.has_change),
            nama_router: extractRepeaterStrings(row.nama_router, 'nama_router'),
            ip_router: extractRepeaterStrings(row.ip_router, 'ip_router'),
            detail_perubahan: extractRepeaterStrings(row.detail_perubahan, 'detail_perubahan'),
            nama_noc: Array.isArray(row.nama_noc) ? row.nama_noc.join(', ') : (row.nama_noc ?? ''),
            action_repair: row.action_repair ?? '',
            analysis: Array.isArray(row.analysis) ? row.analysis.join(', ') : (row.analysis ?? ''),
            nama_metro: row.nama_metro ?? '',
            site_metro: row.site_metro ?? '',
            status_report: row.status_report === 'Closed' ? 'Closed' : 'Open',
            nomor_ticket: '',
        });
        setResellerQuery('');
        setNewCustomerMode(false);
        setModalOpen(true);
        toast.info('Log disalin. Silakan ganti Nama Pelanggan & Jam lalu simpan.');
    };

    const resetFormForNew = () => {
        form.reset();
        form.setData({
            nama_pelanggan: '',
            issue_category: 'Metro-E',
            issue_description: '',
            time_start: '',
            time_resolved: '',
            rfo_sent_at: '',
            has_change: false,
            nama_router: [],
            ip_router: [],
            detail_perubahan: [],
            nama_noc: '',
            action_repair: '',
            analysis: '',
            nama_metro: '',
            site_metro: '',
            status_report: 'Open',
            nomor_ticket: '',
        });
        setResellerQuery('');
        setNewCustomerMode(false);
    };

    const submit = (e: FormEvent, createAnother = false) => {
        e.preventDefault();
        if (editing) {
            form.put(`/activity-logs/${editing.id}`, {
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post('/activity-logs', {
                preserveScroll: true,
                onSuccess: () => {
                    if (createAnother) {
                        resetFormForNew();
                    } else {
                        setModalOpen(false);
                    }
                },
            });
        }
    };

    const handleCopyWa = async (row: ActivityLogRow) => {
        const ok = await copyTextToClipboard(formatResellerWaReport(row));
        if (ok) {
            toast.success('Laporan WA berhasil disalin.');
        } else {
            toast.error('Gagal menyalin laporan WA.');
        }
    };

    const handleDelete = async (row: ActivityLogRow) => {
        if (!(await confirmAction(`Hapus log untuk "${row.nama_pelanggan}"?`))) return;
        router.delete(`/activity-logs/${row.id}`, { preserveScroll: true });
    };

    const updateRepeaterItem = (
        field: 'nama_router' | 'ip_router' | 'detail_perubahan',
        index: number,
        value: string
    ) => {
        const next = [...form.data[field]];
        next[index] = value;
        form.setData(field, next);
    };

    const addRepeaterItem = (field: 'nama_router' | 'ip_router' | 'detail_perubahan') => {
        form.setData(field, [...form.data[field], '']);
    };

    const removeRepeaterItem = (
        field: 'nama_router' | 'ip_router' | 'detail_perubahan',
        index: number
    ) => {
        form.setData(
            field,
            form.data[field].filter((_, i) => i !== index)
        );
    };

    const activeFilterCount = [
        filters.year,
        filters.category,
        filters.nama_metro,
        filters.status,
        filters.from,
        filters.until,
    ].filter(Boolean).length;

    const resetFilters = () => {
        setSearch('');
        router.get('/activity-logs', { month: filters.month, per_page: filters.per_page }, { preserveState: true, replace: true });
    };

    const computedDuration = computeDurationMinutes(form.data.time_start, form.data.time_resolved);

    return (
        <AppLayout title="Reseller Logs">
            <Head title="Reseller Logs" />

            <div className="space-y-4">
                {/* Month Tabs (Centered Arcade Pill Tab Switcher) */}
                <div className="flex justify-center overflow-x-auto pb-0.5">
                    <div className="arcade-tab-track inline-flex items-center gap-1 min-w-max">
                        {monthTabs.map((tab) => {
                            const active = filters.month === tab.key;
                            const count = monthCounts[tab.key] ?? 0;
                            return (
                                <button
                                    key={tab.key}
                                    type="button"
                                    onClick={() => applyFilters({ month: tab.key, page: 1 })}
                                    className={`inline-flex items-center gap-1.5 px-3 py-1.5 text-xs whitespace-nowrap transition-all ${
                                        active ? 'arcade-tab-active' : 'arcade-tab-inactive'
                                    }`}
                                >
                                    <span>{tab.label}</span>
                                    <span
                                        className={`rounded-full px-1.5 py-0.5 text-[10px] font-semibold ${
                                            active
                                                ? 'bg-[#2142e7]/10 text-[#2142e7]'
                                                : 'bg-white/80 text-[#70747d]'
                                        }`}
                                    >
                                        {count.toLocaleString('id-ID')}
                                    </span>
                                </button>
                            );
                        })}
                    </div>
                </div>

                {/* Main Card */}
                <div className="arcade-card">
                    {/* Header Row: Title + Primary/Secondary Actions */}
                    <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                        <div>
                            <h2 className="text-[15px] font-semibold text-[#111827] tracking-[-0.015em]">
                                Daftar Aktivitas Jaringan
                            </h2>
                            <p className="mt-0.5 text-xs text-[#70747d]">
                                Catatan gangguan reseller, durasi penanganan, RFO vendor, dan cetak laporan PDF.
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            {selectedIds.length > 0 && (
                                <button
                                    type="button"
                                    onClick={handleBulkDelete}
                                    className="arcade-btn-dark h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                                >
                                    <Trash2 className="h-3.5 w-3.5" />
                                    Hapus ({selectedIds.length})
                                </button>
                            )}
                            <a
                                href="/activity-logs/import-template"
                                className="arcade-btn-ghost h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                                title="Unduh template format Excel untuk import"
                            >
                                <Download className="h-3.5 w-3.5 text-emerald-600" />
                                Format Import
                            </a>
                            <button
                                type="button"
                                onClick={() => setImportOpen(true)}
                                className="arcade-btn-ghost h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                            >
                                <Upload className="h-3.5 w-3.5 text-[#2142e7]" />
                                Import Excel
                            </button>
                            <a
                                href={`/activity-logs/export?${exportQueryString}`}
                                className="arcade-btn-ghost h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                            >
                                <Download className="h-3.5 w-3.5 text-[#2142e7]" />
                                Export Excel
                            </a>
                            <button
                                type="button"
                                onClick={() => setMetroExportOpen(true)}
                                className="arcade-btn-ghost h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                            >
                                <FileSpreadsheet className="h-3.5 w-3.5 text-[#2142e7]" />
                                Export Metro
                            </button>
                            <button
                                type="button"
                                onClick={openCreate}
                                className="arcade-btn-primary h-9 px-4 text-xs inline-flex items-center gap-1.5"
                            >
                                <Plus className="h-4 w-4" />
                                Tambah Reports Baru
                            </button>
                        </div>
                    </div>

                    {/* Search & Filter Bar */}
                    <div className="px-5 py-3.5 bg-[#f9fafb]/60 border-b border-[#e5e7eb] space-y-3">
                        <div className="flex flex-wrap items-center justify-between gap-2.5">
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    applyFilters({ search, page: 1 });
                                }}
                                className="flex items-center gap-2 w-full sm:flex-1 sm:min-w-[260px] sm:max-w-lg"
                            >
                                <div className="relative flex-1">
                                    <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-[#70747d]" />
                                    <input
                                        type="text"
                                        value={search}
                                        onChange={(e) => setSearch(e.target.value)}
                                        placeholder="Cari pelanggan, NOC, deskripsi, metro, router, IP, tiket, status..."
                                        className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                    />
                                </div>
                                <button type="submit" className="arcade-btn-dark h-9 px-4 text-xs shrink-0">
                                    Cari
                                </button>
                            </form>

                            <div className="flex items-center gap-2">
                                <button
                                    type="button"
                                    onClick={() => setFilterOpen((v) => !v)}
                                    className={`h-9 px-3.5 rounded-[10px] text-xs font-medium inline-flex items-center gap-2 border transition-colors ${
                                        filterOpen || activeFilterCount > 0
                                            ? 'border-[#2142e7] bg-[#2142e7]/[0.06] text-[#2142e7]'
                                            : 'border-[#e5e7eb] bg-white text-[#374151] hover:bg-[#f3f4f6]'
                                    }`}
                                >
                                    <span>Filter Lanjutan</span>
                                    {activeFilterCount > 0 && (
                                        <span className="rounded-full bg-[#2142e7] px-1.5 py-0.5 text-[10px] font-semibold text-white">
                                            {activeFilterCount}
                                        </span>
                                    )}
                                    <ChevronDown
                                        className={`h-3.5 w-3.5 transition-transform ${filterOpen ? 'rotate-180' : ''}`}
                                    />
                                </button>

                                {(activeFilterCount > 0 || filters.search) && (
                                    <button
                                        type="button"
                                        onClick={resetFilters}
                                        className="h-9 px-3 rounded-[10px] text-xs font-medium text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"
                                    >
                                        Reset
                                    </button>
                                )}
                            </div>
                        </div>

                        {/* Collapsible Clean 6-Column Filter Grid */}
                        {filterOpen && (
                            <div className="pt-3 border-t border-[#e5e7eb] grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                                <div>
                                    <label className="block text-[11px] font-medium text-[#70747d] mb-1">
                                        Tahun
                                    </label>
                                    <Select
                                        size="sm"
                                        value={filters.year}
                                        onChange={(val) => applyFilters({ year: val, page: 1 })}
                                        options={[
                                            { value: '', label: 'Semua Tahun' },
                                            ...years.map((y) => ({ value: String(y), label: String(y) })),
                                        ]}
                                    />
                                </div>
                                <div>
                                    <label className="block text-[11px] font-medium text-[#70747d] mb-1">
                                        Kategori
                                    </label>
                                    <Select
                                        size="sm"
                                        value={filters.category}
                                        onChange={(val) => applyFilters({ category: val, page: 1 })}
                                        options={[
                                            { value: '', label: 'Semua Kategori' },
                                            ...categories.map((c) => ({ value: c, label: c })),
                                        ]}
                                    />
                                </div>
                                <div>
                                    <label className="block text-[11px] font-medium text-[#70747d] mb-1">
                                        Vendor Metro
                                    </label>
                                    <Select
                                        size="sm"
                                        value={filters.nama_metro}
                                        onChange={(val) => applyFilters({ nama_metro: val, page: 1 })}
                                        options={[
                                            { value: '', label: 'Semua Metro' },
                                            ...knownMetros.map((m) => ({ value: m, label: m })),
                                        ]}
                                    />
                                </div>
                                <div>
                                    <label className="block text-[11px] font-medium text-[#70747d] mb-1">
                                        Status
                                    </label>
                                    <Select
                                        size="sm"
                                        value={filters.status}
                                        onChange={(val) => applyFilters({ status: val, page: 1 })}
                                        options={[
                                            { value: '', label: 'Semua Status' },
                                            { value: 'Open', label: 'Open' },
                                            { value: 'Closed', label: 'Closed' },
                                        ]}
                                    />
                                </div>
                                <div>
                                    <label className="block text-[11px] font-medium text-[#70747d] mb-1">
                                        Dari Tanggal
                                    </label>
                                    <DatePicker
                                        size="sm"
                                        value={filters.from}
                                        onChange={(v) => applyFilters({ from: v, page: 1 })}
                                        placeholder="Pilih tanggal..."
                                    />
                                </div>
                                <div>
                                    <label className="block text-[11px] font-medium text-[#70747d] mb-1">
                                        Sampai Tanggal
                                    </label>
                                    <DatePicker
                                        size="sm"
                                        value={filters.until}
                                        onChange={(v) => applyFilters({ until: v, page: 1 })}
                                        placeholder="Pilih tanggal..."
                                    />
                                </div>
                            </div>
                        )}
                    </div>

                    <div className="overflow-x-auto no-scrollbar">
                        <table className="w-full text-center text-xs">
                            <thead className="bg-[#f9fafb] text-[#4b5563] border-b border-[#e5e7eb]">
                                <tr>
                                    <th className="px-4 py-3 w-8">
                                        <input
                                            type="checkbox"
                                            checked={logs.data.length > 0 && selectedIds.length === logs.data.length}
                                            onChange={toggleSelectAll}
                                            className="rounded border-[#d9dadc] text-[#2142e7]"
                                        />
                                    </th>
                                    <th className="px-4 py-3 font-semibold">Pelanggan</th>
                                    <th className="px-4 py-3 font-semibold">Kategori</th>
                                    <th className="px-4 py-3 font-semibold">Metro / Site</th>
                                    <th className="px-4 py-3 font-semibold">Deskripsi</th>
                                    <th className="px-4 py-3 font-semibold">Nama NOC</th>
                                    <th className="px-4 py-3 font-semibold">Waktu Mulai</th>
                                    <th className="px-4 py-3 font-semibold">Durasi</th>
                                    <th className="px-4 py-3 font-semibold">Status</th>
                                    <th className="px-4 py-3 font-semibold text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e5e7eb]/70">
                                {logs.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={10} className="px-4 py-10 text-center text-[#70747d]">
                                            Tidak ada data reseller log.
                                        </td>
                                    </tr>
                                ) : (
                                    logs.data.map((row) => (
                                        <tr key={row.id} className="hover:bg-[#f9fafb]/70">
                                            <td className="px-4 py-3">
                                                <input
                                                    type="checkbox"
                                                    checked={selectedIds.includes(row.id)}
                                                    onChange={() => toggleSelect(row.id)}
                                                    className="rounded border-[#d9dadc] text-[#2142e7]"
                                                />
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="font-medium text-[#111827]">
                                                    {row.nama_pelanggan}
                                                </div>
                                                {row.nomor_ticket && (
                                                    <div className="text-[10px] font-mono text-[#70747d]">
                                                        #{row.nomor_ticket}
                                                    </div>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 whitespace-nowrap text-[#4b5563]">
                                                {row.issue_category}
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="text-[#111827] font-medium">
                                                    {row.nama_metro || '-'}
                                                </div>
                                                {row.site_metro && (
                                                    <div className="text-[11px] text-[#70747d] truncate max-w-[160px] mx-auto">
                                                        {row.site_metro}
                                                    </div>
                                                )}
                                            </td>
                                            <td
                                                className="px-4 py-3 text-[#4b5563] max-w-xs truncate mx-auto"
                                                title={row.issue_description}
                                            >
                                                {row.issue_description}
                                            </td>
                                            <td className="px-4 py-3 whitespace-nowrap text-[#111827] font-medium">
                                                {Array.isArray(row.nama_noc)
                                                    ? row.nama_noc.join(', ') || '-'
                                                    : row.nama_noc || '-'}
                                            </td>
                                            <td className="px-4 py-3 whitespace-nowrap text-[#4b5563]">
                                                {formatDate(row.time_start)}
                                            </td>
                                            <td className="px-4 py-3 whitespace-nowrap text-[#4b5563]">
                                                {row.duration != null ? `${row.duration} mnt` : '-'}
                                            </td>
                                            <td className="px-4 py-3">
                                                <span
                                                    className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-medium border ${
                                                        row.status_report === 'Closed'
                                                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                            : 'bg-rose-50 text-rose-700 border-rose-200'
                                                    }`}
                                                >
                                                    <span
                                                        className={`h-1.5 w-1.5 rounded-full ${
                                                            row.status_report === 'Closed'
                                                                ? 'bg-emerald-500'
                                                                : 'bg-rose-500'
                                                        }`}
                                                    />
                                                    {row.status_report}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-center whitespace-nowrap">
                                                <div className="inline-flex items-center gap-0.5 whitespace-nowrap">
                                                    <button
                                                        type="button"
                                                        onClick={() => setViewing(row)}
                                                        title="Lihat Detail"
                                                        className="shrink-0 rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"
                                                    >
                                                        <Eye className="h-3.5 w-3.5" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => openEdit(row)}
                                                        title="Edit"
                                                        className="shrink-0 rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"
                                                    >
                                                        <Pencil className="h-3.5 w-3.5" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => handleDelete(row)}
                                                        title="Hapus"
                                                        className="shrink-0 rounded-md p-1.5 text-[#70747d] hover:bg-rose-50 hover:text-rose-600"
                                                    >
                                                        <Trash2 className="h-3.5 w-3.5" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={(e) => openActionMenu(e, row)}
                                                        title="Aksi Lainnya"
                                                        aria-label="Aksi Lainnya"
                                                        className="shrink-0 rounded-md px-1.5 py-1 text-[#4b5563] hover:bg-[#f3f4f6] hover:text-[#111827] text-sm font-bold leading-none"
                                                    >
                                                        ⋮
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    <Pagination
                        data={logs}
                        perPage={filters.per_page}
                        perPageOptions={[10, 25, 50, 200, 300]}
                        onPerPageChange={(n) => applyFilters({ per_page: n, page: 1 })}
                    />
                </div>
            </div>

            {/* 1:1 Filament ActivityLogsForm Modal */}
            <Modal
                open={modalOpen}
                onClose={() => setModalOpen(false)}
                title={editing ? 'Edit Activity Log' : 'Tambah Reports Baru'}
                subtitle="Lengkapi informasi pelanggan, waktu gangguan, konfigurasi perubahan, penanganan, dan lokasi."
                maxWidth="2xl"
            >
                <form onSubmit={submit} className="space-y-5 text-xs">
                    {/* Section 1: Informasi Pelanggan & Gangguan */}
                    <section className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-4">
                        <div className="flex items-center gap-2 text-[13px] font-semibold text-[#111827]">
                            <UserCircle className="h-4 w-4 text-[#2142e7]" />
                            <span>Informasi Pelanggan & Gangguan</span>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            {/* Searchable Reseller Combobox + Create New Option */}
                            <div ref={comboRef} className="relative">
                                <div className="flex items-center justify-between mb-1">
                                    <label className="font-medium text-[#374151]">
                                        Nama Pelanggan <span className="text-[#2142e7]">*</span>
                                    </label>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setNewCustomerMode((v) => !v);
                                            setNewCustomerName(form.data.nama_pelanggan);
                                            setResellerOpen(false);
                                        }}
                                        className="text-[11px] font-medium text-[#2142e7] hover:text-[#182fa5]"
                                    >
                                        {newCustomerMode ? 'Pilih dari Reseller' : '+ Pelanggan Baru'}
                                    </button>
                                </div>

                                {newCustomerMode ? (
                                    <input
                                        type="text"
                                        required
                                        value={form.data.nama_pelanggan}
                                        onChange={(e) => {
                                            setNewCustomerName(e.target.value);
                                            form.setData('nama_pelanggan', e.target.value);
                                        }}
                                        placeholder="Ketik nama pelanggan baru..."
                                        className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 text-[#111827] outline-none focus:border-[#2142e7]"
                                    />
                                ) : (
                                    <>
                                        <button
                                            type="button"
                                            onClick={() => setResellerOpen((o) => !o)}
                                            className="w-full flex items-center justify-between rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 text-left outline-none focus:border-[#2142e7]"
                                        >
                                            <span
                                                className={
                                                    form.data.nama_pelanggan
                                                        ? 'text-[#111827] truncate'
                                                        : 'text-[#70747d]'
                                                }
                                            >
                                                {form.data.nama_pelanggan || 'Pilih reseller...'}
                                            </span>
                                            <ChevronDown className="h-3.5 w-3.5 text-[#70747d] shrink-0" />
                                        </button>

                                        {resellerOpen && (
                                            <div className="absolute left-0 right-0 z-30 mt-1.5 arcade-floating overflow-hidden">
                                                <div className="p-2 border-b border-[#e5e7eb]">
                                                    <input
                                                        autoFocus
                                                        type="text"
                                                        value={resellerQuery}
                                                        onChange={(e) => setResellerQuery(e.target.value)}
                                                        placeholder="Cari nama / kode reseller..."
                                                        className="w-full rounded-lg border border-[#e5e7eb] px-2.5 py-1.5 text-xs outline-none focus:border-[#2142e7]"
                                                    />
                                                </div>
                                                <div className="max-h-52 overflow-y-auto p-1">
                                                    {resellerLoading ? (
                                                        <div className="py-4 text-center text-[#70747d]">
                                                            Memuat daftar reseller...
                                                        </div>
                                                    ) : resellerOptions.length === 0 ? (
                                                        <div className="p-3 text-center space-y-2">
                                                            <div className="text-[#70747d]">
                                                                Tidak ditemukan di daftar reseller.
                                                            </div>
                                                            {resellerQuery.trim() !== '' && (
                                                                <button
                                                                    type="button"
                                                                    onClick={() => {
                                                                        form.setData(
                                                                            'nama_pelanggan',
                                                                            resellerQuery.trim()
                                                                        );
                                                                        setResellerOpen(false);
                                                                    }}
                                                                    className="arcade-btn-primary px-3 py-1.5 text-[11px]"
                                                                >
                                                                    Gunakan "{resellerQuery.trim()}"
                                                                </button>
                                                            )}
                                                        </div>
                                                    ) : (
                                                        resellerOptions.map((opt, idx) => (
                                                            <button
                                                                key={`${opt.value}-${idx}`}
                                                                type="button"
                                                                onClick={() => {
                                                                    form.setData('nama_pelanggan', opt.value);
                                                                    setResellerOpen(false);
                                                                }}
                                                                className="w-full flex items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-left hover:bg-[#f3f4f6] text-[#111827]"
                                                            >
                                                                <span className="truncate">{opt.label}</span>
                                                                {opt.code && (
                                                                    <span className="shrink-0 font-mono text-[10px] text-[#70747d]">
                                                                        {opt.code}
                                                                    </span>
                                                                )}
                                                            </button>
                                                        ))
                                                    )}
                                                </div>
                                            </div>
                                        )}
                                    </>
                                )}
                                {form.errors.nama_pelanggan && (
                                    <p className="mt-1 text-[11px] text-[#2142e7] font-medium">
                                        {form.errors.nama_pelanggan}
                                    </p>
                                )}
                            </div>

                            <div>
                                <label className="block font-medium text-[#374151] mb-1">
                                    Issue Category <span className="text-[#2142e7]">*</span>
                                </label>
                                <Select
                                    required
                                    value={form.data.issue_category}
                                    onChange={(val) => form.setData('issue_category', val)}
                                    options={categories}
                                />
                                {form.data.issue_category === 'Aktivasi' && (
                                    <p className="mt-1 text-[11px] text-[#2142e7]">
                                        Otomatis membuat entri di Daftar Aktivasi Client jika belum ada.
                                    </p>
                                )}
                            </div>

                            <div className="sm:col-span-2">
                                <label className="block font-medium text-[#374151] mb-1">
                                    Deskripsi Gangguan <span className="text-[#2142e7]">*</span>
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={form.data.issue_description}
                                    onChange={(e) => form.setData('issue_description', e.target.value)}
                                    placeholder="Jelaskan detail masalah, misal: Link Down, Latency Tinggi, atau Request Firewall"
                                    className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                        </div>
                    </section>

                    {/* Section 2: Waktu & Durasi Gangguan */}
                    <section className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-4">
                        <div className="flex items-center gap-2 text-[13px] font-semibold text-[#111827]">
                            <Clock className="h-4 w-4 text-[#2142e7]" />
                            <span>Waktu & Durasi Gangguan</span>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">
                                    Waktu Mulai <span className="text-[#2142e7]">*</span>
                                </label>
                                <DatePicker
                                    mode="datetime"
                                    required
                                    value={form.data.time_start}
                                    onChange={(v) => form.setData('time_start', v)}
                                />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">
                                    Waktu Selesai
                                </label>
                                <DatePicker
                                    mode="datetime"
                                    value={form.data.time_resolved}
                                    onChange={(v) => form.setData('time_resolved', v)}
                                />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">
                                    Durasi (Menit)
                                </label>
                                <input
                                    type="text"
                                    disabled
                                    readOnly
                                    value={computedDuration ? `${computedDuration} menit` : ''}
                                    placeholder="Otomatis dihitung"
                                    className="w-full rounded-[12px] border border-[#e5e7eb] bg-[#f3f4f6] px-3 py-2 text-[#4b5563] placeholder:text-[#70747d]"
                                />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">
                                    Waktu RFO Vendor Dikirim
                                </label>
                                <DatePicker
                                    mode="datetime"
                                    value={form.data.rfo_sent_at}
                                    onChange={(v) => form.setData('rfo_sent_at', v)}
                                />
                                <p className="mt-1 text-[11px] text-[#70747d]">
                                    Kapan dokumen RFO dikirimkan oleh pihak vendor.
                                </p>
                            </div>
                        </div>
                    </section>

                    {/* Section 3: Konfigurasi Perubahan */}
                    <section className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-4">
                        <div className="flex items-center justify-between gap-3">
                            <div className="flex items-center gap-2 text-[13px] font-semibold text-[#111827]">
                                <Settings className="h-4 w-4 text-[#2142e7]" />
                                <span>Konfigurasi Perubahan</span>
                            </div>
                            <label className="inline-flex items-center gap-2.5 cursor-pointer select-none">
                                <span className="text-xs font-medium text-[#374151]">
                                    Apakah ada perubahan perangkat/konfigurasi?
                                </span>
                                <button
                                    type="button"
                                    role="switch"
                                    aria-checked={form.data.has_change}
                                    onClick={() => {
                                        const next = !form.data.has_change;
                                        form.setData('has_change', next);
                                        if (next && form.data.nama_router.length === 0) {
                                            form.setData((prev) => ({
                                                ...prev,
                                                has_change: true,
                                                nama_router: prev.nama_router.length ? prev.nama_router : [''],
                                                ip_router: prev.ip_router.length ? prev.ip_router : [''],
                                                detail_perubahan: prev.detail_perubahan.length
                                                    ? prev.detail_perubahan
                                                    : [''],
                                            }));
                                        }
                                    }}
                                    className={`relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors ${
                                        form.data.has_change ? 'bg-[#2142e7]' : 'bg-[#d9dadc]'
                                    }`}
                                >
                                    <span
                                        className={`inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow transition-transform ${
                                            form.data.has_change ? 'translate-x-4.5' : 'translate-x-1'
                                        }`}
                                    />
                                </button>
                            </label>
                        </div>

                        {form.data.has_change && (
                            <div className="space-y-4 pt-2 border-t border-[#e5e7eb]">
                                {(
                                    [
                                        {
                                            field: 'nama_router',
                                            label: 'Identity Router',
                                            placeholder: 'Contoh: RO-TANGERANG-01',
                                            addLabel: 'Tambahkan Router',
                                        },
                                        {
                                            field: 'ip_router',
                                            label: 'IP Address Router',
                                            placeholder: 'Contoh: 103.x.x.x',
                                            addLabel: 'Tambahkan IP',
                                        },
                                        {
                                            field: 'detail_perubahan',
                                            label: 'Detail Perubahan',
                                            placeholder: 'Contoh: Ganti SFP',
                                            addLabel: 'Tambahkan Detail',
                                        },
                                    ] as const
                                ).map((rep) => (
                                    <div key={rep.field} className="space-y-2">
                                        <div className="flex items-center justify-between">
                                            <label className="font-medium text-[#374151]">
                                                {rep.label}
                                            </label>
                                            <button
                                                type="button"
                                                onClick={() => addRepeaterItem(rep.field)}
                                                className="inline-flex items-center gap-1 text-[11px] font-medium text-[#2142e7] hover:text-[#182fa5]"
                                            >
                                                <Plus className="h-3 w-3" />
                                                {rep.addLabel}
                                            </button>
                                        </div>
                                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                            {form.data[rep.field].map((val, idx) => (
                                                <div key={idx} className="flex items-center gap-1.5">
                                                    <input
                                                        type="text"
                                                        required
                                                        value={val}
                                                        onChange={(e) =>
                                                            updateRepeaterItem(
                                                                rep.field,
                                                                idx,
                                                                e.target.value
                                                            )
                                                        }
                                                        placeholder={rep.placeholder}
                                                        className="flex-1 rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                                    />
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            removeRepeaterItem(rep.field, idx)
                                                        }
                                                        className="rounded-lg p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"
                                                    >
                                                        <X className="h-3.5 w-3.5" />
                                                    </button>
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </section>

                    {/* Section 4: Penanganan & Analisis */}
                    <section className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-4">
                        <div className="flex items-center gap-2 text-[13px] font-semibold text-[#111827]">
                            <Wrench className="h-4 w-4 text-[#2142e7]" />
                            <span>Penanganan & Analisis</span>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div className="sm:col-span-2">
                                <label className="block font-medium text-[#374151] mb-1">
                                    Tindakan Perbaikan
                                </label>
                                <input
                                    type="text"
                                    value={form.data.action_repair}
                                    onChange={(e) => form.setData('action_repair', e.target.value)}
                                    placeholder="Contoh: Splising kabel"
                                    className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">
                                    Analisa Gangguan
                                </label>
                                <input
                                    type="text"
                                    value={form.data.analysis}
                                    onChange={(e) => form.setData('analysis', e.target.value)}
                                    placeholder="Penyebab gangguan"
                                    className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">
                                    Nomor Ticket
                                </label>
                                <input
                                    type="text"
                                    value={form.data.nomor_ticket}
                                    onChange={(e) => form.setData('nomor_ticket', e.target.value)}
                                    placeholder="Masukkan nomor ticket jika gangguan metro down"
                                    className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                        </div>
                    </section>

                    {/* Section 5: Lokasi & Status */}
                    <section className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-4">
                        <div className="flex items-center gap-2 text-[13px] font-semibold text-[#111827]">
                            <MapPin className="h-4 w-4 text-[#2142e7]" />
                            <span>Lokasi & Status</span>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">
                                    Nama NOC
                                </label>
                                <input
                                    type="text"
                                    value={form.data.nama_noc}
                                    onChange={(e) => form.setData('nama_noc', e.target.value)}
                                    placeholder="Nama Petugas"
                                    className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">
                                    Nama Vendor Metro
                                </label>
                                <Select
                                    searchable
                                    clearable
                                    value={form.data.nama_metro}
                                    onChange={(val) => form.setData('nama_metro', normalizeMetro(val))}
                                    placeholder="Pilih Vendor Metro..."
                                    options={
                                        form.data.nama_metro && !knownMetros.includes(form.data.nama_metro)
                                            ? [form.data.nama_metro, ...knownMetros]
                                            : knownMetros
                                    }
                                />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">
                                    Site / Lokasi Metro
                                </label>
                                <input
                                    type="text"
                                    value={form.data.site_metro}
                                    onChange={(e) => form.setData('site_metro', e.target.value)}
                                    placeholder="Lokasi Metro"
                                    className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">
                                    Status <span className="text-[#2142e7]">*</span>
                                </label>
                                <Select
                                    required
                                    value={form.data.status_report}
                                    onChange={(val) =>
                                        form.setData('status_report', val as 'Open' | 'Closed')
                                    }
                                    options={[
                                        { value: 'Open', label: 'Open' },
                                        { value: 'Closed', label: 'Closed' },
                                    ]}
                                />
                            </div>
                        </div>
                    </section>

                    <div className="flex flex-wrap justify-end gap-2.5 pt-2 border-t border-[#e5e7eb]">
                        <button
                            type="button"
                            onClick={() => setModalOpen(false)}
                            className="arcade-btn-ghost h-9 px-4 text-xs"
                        >
                            Batal
                        </button>
                        {!editing && (
                            <button
                                type="button"
                                disabled={form.processing}
                                onClick={(e) => submit(e as unknown as FormEvent, true)}
                                className="arcade-btn-ghost h-9 px-4 text-xs text-[#2142e7] disabled:opacity-60"
                            >
                                {form.processing ? 'Menyimpan...' : 'Buat & Buat Lainnya'}
                            </button>
                        )}
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="arcade-btn-primary h-9 px-5 text-xs disabled:opacity-60"
                        >
                            {form.processing ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Buat Report'}
                        </button>
                    </div>
                </form>
            </Modal>

            {/* Upgraded Arcade View Detail Modal */}
            <Modal
                open={Boolean(viewing)}
                onClose={() => setViewing(null)}
                title={viewing?.nama_pelanggan ?? 'Detail Activity Log'}
                subtitle={
                    viewing
                        ? `${viewing.issue_category}${viewing.nomor_ticket ? ` · Tiket #${viewing.nomor_ticket}` : ''}`
                        : ''
                }
                headerBadge={
                    viewing && (
                        <span
                            className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold border ${
                                viewing.status_report === 'Closed'
                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                    : 'bg-rose-50 text-rose-700 border-rose-200'
                            }`}
                        >
                            <span
                                className={`h-1.5 w-1.5 rounded-full ${
                                    viewing.status_report === 'Closed'
                                        ? 'bg-emerald-500'
                                        : 'bg-rose-500'
                                }`}
                            />
                            {viewing.status_report}
                        </span>
                    )
                }
                footer={
                    viewing && (
                        <>
                            <div className="flex flex-wrap items-center gap-2">
                                <a
                                    href={`/print-gmdp/${viewing.id}`}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="arcade-btn-ghost h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                                >
                                    <img
                                        src="/images/icon-gmdp.png"
                                        alt="GMDP"
                                        width={16}
                                        height={16}
                                        className="h-4 w-4 shrink-0 object-contain"
                                    />
                                    Preview RFO GMDP
                                </a>
                                <a
                                    href={`/print-datakom/${viewing.id}`}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="arcade-btn-ghost h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                                >
                                    <img
                                        src="/images/icon-datakom.png"
                                        alt="Datakom"
                                        width={16}
                                        height={16}
                                        className="h-4 w-4 shrink-0 object-contain"
                                    />
                                    Preview RFO Datakom
                                </a>
                                <button
                                    type="button"
                                    onClick={() => handleCopyWa(viewing)}
                                    className="arcade-btn-ghost h-9 px-3.5 text-xs inline-flex items-center gap-1.5 text-emerald-700 border-emerald-200 hover:bg-emerald-50"
                                >
                                    <Copy className="h-3.5 w-3.5" />
                                    Copy Laporan WA
                                </button>
                            </div>
                            <div className="flex items-center gap-2">
                                <button
                                    type="button"
                                    onClick={() => {
                                        const target = viewing;
                                        setViewing(null);
                                        openDuplicate(target);
                                    }}
                                    className="arcade-btn-ghost h-9 px-3.5 text-xs inline-flex items-center gap-1.5 text-[#2142e7] border-[#2142e7]/30 hover:bg-[#2142e7]/5"
                                >
                                    <Plus className="h-3.5 w-3.5" />
                                    Copy Log
                                </button>
                                <button
                                    type="button"
                                    onClick={() => {
                                        const target = viewing;
                                        setViewing(null);
                                        openEdit(target);
                                    }}
                                    className="arcade-btn-primary h-9 px-4 text-xs inline-flex items-center gap-1.5"
                                >
                                    <Pencil className="h-3.5 w-3.5" />
                                    Edit Log
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setViewing(null)}
                                    className="arcade-btn-ghost h-9 px-4 text-xs"
                                >
                                    Tutup
                                </button>
                            </div>
                        </>
                    )
                }
                maxWidth="2xl"
            >
                {viewing && (
                    <div className="space-y-5 text-xs">
                        {/* Quick Highlight Metrics Bar */}
                        <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div className="rounded-[14px] border border-[#e5e7eb] bg-white p-3.5">
                                <div className="text-[11px] font-medium text-[#70747d]">Durasi Gangguan</div>
                                <div className="mt-1 text-[16px] font-bold text-[#111827]">
                                    {viewing.duration != null ? `${viewing.duration} menit` : 'Berjalan'}
                                </div>
                            </div>
                            <div className="rounded-[14px] border border-[#e5e7eb] bg-white p-3.5">
                                <div className="text-[11px] font-medium text-[#70747d]">Vendor Metro</div>
                                <div className="mt-1 text-[14px] font-semibold text-[#111827] truncate">
                                    {viewing.nama_metro || '-'}
                                </div>
                            </div>
                            <div className="rounded-[14px] border border-[#e5e7eb] bg-white p-3.5">
                                <div className="text-[11px] font-medium text-[#70747d]">Petugas NOC</div>
                                <div className="mt-1 text-[14px] font-semibold text-[#111827] truncate">
                                    {Array.isArray(viewing.nama_noc)
                                        ? viewing.nama_noc.join(', ') || '-'
                                        : viewing.nama_noc || '-'}
                                </div>
                            </div>
                            <div className="rounded-[14px] border border-[#e5e7eb] bg-white p-3.5">
                                <div className="text-[11px] font-medium text-[#70747d]">Perubahan Config</div>
                                <div className="mt-1 text-[14px] font-semibold text-[#111827]">
                                    {viewing.has_change ? 'Ada Perubahan' : 'Tidak Ada'}
                                </div>
                            </div>
                        </div>

                        {/* Section: Deskripsi & Penanganan */}
                        <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                            <div className="px-4 py-3 border-b border-[#e5e7eb] bg-[#f9fafb] flex items-center gap-2 font-semibold text-[#111827]">
                                <Wrench className="h-4 w-4 text-[#2142e7]" />
                                <span>Ringkasan Gangguan & Penanganan</span>
                            </div>
                            <div className="p-4 space-y-4">
                                <div>
                                    <div className="text-[11px] font-medium uppercase tracking-wider text-[#70747d] mb-1">
                                        Deskripsi Gangguan
                                    </div>
                                    <div className="rounded-[10px] bg-[#f9fafb] border border-[#e5e7eb] p-3 text-[13px] text-[#111827] leading-relaxed whitespace-pre-wrap">
                                        {viewing.issue_description || '-'}
                                    </div>
                                </div>
                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <div className="text-[11px] font-medium uppercase tracking-wider text-[#70747d] mb-1">
                                            Tindakan Perbaikan
                                        </div>
                                        <div className="rounded-[10px] bg-[#f9fafb] border border-[#e5e7eb] p-3 text-[#111827] leading-relaxed whitespace-pre-wrap min-h-[68px]">
                                            {viewing.action_repair || '-'}
                                        </div>
                                    </div>
                                    <div>
                                        <div className="text-[11px] font-medium uppercase tracking-wider text-[#70747d] mb-1">
                                            Analisa Gangguan
                                        </div>
                                        <div className="rounded-[10px] bg-[#f9fafb] border border-[#e5e7eb] p-3 text-[#111827] leading-relaxed whitespace-pre-wrap min-h-[68px]">
                                            {Array.isArray(viewing.analysis)
                                                ? viewing.analysis.join(', ') || '-'
                                                : viewing.analysis || '-'}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {/* Section: Timeline & Lokasi */}
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                                <div className="px-4 py-3 border-b border-[#e5e7eb] bg-[#f9fafb] flex items-center gap-2 font-semibold text-[#111827]">
                                    <Clock className="h-4 w-4 text-[#2142e7]" />
                                    <span>Timeline & RFO</span>
                                </div>
                                <dl className="divide-y divide-[#e5e7eb]/70 px-4">
                                    {[
                                        ['Waktu Mulai', formatDate(viewing.time_start)],
                                        ['Waktu Selesai', formatDate(viewing.time_resolved)],
                                        ['RFO Vendor Dikirim', formatDate(viewing.rfo_sent_at)],
                                    ].map(([k, v]) => (
                                        <div key={k} className="py-2.5 flex items-center justify-between gap-3">
                                            <dt className="text-[#70747d]">{k}</dt>
                                            <dd className="font-medium text-[#111827] text-right">{v}</dd>
                                        </div>
                                    ))}
                                </dl>
                            </div>

                            <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                                <div className="px-4 py-3 border-b border-[#e5e7eb] bg-[#f9fafb] flex items-center gap-2 font-semibold text-[#111827]">
                                    <MapPin className="h-4 w-4 text-[#2142e7]" />
                                    <span>Identitas & Lokasi</span>
                                </div>
                                <dl className="divide-y divide-[#e5e7eb]/70 px-4">
                                    {[
                                        ['Nomor Ticket', viewing.nomor_ticket || '-'],
                                        ['Site / Lokasi Metro', viewing.site_metro || '-'],
                                        ['Kategori', viewing.issue_category],
                                    ].map(([k, v]) => (
                                        <div key={k} className="py-2.5 flex items-center justify-between gap-3">
                                            <dt className="text-[#70747d]">{k}</dt>
                                            <dd className="font-medium text-[#111827] text-right">{v}</dd>
                                        </div>
                                    ))}
                                </dl>
                            </div>
                        </div>

                        {/* Section: Konfigurasi Perubahan (Conditional) */}
                        {viewing.has_change && (
                            <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                                <div className="px-4 py-3 border-b border-[#e5e7eb] bg-[#f9fafb] flex items-center gap-2 font-semibold text-[#111827]">
                                    <Settings className="h-4 w-4 text-[#2142e7]" />
                                    <span>Konfigurasi Perubahan Perangkat</span>
                                </div>
                                <div className="p-4 grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    {[
                                        ['Identity Router', extractRepeaterStrings(viewing.nama_router, 'nama_router')],
                                        ['IP Address Router', extractRepeaterStrings(viewing.ip_router, 'ip_router')],
                                        ['Detail Perubahan', extractRepeaterStrings(viewing.detail_perubahan, 'detail_perubahan')],
                                    ].map(([label, items]) => (
                                        <div key={label as string}>
                                            <div className="text-[11px] font-medium text-[#70747d] mb-2">
                                                {label as string}
                                            </div>
                                            <div className="flex flex-wrap gap-1.5">
                                                {(items as string[]).length === 0 ? (
                                                    <span className="text-[#70747d]">-</span>
                                                ) : (
                                                    (items as string[]).map((item, i) => (
                                                        <span
                                                            key={i}
                                                            className="inline-flex rounded-lg bg-[#f3f4f6] border border-[#e5e7eb] px-2.5 py-1 font-mono text-[11px] text-[#111827]"
                                                        >
                                                            {item}
                                                        </span>
                                                    ))
                                                )}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>
                )}
            </Modal>

            {/* Import Excel Modal */}
            <Modal
                open={importOpen}
                onClose={() => setImportOpen(false)}
                title="Import Data dari Excel"
                subtitle="Unggah file Excel (.xlsx / .csv) sesuai format template."
                maxWidth="md"
            >
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        importForm.post('/activity-logs/import', {
                            forceFormData: true,
                            onSuccess: () => {
                                importForm.reset();
                                setImportOpen(false);
                            },
                        });
                    }}
                    className="space-y-4 text-xs"
                >
                    <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3 flex items-center justify-between gap-3">
                        <div className="text-[11px] text-[#4b5563]">
                            Belum punya formatnya? Unduh template Excel resmi yang sudah berisi header kolom & 1 baris contoh.
                        </div>
                        <a
                            href="/activity-logs/import-template"
                            className="arcade-btn-ghost shrink-0 h-8 px-3 text-[11px] inline-flex items-center gap-1.5 font-semibold"
                        >
                            <Download className="h-3.5 w-3.5 text-emerald-600" />
                            Unduh Format
                        </a>
                    </div>
                    <input
                        type="file"
                        required
                        accept=".xlsx,.xls,.csv"
                        onChange={(e) => importForm.setData('file', e.target.files?.[0] ?? null)}
                        className="w-full rounded-[12px] border border-[#e5e7eb] bg-white p-2.5 text-xs"
                    />
                    <div className="flex justify-end gap-2">
                        <button type="button" onClick={() => setImportOpen(false)} className="arcade-btn-ghost px-4 py-2 text-xs">
                            Batal
                        </button>
                        <button type="submit" disabled={importForm.processing} className="arcade-btn-primary px-4 py-2 text-xs">
                            {importForm.processing ? 'Mengimport...' : 'Import'}
                        </button>
                    </div>
                </form>
            </Modal>

            {/* Export Kendala Metro Modal */}
            <Modal
                open={metroExportOpen}
                onClose={() => setMetroExportOpen(false)}
                title="Export Kendala Metro (Metro-E)"
                subtitle="Pilih vendor metro dan rentang bulan untuk mengekspor ke Excel lengkap dengan total durasi."
                maxWidth="md"
            >
                <div className="space-y-4 text-xs">
                    <div>
                        <label className="block font-medium text-[#374151] mb-1">Vendor Metro</label>
                        <Select
                            value={metroExportParams.nama_metro}
                            onChange={(val) => setMetroExportParams((p) => ({ ...p, nama_metro: val }))}
                            options={[
                                { value: 'all', label: 'Semua Vendor Metro' },
                                ...knownMetros.map((m) => ({ value: m, label: m })),
                            ]}
                        />
                    </div>
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Dari Bulan</label>
                            <Select
                                value={metroExportParams.bulan_mulai}
                                onChange={(val) => setMetroExportParams((p) => ({ ...p, bulan_mulai: val }))}
                                options={monthTabs.filter((t) => t.key !== 'all').map((t) => ({ value: t.key, label: t.label }))}
                            />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Tahun Mulai</label>
                            <input
                                type="number"
                                value={metroExportParams.tahun_mulai}
                                onChange={(e) => setMetroExportParams((p) => ({ ...p, tahun_mulai: e.target.value }))}
                                className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                            />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Sampai Bulan</label>
                            <Select
                                value={metroExportParams.bulan_selesai}
                                onChange={(val) => setMetroExportParams((p) => ({ ...p, bulan_selesai: val }))}
                                options={monthTabs.filter((t) => t.key !== 'all').map((t) => ({ value: t.key, label: t.label }))}
                            />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Tahun Selesai</label>
                            <input
                                type="number"
                                value={metroExportParams.tahun_selesai}
                                onChange={(e) => setMetroExportParams((p) => ({ ...p, tahun_selesai: e.target.value }))}
                                className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                            />
                        </div>
                    </div>
                    <p className="rounded-[10px] border border-[#e5e7eb] bg-[#f9fafb] px-3 py-2 text-[11px] text-[#4b5563]">
                        Baris paling bawah file Excel otomatis berisi jumlah kejadian dan <strong>total durasi</strong> (menit & jam/menit).
                    </p>
                    <div className="flex justify-end gap-2">
                        <button type="button" onClick={() => setMetroExportOpen(false)} className="arcade-btn-ghost px-4 py-2 text-xs">
                            Batal
                        </button>
                        <a
                            href={`/activity-logs/export-metro?nama_metro=${encodeURIComponent(metroExportParams.nama_metro)}&bulan_mulai=${metroExportParams.bulan_mulai}&tahun_mulai=${metroExportParams.tahun_mulai}&bulan_selesai=${metroExportParams.bulan_selesai}&tahun_selesai=${metroExportParams.tahun_selesai}`}
                            onClick={() => setMetroExportOpen(false)}
                            className="arcade-btn-primary px-4 py-2 text-xs"
                        >
                            Download Excel
                        </a>
                    </div>
                </div>
            </Modal>

            {menuState &&
                typeof document !== 'undefined' &&
                createPortal(
                    <div
                        ref={menuRef}
                        style={{ position: 'fixed', top: menuState.top, left: menuState.left, width: 192, zIndex: 80 }}
                        className="arcade-floating p-1.5 text-xs space-y-0.5"
                    >
                        <button
                            type="button"
                            onClick={() => {
                                const target = menuState.row;
                                setMenuState(null);
                                handleCopyWa(target);
                            }}
                            className="w-full flex items-center gap-2.5 rounded-[8px] px-2.5 py-2 text-left text-[#374151] hover:bg-emerald-50 hover:text-emerald-700 transition-colors"
                        >
                            <Copy className="h-3.5 w-3.5 shrink-0" />
                            <span>Copy Laporan WA</span>
                        </button>
                        <button
                            type="button"
                            onClick={() => {
                                const target = menuState.row;
                                setMenuState(null);
                                openDuplicate(target);
                            }}
                            className="w-full flex items-center gap-2.5 rounded-[8px] px-2.5 py-2 text-left text-[#374151] hover:bg-[#2142e7]/10 hover:text-[#2142e7] transition-colors"
                        >
                            <Plus className="h-3.5 w-3.5 shrink-0" />
                            <span>Copy Log (Duplikat)</span>
                        </button>
                        <div className="my-1 border-t border-[#e5e7eb]" />
                        <a
                            href={`/print-gmdp/${menuState.row.id}`}
                            target="_blank"
                            rel="noreferrer"
                            onClick={() => setMenuState(null)}
                            className="w-full flex items-center gap-2.5 rounded-[8px] px-2.5 py-2 text-left text-[#374151] hover:bg-[#f3f4f6] transition-colors"
                        >
                            <img src="/images/icon-gmdp.png" alt="GMDP" width={16} height={16} className="h-4 w-4 shrink-0 object-contain" />
                            <span>Preview RFO GMDP</span>
                        </a>
                        <a
                            href={`/print-datakom/${menuState.row.id}`}
                            target="_blank"
                            rel="noreferrer"
                            onClick={() => setMenuState(null)}
                            className="w-full flex items-center gap-2.5 rounded-[8px] px-2.5 py-2 text-left text-[#374151] hover:bg-[#f3f4f6] transition-colors"
                        >
                            <img src="/images/icon-datakom.png" alt="Datakom" width={16} height={16} className="h-4 w-4 shrink-0 object-contain" />
                            <span>Preview RFO Datakom</span>
                        </a>
                    </div>,
                    document.body
                )}
        </AppLayout>
    );
}
