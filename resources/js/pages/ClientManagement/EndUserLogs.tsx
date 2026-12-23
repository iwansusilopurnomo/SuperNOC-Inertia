import { Head, router, useForm } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import {
    ChevronDown,
    Clock,
    Copy,
    Download,
    Eye,
    MapPin,
    Pencil,
    Plus,
    Search,
    Settings,
    Trash2,
    UserCircle,
    Wrench,
    X,
} from '@/components/icons';
import { useState, type FormEvent } from 'react';
import { toast } from 'sonner';
import { copyTextToClipboard, formatEndUserWaReport } from '@/lib/waReportTemplate';
import AppLayout from '@/layouts/AppLayout';
import Modal from '@/components/Modal';
import Pagination from '@/components/Pagination';
import Select from '@/components/Select';
import type { Paginated } from '@/types';

type RepeaterItem = string | Record<string, string>;

interface EndUserLogRow {
    id: number;
    nama_enduser: string;
    nama_pop: string | null;
    nama_daerah: string | null;
    kendala_enduser: string | null;
    media_enduser: string | null;
    detail_kendala: string | null;
    time_start: string | null;
    time_resolved: string | null;
    duration: number | null;
    has_change: boolean;
    nama_router: RepeaterItem[] | null;
    ip_router: RepeaterItem[] | null;
    detail_perubahan: RepeaterItem[] | null;
    nama_noc: string[] | string | null;
    detail_perbaikan: string | null;
    analisa_kendala: string | null;
    status_kendala: 'Open' | 'Closed';
}

interface Props {
    logs: Paginated<EndUserLogRow>;
    popOptions: string[];
    kendalaOptions: string[];
    mediaOptions: string[];
    filters: {
        search: string;
        status: string;
        nama_pop: string;
        kendala_enduser: string;
        from: string;
        until: string;
        per_page: number;
    };
}

function extractRepeater(items: RepeaterItem[] | null | undefined, key: string): string[] {
    if (!Array.isArray(items)) return [];
    return items
        .map((it) => (typeof it === 'string' ? it : (it?.[key] ?? Object.values(it ?? {})[0] ?? '')))
        .filter((s) => s.trim() !== '');
}

function formatNocName(value: string[] | string | null | undefined): string {
    if (Array.isArray(value)) {
        return value.join(', ') || '-';
    }
    return value || '-';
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

function nowLocal(): string {
    const d = new Date();
    const p = (n: number) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}T${p(d.getHours())}:${p(d.getMinutes())}`;
}

export default function EndUserLogs({ logs, popOptions, kendalaOptions, mediaOptions, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [filterOpen, setFilterOpen] = useState(
        Boolean(filters.nama_pop || filters.kendala_enduser || filters.status || filters.from || filters.until)
    );
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<EndUserLogRow | null>(null);
    const [viewing, setViewing] = useState<EndUserLogRow | null>(null);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);

    const form = useForm({
        nama_enduser: '',
        nama_pop: '',
        nama_daerah: '',
        kendala_enduser: 'Internet Down',
        media_enduser: '',
        detail_kendala: '',
        time_start: '',
        time_resolved: '',
        has_change: false,
        nama_router: [] as string[],
        ip_router: [] as string[],
        detail_perubahan: [] as string[],
        nama_noc: '',
        detail_perbaikan: '',
        analisa_kendala: '',
        status_kendala: 'Open' as 'Open' | 'Closed',
    });

    const applyFilters = (overrides: Record<string, string | number> = {}) => {
        router.get(
            '/end-user-logs',
            {
                search,
                status: filters.status,
                nama_pop: filters.nama_pop,
                kendala_enduser: filters.kendala_enduser,
                from: filters.from,
                until: filters.until,
                per_page: filters.per_page,
                ...overrides,
            },
            { preserveState: true, replace: true }
        );
    };

    const openCreate = () => {
        setEditing(null);
        form.reset();
        form.setData('time_start', nowLocal());
        setModalOpen(true);
    };

    const openEdit = (row: EndUserLogRow) => {
        setEditing(row);
        form.setData({
            nama_enduser: row.nama_enduser ?? '',
            nama_pop: row.nama_pop ?? '',
            nama_daerah: row.nama_daerah ?? '',
            kendala_enduser: row.kendala_enduser ?? 'Internet Down',
            media_enduser: row.media_enduser ?? '',
            detail_kendala: row.detail_kendala ?? '',
            time_start: row.time_start ? row.time_start.replace(' ', 'T').slice(0, 16) : '',
            time_resolved: row.time_resolved ? row.time_resolved.replace(' ', 'T').slice(0, 16) : '',
            has_change: Boolean(row.has_change),
            nama_router: extractRepeater(row.nama_router, 'nama_router'),
            ip_router: extractRepeater(row.ip_router, 'ip_router'),
            detail_perubahan: extractRepeater(row.detail_perubahan, 'detail_perubahan'),
            nama_noc: Array.isArray(row.nama_noc) ? row.nama_noc.join(', ') : (row.nama_noc ?? ''),
            detail_perbaikan: row.detail_perbaikan ?? '',
            analisa_kendala: row.analisa_kendala ?? '',
            status_kendala: row.status_kendala === 'Closed' ? 'Closed' : 'Open',
        });
        setModalOpen(true);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.put(`/end-user-logs/${editing.id}`, { onSuccess: () => setModalOpen(false) });
        } else {
            form.post('/end-user-logs', { onSuccess: () => setModalOpen(false) });
        }
    };

    const computedDuration = (() => {
        if (!form.data.time_start || !form.data.time_resolved) return '';
        const diff = new Date(form.data.time_resolved).getTime() - new Date(form.data.time_start).getTime();
        return Number.isNaN(diff) ? '' : `${Math.max(0, Math.floor(diff / 60000))} menit`;
    })();

    const exportQs = new URLSearchParams(
        Object.entries({
            search,
            status: filters.status,
            nama_pop: filters.nama_pop,
            kendala_enduser: filters.kendala_enduser,
            from: filters.from,
            until: filters.until,
        }).filter(([, v]) => v !== '')
    ).toString();

    const activeFilterCount = [
        filters.nama_pop,
        filters.kendala_enduser,
        filters.status,
        filters.from,
        filters.until,
    ].filter(Boolean).length;

    const handleCopyWa = async (row: EndUserLogRow) => {
        const ok = await copyTextToClipboard(formatEndUserWaReport(row));
        if (ok) {
            toast.success('Laporan WA berhasil disalin.');
        } else {
            toast.error('Gagal menyalin laporan WA.');
        }
    };

    return (
        <AppLayout title="End User Logs">
            <Head title="End User Logs" />

            <div className="arcade-card">
                {/* Header Row */}
                <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <div>
                        <h2 className="text-[15px] font-semibold text-[#111827] tracking-[-0.015em]">
                            Daftar Log End User
                        </h2>
                        <p className="mt-0.5 text-xs text-[#70747d]">
                            Catatan gangguan end user per POP, daerah, durasi, dan tindakan perbaikan.
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        {selectedIds.length > 0 && (
                            <button
                                type="button"
                                onClick={async () => {
                                    if (!(await confirmAction(`Hapus ${selectedIds.length} end user log?`))) return;
                                    router.post('/end-user-logs/bulk-delete', { ids: selectedIds }, { onSuccess: () => setSelectedIds([]) });
                                }}
                                className="arcade-btn-dark h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                            >
                                <Trash2 className="h-3.5 w-3.5" />
                                Hapus ({selectedIds.length})
                            </button>
                        )}
                        <a href={`/end-user-logs/export?${exportQs}`} className="arcade-btn-ghost h-9 px-3.5 text-xs inline-flex items-center gap-1.5">
                            <Download className="h-3.5 w-3.5 text-[#2142e7]" />
                            Export Excel
                        </a>
                        <button type="button" onClick={openCreate} className="arcade-btn-primary h-9 px-4 text-xs inline-flex items-center gap-1.5">
                            <Plus className="h-4 w-4" />
                            Tambah Log End User
                        </button>
                    </div>
                </div>

                {/* Search & Collapsible Filter Bar */}
                <div className="px-5 py-3.5 bg-[#f9fafb]/60 border-b border-[#e5e7eb] space-y-3">
                    <div className="flex flex-wrap items-center justify-between gap-2.5">
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                applyFilters({ search, page: 1 });
                            }}
                            className="flex items-center gap-2 flex-1 min-w-[260px] max-w-lg"
                        >
                            <div className="relative flex-1">
                                <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-[#70747d]" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Cari end user, POP, daerah, atau kendala..."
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
                                <ChevronDown className={`h-3.5 w-3.5 transition-transform ${filterOpen ? 'rotate-180' : ''}`} />
                            </button>
                            {(activeFilterCount > 0 || filters.search) && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSearch('');
                                        router.get('/end-user-logs', {}, { preserveState: true, replace: true });
                                    }}
                                    className="h-9 px-3 rounded-[10px] text-xs font-medium text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"
                                >
                                    Reset
                                </button>
                            )}
                        </div>
                    </div>

                    {filterOpen && (
                        <div className="pt-3 border-t border-[#e5e7eb] grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                            <div>
                                <label className="block text-[11px] font-medium text-[#70747d] mb-1">POP</label>
                                <Select
                                    size="sm"
                                    value={filters.nama_pop}
                                    onChange={(val) => applyFilters({ nama_pop: val, page: 1 })}
                                    options={[{ value: '', label: 'Semua POP' }, ...popOptions.map((p) => ({ value: p, label: p }))]}
                                />
                            </div>
                            <div>
                                <label className="block text-[11px] font-medium text-[#70747d] mb-1">Kendala</label>
                                <Select
                                    size="sm"
                                    value={filters.kendala_enduser}
                                    onChange={(val) => applyFilters({ kendala_enduser: val, page: 1 })}
                                    options={[{ value: '', label: 'Semua Kendala' }, ...kendalaOptions.map((k) => ({ value: k, label: k }))]}
                                />
                            </div>
                            <div>
                                <label className="block text-[11px] font-medium text-[#70747d] mb-1">Status</label>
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
                                <label className="block text-[11px] font-medium text-[#70747d] mb-1">Dari Tanggal</label>
                                <input
                                    type="date"
                                    value={filters.from}
                                    onChange={(e) => applyFilters({ from: e.target.value, page: 1 })}
                                    className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white px-2.5 text-xs text-[#374151] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <div>
                                <label className="block text-[11px] font-medium text-[#70747d] mb-1">Sampai Tanggal</label>
                                <input
                                    type="date"
                                    value={filters.until}
                                    onChange={(e) => applyFilters({ until: e.target.value, page: 1 })}
                                    className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white px-2.5 text-xs text-[#374151] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                        </div>
                    )}
                </div>

                <div className="overflow-x-auto">
                    <table className="w-full text-center text-xs">
                        <thead className="bg-[#f9fafb] text-[#4b5563] border-b border-[#e5e7eb]">
                            <tr>
                                <th className="px-4 py-3 w-8">
                                    <input type="checkbox" checked={logs.data.length > 0 && selectedIds.length === logs.data.length} onChange={() => setSelectedIds(selectedIds.length === logs.data.length ? [] : logs.data.map((r) => r.id))} className="rounded border-[#d9dadc] text-[#2142e7]" />
                                </th>
                                <th className="px-4 py-3 font-semibold">End User</th>
                                <th className="px-4 py-3 font-semibold">POP / Daerah</th>
                                <th className="px-4 py-3 font-semibold">Kendala</th>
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
                                    <td colSpan={9} className="px-4 py-10 text-center text-[#70747d]">Belum ada data end user log.</td>
                                </tr>
                            ) : (
                                logs.data.map((row) => (
                                    <tr key={row.id} className="hover:bg-[#f9fafb]/70">
                                        <td className="px-4 py-3">
                                            <input type="checkbox" checked={selectedIds.includes(row.id)} onChange={() => setSelectedIds((prev) => prev.includes(row.id) ? prev.filter((x) => x !== row.id) : [...prev, row.id])} className="rounded border-[#d9dadc] text-[#2142e7]" />
                                        </td>
                                        <td className="px-4 py-3 font-medium text-[#111827]">{row.nama_enduser}</td>
                                        <td className="px-4 py-3 text-[#4b5563]">
                                            <div>{row.nama_pop || '-'}</div>
                                            {row.nama_daerah && <div className="text-[11px] text-[#70747d]">{row.nama_daerah}</div>}
                                        </td>
                                        <td className="px-4 py-3 text-[#4b5563] max-w-xs truncate mx-auto">
                                            <div className="font-medium text-[#111827]">{row.kendala_enduser || '-'}</div>
                                            {row.detail_kendala && <div className="text-[11px] text-[#70747d] truncate">{row.detail_kendala}</div>}
                                        </td>
                                        <td className="px-4 py-3 whitespace-nowrap text-[#111827] font-medium">
                                            {formatNocName(row.nama_noc)}
                                        </td>
                                        <td className="px-4 py-3 whitespace-nowrap text-[#4b5563]">
                                            {formatDate(row.time_start)}
                                        </td>
                                        <td className="px-4 py-3 whitespace-nowrap text-[#4b5563]">{row.duration != null ? `${row.duration} mnt` : '-'}</td>
                                        <td className="px-4 py-3">
                                            <span className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-medium border ${row.status_kendala === 'Closed' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'}`}>
                                                <span className={`h-1.5 w-1.5 rounded-full ${row.status_kendala === 'Closed' ? 'bg-emerald-500' : 'bg-rose-500'}`} />
                                                {row.status_kendala}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-center whitespace-nowrap">
                                            <button type="button" onClick={() => setViewing(row)} title="Lihat Detail" className="rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"><Eye className="h-3.5 w-3.5" /></button>
                                            <button type="button" onClick={() => handleCopyWa(row)} title="Copy Laporan WA" className="rounded-md p-1.5 text-[#70747d] hover:bg-emerald-50 hover:text-emerald-700"><Copy className="h-3.5 w-3.5" /></button>
                                            <button type="button" onClick={() => openEdit(row)} className="rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"><Pencil className="h-3.5 w-3.5" /></button>
                                            <button type="button" onClick={async () => { if ((await confirmAction(`Hapus log "${row.nama_enduser}"?`))) router.delete(`/end-user-logs/${row.id}`, { preserveScroll: true }); }} className="rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"><Trash2 className="h-3.5 w-3.5" /></button>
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
                    perPageOptions={[10, 25, 50, 100, 200]}
                    onPerPageChange={(n) => applyFilters({ per_page: n, page: 1 })}
                />
            </div>

            {/* 1:1 Filament EndUserLogForm Modal */}
            <Modal open={modalOpen} onClose={() => setModalOpen(false)} title={editing ? 'Edit End User Log' : 'Tambah End User Log'} maxWidth="2xl">
                <form onSubmit={submit} className="space-y-4 text-xs">
                    <section className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3">
                        <div className="flex items-center gap-2 text-[13px] font-semibold text-[#111827]">
                            <UserCircle className="h-4 w-4 text-[#2142e7]" />
                            <span>Informasi End User & Gangguan</span>
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Nama End User *</label>
                                <input type="text" required value={form.data.nama_enduser} onChange={(e) => form.setData('nama_enduser', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Nama POP Pelanggan</label>
                                <Select
                                    value={form.data.nama_pop}
                                    onChange={(val) => form.setData('nama_pop', val)}
                                    options={[{ value: '', label: 'Pilih POP...' }, ...popOptions.map((p) => ({ value: p, label: p }))]}
                                />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Daerah Pelanggan</label>
                                <input type="text" value={form.data.nama_daerah} onChange={(e) => form.setData('nama_daerah', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Kendala Pelanggan *</label>
                                <Select
                                    required
                                    value={form.data.kendala_enduser}
                                    onChange={(val) => form.setData('kendala_enduser', val)}
                                    options={kendalaOptions}
                                />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Media Pelanggan</label>
                                <Select
                                    value={form.data.media_enduser}
                                    onChange={(val) => form.setData('media_enduser', val)}
                                    options={[{ value: '', label: 'Pilih Media...' }, ...mediaOptions.map((m) => ({ value: m, label: m }))]}
                                />
                            </div>
                        </div>
                    </section>

                    <section className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3">
                        <div className="flex items-center gap-2 text-[13px] font-semibold text-[#111827]">
                            <Clock className="h-4 w-4 text-[#2142e7]" />
                            <span>Waktu & Durasi Gangguan</span>
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Waktu Mulai *</label>
                                <input type="datetime-local" required value={form.data.time_start} onChange={(e) => form.setData('time_start', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2" />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Waktu Selesai</label>
                                <input type="datetime-local" value={form.data.time_resolved} onChange={(e) => form.setData('time_resolved', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2" />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Durasi (Menit)</label>
                                <input type="text" disabled readOnly value={computedDuration} placeholder="Otomatis dihitung" className="w-full rounded-[12px] border border-[#e5e7eb] bg-[#f3f4f6] px-3 py-2 text-[#4b5563]" />
                            </div>
                        </div>
                    </section>

                    <section className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3">
                        <div className="flex items-center justify-between">
                            <div className="flex items-center gap-2 text-[13px] font-semibold text-[#111827]">
                                <Settings className="h-4 w-4 text-[#2142e7]" />
                                <span>Konfigurasi Perubahan</span>
                            </div>
                            <label className="inline-flex items-center gap-2">
                                <input type="checkbox" checked={form.data.has_change} onChange={(e) => form.setData('has_change', e.target.checked)} className="rounded border-[#d9dadc] text-[#2142e7]" />
                                <span>Ada perubahan perangkat?</span>
                            </label>
                        </div>
                        {form.data.has_change && (
                            <div className="space-y-3 pt-2 border-t border-[#e5e7eb]">
                                {([
                                    ['nama_router', 'Identity Router', 'RO-TANGERANG-01'],
                                    ['ip_router', 'IP Address Router', '103.x.x.x'],
                                    ['detail_perubahan', 'Detail Perubahan', 'Ganti SFP'],
                                ] as const).map(([field, label, ph]) => (
                                    <div key={field} className="space-y-1.5">
                                        <div className="flex justify-between">
                                            <label className="font-medium text-[#374151]">{label}</label>
                                            <button type="button" onClick={() => form.setData(field, [...form.data[field], ''])} className="text-[11px] font-medium text-[#2142e7]">+ Tambah</button>
                                        </div>
                                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                            {form.data[field].map((v, i) => (
                                                <div key={i} className="flex gap-1">
                                                    <input type="text" value={v} onChange={(e) => { const next = [...form.data[field]]; next[i] = e.target.value; form.setData(field, next); }} placeholder={ph} className="flex-1 rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-1.5" />
                                                    <button type="button" onClick={() => form.setData(field, form.data[field].filter((_, idx) => idx !== i))} className="p-1.5 text-[#70747d]"><X className="h-3.5 w-3.5" /></button>
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </section>

                    <section className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3">
                        <div className="flex items-center gap-2 text-[13px] font-semibold text-[#111827]">
                            <Wrench className="h-4 w-4 text-[#2142e7]" />
                            <span>Penanganan & Analisis</span>
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Detail Kendala</label>
                                <input type="text" value={form.data.detail_kendala} onChange={(e) => form.setData('detail_kendala', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2" />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Analisa Kendala</label>
                                <input type="text" value={form.data.analisa_kendala} onChange={(e) => form.setData('analisa_kendala', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2" />
                            </div>
                            <div className="sm:col-span-2">
                                <label className="block font-medium text-[#374151] mb-1">Detail Perbaikan</label>
                                <input type="text" value={form.data.detail_perbaikan} onChange={(e) => form.setData('detail_perbaikan', e.target.value)} placeholder="Contoh: Reset ONT, ganti kabel" className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2" />
                            </div>
                        </div>
                    </section>

                    <section className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3">
                        <div className="flex items-center gap-2 text-[13px] font-semibold text-[#111827]">
                            <MapPin className="h-4 w-4 text-[#2142e7]" />
                            <span>Petugas & Status</span>
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Nama NOC</label>
                                <input type="text" value={form.data.nama_noc} onChange={(e) => form.setData('nama_noc', e.target.value)} placeholder="Nama Petugas" className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2" />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Status *</label>
                                <Select
                                    required
                                    value={form.data.status_kendala}
                                    onChange={(val) => form.setData('status_kendala', val as 'Open' | 'Closed')}
                                    options={[
                                        { value: 'Open', label: 'Open' },
                                        { value: 'Closed', label: 'Closed' },
                                    ]}
                                />
                            </div>
                        </div>
                    </section>

                    <div className="flex justify-end gap-2 pt-3 border-t border-[#e5e7eb]">
                        <button type="button" onClick={() => setModalOpen(false)} className="arcade-btn-ghost px-4 py-2 text-xs">Batal</button>
                        <button type="submit" disabled={form.processing} className="arcade-btn-primary px-5 py-2 text-xs">Simpan</button>
                    </div>
                </form>
            </Modal>

            <Modal
                open={Boolean(viewing)}
                onClose={() => setViewing(null)}
                title="Detail End User Log"
                subtitle={viewing?.nama_enduser}
                maxWidth="lg"
                footer={
                    viewing && (
                        <div className="flex items-center justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => handleCopyWa(viewing)}
                                className="arcade-btn-ghost h-9 px-3.5 text-xs inline-flex items-center gap-1.5 text-emerald-700 border-emerald-200 hover:bg-emerald-50"
                            >
                                <Copy className="h-3.5 w-3.5" />
                                Copy Laporan WA
                            </button>
                            <button
                                type="button"
                                onClick={() => setViewing(null)}
                                className="arcade-btn-ghost h-9 px-4 text-xs"
                            >
                                Tutup
                            </button>
                        </div>
                    )
                }
            >
                {viewing && (
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        {[
                            ['Nama End User', viewing.nama_enduser],
                            ['POP / Daerah', `${viewing.nama_pop || '-'} · ${viewing.nama_daerah || '-'}`],
                            ['Kendala / Media', `${viewing.kendala_enduser || '-'} (${viewing.media_enduser || '-'})`],
                            ['Status / Durasi', `${viewing.status_kendala} · ${viewing.duration ?? '-'} mnt`],
                            ['Detail Kendala', viewing.detail_kendala || '-'],
                            ['Analisa Kendala', viewing.analisa_kendala || '-'],
                            ['Detail Perbaikan', viewing.detail_perbaikan || '-'],
                            ['Nama NOC', formatNocName(viewing.nama_noc)],
                        ].map(([k, v]) => (
                            <div key={k} className="rounded-lg border border-[#e5e7eb] bg-[#f9fafb] px-3 py-2">
                                <div className="text-[11px] text-[#70747d]">{k}</div>
                                <div className="mt-0.5 font-medium text-[#111827]">{v}</div>
                            </div>
                        ))}
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
