import { Head, router, useForm } from '@inertiajs/react';
import { Activity, Eye, MessageSquare, Moon, Search, Send, Sun, Trash2, User, Users, X } from '@/components/icons';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import DatePicker, { toLocalDateTimeInput } from '@/components/DatePicker';
import Modal from '@/components/Modal';
import { confirmAction } from '@/components/ConfirmDialog';
import Pagination from '@/components/Pagination';
import Select from '@/components/Select';
import type { Paginated } from '@/types';

interface WaRow {
    id: number;
    created_at: string | null;
    event: string | null;
    direction: 'outgoing' | 'incoming';
    source: string;
    greeting_type: 'pagi' | 'siang' | 'sore' | 'malam' | null;
    device_id: string | null;
    device_name: string;
    is_group: boolean;
    group_name: string | null;
    contact_name: string | null;
    target_identifier: string | null;
    from: string | null;
    sender_name: string;
    body: string | null;
    payload: Record<string, unknown>;
}

interface DeviceOption {
    value: string;
    label: string;
}

interface Props {
    records: Paginated<WaRow>;
    devices: DeviceOption[];
    greetingStats: {
        pagi: number;
        siang: number;
        sore: number;
        malam: number;
    };
    filters: {
        search: string;
        range: string;
        greeting: string;
        device: string;
        per_page: number;
    };
}

const formatDateTime = (val?: string | null) => {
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
};

const GREETING_META: Record<
    'pagi' | 'siang' | 'sore' | 'malam',
    { label: string; badgeClass: string }
> = {
    pagi: {
        label: 'Selamat Pagi',
        badgeClass:
            'bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30',
    },
    siang: {
        label: 'Selamat Siang',
        badgeClass:
            'bg-sky-50 text-sky-700 border border-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30',
    },
    sore: {
        label: 'Selamat Sore',
        badgeClass:
            'bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-500/15 dark:text-orange-300 dark:border-orange-500/30',
    },
    malam: {
        label: 'Selamat Malam',
        badgeClass:
            'bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30',
    },
};

export default function WhatsappMessages({ records, devices, greetingStats, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [viewing, setViewing] = useState<WaRow | null>(null);
    const [loggingRow, setLoggingRow] = useState<WaRow | null>(null);
    const activityForm = useForm({
        nama_pelanggan: '',
        time_start: '',
    });

    const openActivityModal = (row: WaRow) => {
        const targetName = row.is_group
            ? (row.group_name || row.sender_name || '')
            : (row.contact_name || row.sender_name || '');
        activityForm.setData({
            nama_pelanggan: targetName.trim(),
            time_start: toLocalDateTimeInput(row.created_at),
        });
        activityForm.clearErrors();
        setViewing(null);
        setLoggingRow(row);
    };

    const submitActivityLog = (e: FormEvent) => {
        e.preventDefault();
        if (!loggingRow) return;
        activityForm.post(`/whatsapp-messages/${loggingRow.id}/to-activity-log`, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => setLoggingRow(null),
        });
    };

    const applyFilters = (overrides: Record<string, string | number>) => {
        router.get(
            '/whatsapp-messages',
            {
                search,
                range: filters.range,
                greeting: filters.greeting,
                device: filters.device,
                per_page: filters.per_page,
                ...overrides,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const toggleGreetingCard = (key: 'pagi' | 'siang' | 'sore' | 'malam') => {
        if (filters.greeting === key) {
            applyFilters({ greeting: 'all' });
        } else {
            applyFilters({ greeting: key });
        }
    };

    const handleDelete = async (row: WaRow) => {
        if (!(await confirmAction(`Hapus pesan "${row.sender_name}"?`))) return;
        router.delete(`/whatsapp-messages/${row.id}`, { preserveScroll: true });
    };

    const handleBulkDelete = async () => {
        if (selectedIds.length === 0) return;
        if (!(await confirmAction(`Hapus ${selectedIds.length} pesan WhatsApp yang dipilih?`))) return;
        router.post(
            '/whatsapp-messages/bulk-delete',
            { ids: selectedIds },
            { preserveScroll: true, onSuccess: () => setSelectedIds([]) }
        );
    };

    const hasActiveFilters =
        Boolean(filters.search) ||
        filters.greeting !== 'all' ||
        filters.device !== 'all';

    const allChecked = records.data.length > 0 && records.data.every((r) => selectedIds.includes(r.id));

    return (
        <AppLayout title="WhatsApp Messages">
            <Head title="Log Pesan & Sapaan WhatsApp" />

            <div className="space-y-4">
                {/* Page Header */}
                <div>
                    <h1 className="text-[22px] font-bold tracking-[-0.01em] text-[#111827] dark:text-white">
                        WhatsApp Messages & Rekap Sapaan
                    </h1>
                    <p className="text-[13px] text-[#4b5563] dark:text-[#a1a1aa] mt-0.5">
                        Hanya menampilkan pesan keluar berisi sapaan Selamat Pagi, Selamat Siang, Selamat Sore, dan Selamat Malam (baik dari HP/WA device yang terhubung maupun dari web).
                    </p>
                </div>

                {/* 4 Clickable Greeting KPI Cards */}
                <div className="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                    {(
                        [
                            { key: 'pagi', label: 'Selamat Pagi', count: greetingStats.pagi, icon: Sun },
                            { key: 'siang', label: 'Selamat Siang', count: greetingStats.siang, icon: Sun },
                            { key: 'sore', label: 'Selamat Sore', count: greetingStats.sore, icon: Sun },
                            { key: 'malam', label: 'Selamat Malam', count: greetingStats.malam, icon: Moon },
                        ] as const
                    ).map((item) => {
                        const Icon = item.icon;
                        const active = filters.greeting === item.key;
                        return (
                            <button
                                key={item.key}
                                type="button"
                                onClick={() => toggleGreetingCard(item.key)}
                                className={`text-left rounded-[14px] p-4 border transition ${
                                    active
                                        ? 'bg-[#2142e7]/5 border-[#2142e7] ring-1 ring-[#2142e7]/30 dark:bg-[#2142e7]/15 dark:border-[#2142e7]'
                                        : 'bg-white border-[#e5e7eb] hover:border-[#2142e7]/40 dark:bg-[#111113] dark:border-white/10 dark:hover:border-white/25'
                                }`}
                            >
                                <div className="flex items-center justify-between">
                                    <span className="text-[12px] font-semibold text-[#4b5563] dark:text-[#a1a1aa]">
                                        {item.label}
                                    </span>
                                    <Icon className={`h-4 w-4 ${active ? 'text-[#2142e7]' : 'text-[#70747d] dark:text-[#a1a1aa]'}`} />
                                </div>
                                <div className="mt-2 flex items-baseline gap-2">
                                    <span className="text-[22px] font-bold text-[#111827] dark:text-white">
                                        {item.count.toLocaleString('id-ID')}
                                    </span>
                                    <span className="text-[11px] text-[#70747d] dark:text-[#a1a1aa]">
                                        pesan terkirim
                                    </span>
                                </div>
                            </button>
                        );
                    })}
                </div>

                {/* Table Card */}
                <div className="arcade-card">
                    <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-[15px] font-semibold text-[#111827]">
                                Daftar Pesan WhatsApp
                            </h2>
                            <p className="mt-0.5 text-xs text-[#70747d]">
                                Klik kartu sapaan di atas atau gunakan filter di bawah untuk query pesan berdasarkan kata kunci sapaan & device.
                            </p>
                        </div>

                        {selectedIds.length > 0 && (
                            <button
                                type="button"
                                onClick={handleBulkDelete}
                                className="h-9 px-3.5 rounded-[10px] bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold inline-flex items-center gap-1.5 hover:bg-rose-100"
                            >
                                <Trash2 className="h-3.5 w-3.5" />
                                Hapus ({selectedIds.length})
                            </button>
                        )}
                    </div>

                    <div className="px-5 py-3.5 bg-[#f9fafb]/60 border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-2.5">
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                applyFilters({ search });
                            }}
                            className="flex items-center gap-2 w-full sm:flex-1 sm:min-w-[220px] sm:max-w-sm"
                        >
                            <div className="relative flex-1">
                                <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-[#70747d]" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Cari nomor, grup, device, isi pesan..."
                                    className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <button type="submit" className="arcade-btn-dark h-9 px-3.5 rounded-[10px] text-xs">
                                Cari
                            </button>
                        </form>

                        <div className="flex flex-wrap items-center gap-2">
                            <div className="w-[160px]">
                                <Select
                                    size="sm"
                                    searchable={false}
                                    value={filters.greeting}
                                    onChange={(v) => applyFilters({ greeting: v })}
                                    options={[
                                        { value: 'all', label: 'Semua Sapaan' },
                                        { value: 'pagi', label: 'Selamat Pagi' },
                                        { value: 'siang', label: 'Selamat Siang' },
                                        { value: 'sore', label: 'Selamat Sore' },
                                        { value: 'malam', label: 'Selamat Malam' },
                                    ]}
                                />
                            </div>
                            {devices.length > 0 && (
                                <div className="w-[165px]">
                                    <Select
                                        size="sm"
                                        searchable={false}
                                        value={filters.device}
                                        onChange={(v) => applyFilters({ device: v })}
                                        options={[
                                            { value: 'all', label: 'Semua Device' },
                                            ...devices,
                                        ]}
                                    />
                                </div>
                            )}
                            <div className="w-[150px]">
                                <Select
                                    size="sm"
                                    align="right"
                                    searchable={false}
                                    value={filters.range}
                                    onChange={(v) => applyFilters({ range: v })}
                                    options={[
                                        { value: 'today', label: 'Hari Ini' },
                                        { value: '3d', label: '3 Hari Terakhir' },
                                        { value: '30d', label: '30 Hari Terakhir' },
                                        { value: 'all', label: 'Semua Waktu' },
                                    ]}
                                />
                            </div>
                            {hasActiveFilters && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSearch('');
                                        applyFilters({
                                            search: '',
                                            greeting: 'all',
                                            device: 'all',
                                        });
                                    }}
                                    className="arcade-btn-ghost h-9 px-3 rounded-[10px] text-xs text-rose-600 inline-flex items-center gap-1"
                                >
                                    <X className="h-3.5 w-3.5" />
                                    Reset
                                </button>
                            )}
                        </div>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full text-xs">
                            <thead className="bg-[#f9fafb] border-b border-[#e5e7eb] text-[#4b5563]">
                                <tr>
                                    <th className="w-10 px-4 py-3 text-center">
                                        <input
                                            type="checkbox"
                                            checked={allChecked}
                                            onChange={() =>
                                                setSelectedIds(allChecked ? [] : records.data.map((r) => r.id))
                                            }
                                            className="rounded border-[#d9dadc] text-[#2142e7]"
                                        />
                                    </th>
                                    <th className="px-3 py-3 text-center font-semibold">Waktu</th>
                                    <th className="px-3 py-3 text-center font-semibold">Sumber & Sapaan</th>
                                    <th className="px-3 py-3 text-center font-semibold">Device</th>
                                    <th className="px-3 py-3 text-center font-semibold">Tujuan (Kontak / Grup)</th>
                                    <th className="px-3 py-3 text-center font-semibold">Pesan</th>
                                    <th className="px-4 py-3 text-center font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e5e7eb]">
                                {records.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={7} className="px-4 py-12 text-center text-[#70747d]">
                                            <MessageSquare className="h-6 w-6 mx-auto mb-2 opacity-50" />
                                            Belum ada pesan sapaan keluar yang cocok dengan filter ini.
                                        </td>
                                    </tr>
                                ) : (
                                    records.data.map((row) => (
                                        <tr key={row.id} className="hover:bg-[#f9fafb] transition-colors">
                                            <td className="px-4 py-3 text-center">
                                                <input
                                                    type="checkbox"
                                                    checked={selectedIds.includes(row.id)}
                                                    onChange={() =>
                                                        setSelectedIds((prev) =>
                                                            prev.includes(row.id)
                                                                ? prev.filter((id) => id !== row.id)
                                                                : [...prev, row.id]
                                                        )
                                                    }
                                                    className="rounded border-[#d9dadc] text-[#2142e7]"
                                                />
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-[11px] text-[#4b5563] whitespace-nowrap">
                                                {formatDateTime(row.created_at)}
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                <div className="inline-flex flex-wrap items-center justify-center gap-1">
                                                    <span className="inline-flex items-center gap-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 text-[10px] font-semibold dark:bg-emerald-500/15 dark:text-emerald-400 dark:border-emerald-500/30">
                                                        <Send className="h-2.5 w-2.5" />
                                                        {row.source === 'device' ? 'Keluar (HP)' : 'Keluar (Web)'}
                                                    </span>
                                                    {row.greeting_type && (
                                                        <span
                                                            className={`inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold ${GREETING_META[row.greeting_type].badgeClass}`}
                                                        >
                                                            {GREETING_META[row.greeting_type].label}
                                                        </span>
                                                    )}
                                                </div>
                                            </td>
                                            <td className="px-3 py-3 text-center text-[11px] text-[#4b5563] max-w-[140px]">
                                                <span className="block mx-auto truncate font-medium">
                                                    {row.device_name || '-'}
                                                </span>
                                            </td>
                                            <td className="px-3 py-3 text-center font-medium text-[#111827] max-w-[230px]">
                                                {row.is_group ? (
                                                    <div className="flex flex-col items-center gap-0.5">
                                                        <div className="flex items-center justify-center gap-1.5 min-w-0 max-w-full">
                                                            <span className="inline-flex shrink-0 items-center gap-1 rounded-md bg-violet-50 text-violet-700 border border-violet-200 px-1.5 py-0.5 text-[10px] font-semibold dark:bg-violet-500/15 dark:text-violet-300 dark:border-violet-500/30">
                                                                <Users className="h-2.5 w-2.5" />
                                                                Grup
                                                            </span>
                                                            <span
                                                                className="truncate font-semibold text-[#111827] dark:text-white"
                                                                title={row.group_name || row.sender_name}
                                                            >
                                                                {row.group_name || row.sender_name}
                                                            </span>
                                                        </div>
                                                        {row.contact_name && row.contact_name !== (row.group_name || row.sender_name) && (
                                                            <div className="flex items-center justify-center gap-1 text-[11px] font-normal text-[#6b7280] dark:text-[#a1a1aa] truncate max-w-full">
                                                                <User className="h-3 w-3 shrink-0 opacity-75" />
                                                                <span className="truncate">{row.contact_name}</span>
                                                            </div>
                                                        )}
                                                    </div>
                                                ) : (
                                                    <div className="flex flex-col items-center gap-0.5">
                                                        <div className="flex items-center justify-center gap-1.5 min-w-0 max-w-full">
                                                            <span className="inline-flex shrink-0 items-center gap-1 rounded-md bg-sky-50 text-sky-700 border border-sky-200 px-1.5 py-0.5 text-[10px] font-semibold dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30">
                                                                <User className="h-2.5 w-2.5" />
                                                                Kontak
                                                            </span>
                                                            <span
                                                                className="truncate font-semibold text-[#111827] dark:text-white"
                                                                title={row.contact_name || row.sender_name}
                                                            >
                                                                {row.contact_name || row.sender_name}
                                                            </span>
                                                        </div>
                                                        {row.target_identifier &&
                                                            row.target_identifier !== (row.contact_name || row.sender_name) && (
                                                                <div className="text-[10px] font-mono font-normal text-[#70747d] truncate max-w-full">
                                                                    {row.target_identifier}
                                                                </div>
                                                            )}
                                                    </div>
                                                )}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563] max-w-[280px]">
                                                <span className="block mx-auto truncate">{row.body || '-'}</span>
                                            </td>
                                            <td className="px-4 py-3 text-center">
                                                <div className="inline-flex items-center justify-center gap-1">
                                                    <button
                                                        type="button"
                                                        onClick={() => openActivityModal(row)}
                                                        title="Input ke Activity Log"
                                                        className="rounded-lg p-1.5 text-[#2142e7] hover:bg-[#2142e7]/10"
                                                    >
                                                        <Activity className="h-3.5 w-3.5" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => setViewing(row)}
                                                        title="Lihat Detail"
                                                        className="rounded-lg p-1.5 text-[#4b5563] hover:bg-[#f3f4f6] hover:text-[#111827]"
                                                    >
                                                        <Eye className="h-3.5 w-3.5" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => handleDelete(row)}
                                                        title="Hapus"
                                                        className="rounded-lg p-1.5 text-rose-600 hover:bg-rose-50"
                                                    >
                                                        <Trash2 className="h-3.5 w-3.5" />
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
                        data={records}
                        perPage={filters.per_page}
                        onPerPageChange={(n) => applyFilters({ per_page: n })}
                    />
                </div>
            </div>

            <Modal
                open={Boolean(viewing)}
                onClose={() => setViewing(null)}
                title={
                    viewing
                        ? viewing.is_group
                            ? `Grup: ${viewing.group_name || viewing.sender_name}`
                            : `Kontak: ${viewing.contact_name || viewing.sender_name}`
                        : 'Detail Pesan WhatsApp'
                }
                subtitle={
                    viewing
                        ? [
                              viewing.is_group && viewing.contact_name ? `Pengirim: ${viewing.contact_name}` : null,
                              viewing.target_identifier || viewing.from || '-',
                              formatDateTime(viewing.created_at),
                          ]
                              .filter(Boolean)
                              .join(' · ')
                        : ''
                }
                maxWidth="xl"
                footer={
                    <div className="flex flex-wrap items-center justify-end gap-2 w-full">
                        {viewing && (
                            <button
                                type="button"
                                onClick={() => openActivityModal(viewing)}
                                className="arcade-btn-primary h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                            >
                                <Activity className="h-3.5 w-3.5" />
                                Input ke Activity Log
                            </button>
                        )}
                        <button type="button" onClick={() => setViewing(null)} className="arcade-btn-ghost h-9 px-4 text-xs">
                            Tutup
                        </button>
                    </div>
                }
            >
                {viewing && (
                    <div className="space-y-4">
                        <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-4 text-xs text-[#111827] whitespace-pre-wrap">
                            {viewing.body || '(Tidak ada teks pesan)'}
                        </div>
                        <div className="space-y-1.5">
                            <div className="text-[11px] font-semibold text-[#70747d]">Webhook Payload (JSON)</div>
                            <pre className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3 text-[11px] font-mono text-[#374151] overflow-x-auto max-h-60">
                                {JSON.stringify(viewing.payload, null, 2)}
                            </pre>
                        </div>
                    </div>
                )}
            </Modal>

            {/* Quick Input to Activity Log Modal */}
            <Modal
                open={Boolean(loggingRow)}
                onClose={() => setLoggingRow(null)}
                title="Input ke Activity Log"
                subtitle="Hanya Tujuan (Nama Pelanggan) dan Waktu Mulai yang dimasukkan terlebih dahulu. Detail lain bisa dilengkapi di Reseller Logs."
                maxWidth="md"
                footer={
                    <div className="flex items-center justify-end gap-2 w-full">
                        <button
                            type="button"
                            onClick={() => setLoggingRow(null)}
                            className="arcade-btn-ghost h-9 px-4 text-xs"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            form="wa-to-activity-log-form"
                            disabled={activityForm.processing}
                            className="arcade-btn-primary h-9 px-4 text-xs inline-flex items-center gap-1.5 disabled:opacity-60"
                        >
                            <Activity className="h-3.5 w-3.5" />
                            {activityForm.processing ? 'Menyimpan...' : 'Simpan ke Activity Log'}
                        </button>
                    </div>
                }
            >
                <form id="wa-to-activity-log-form" onSubmit={submitActivityLog} className="space-y-3.5 text-xs">
                    <div>
                        <label className="block font-medium text-[#374151] mb-1">
                            Tujuan / Nama Pelanggan *
                        </label>
                        <input
                            type="text"
                            required
                            value={activityForm.data.nama_pelanggan}
                            onChange={(e) => activityForm.setData('nama_pelanggan', e.target.value)}
                            placeholder="Nama grup / kontak tujuan"
                            className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                        />
                        {activityForm.errors.nama_pelanggan && (
                            <p className="mt-1 text-[11px] text-rose-600">{activityForm.errors.nama_pelanggan}</p>
                        )}
                    </div>
                    <div>
                        <label className="block font-medium text-[#374151] mb-1">
                            Waktu Mulai (WIB) *
                        </label>
                        <DatePicker
                            required
                            mode="datetime"
                            value={activityForm.data.time_start}
                            onChange={(val) => activityForm.setData('time_start', val)}
                        />
                        {activityForm.errors.time_start && (
                            <p className="mt-1 text-[11px] text-rose-600">{activityForm.errors.time_start}</p>
                        )}
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
