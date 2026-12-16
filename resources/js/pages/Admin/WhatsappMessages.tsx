import { Head, router } from '@inertiajs/react';
import { Eye, MessageSquare, Search, Trash2, X } from '@/components/icons';
import { useState } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Modal from '@/components/Modal';
import Pagination from '@/components/Pagination';
import Select from '@/components/Select';
import type { Paginated } from '@/types';

interface WaRow {
    id: number;
    created_at: string | null;
    event: string | null;
    device_id: string | null;
    from: string | null;
    sender_name: string;
    body: string | null;
    payload: Record<string, unknown>;
}

interface Props {
    records: Paginated<WaRow>;
    filters: {
        search: string;
        range: string;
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

export default function WhatsappMessages({ records, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [viewing, setViewing] = useState<WaRow | null>(null);

    const applyFilters = (overrides: Record<string, string | number>) => {
        router.get(
            '/whatsapp-messages',
            {
                search,
                range: filters.range,
                per_page: filters.per_page,
                ...overrides,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const handleDelete = (row: WaRow) => {
        if (!confirm(`Hapus pesan dari "${row.sender_name}"?`)) return;
        router.delete(`/whatsapp-messages/${row.id}`, { preserveScroll: true });
    };

    const handleBulkDelete = () => {
        if (selectedIds.length === 0) return;
        if (!confirm(`Hapus ${selectedIds.length} pesan WhatsApp yang dipilih?`)) return;
        router.post(
            '/whatsapp-messages/bulk-delete',
            { ids: selectedIds },
            { preserveScroll: true, onSuccess: () => setSelectedIds([]) }
        );
    };

    const allChecked = records.data.length > 0 && records.data.every((r) => selectedIds.includes(r.id));

    return (
        <AppLayout title="WhatsApp Messages">
            <Head title="Daftar Pesan WhatsApp Masuk" />

            <div className="space-y-4">
                <div className="arcade-card">
                    <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-[15px] font-semibold text-[#111827]">
                                Daftar Pesan WhatsApp Masuk
                            </h2>
                            <p className="mt-0.5 text-xs text-[#70747d]">
                                Semua pesan masuk dari webhook GoWA yang tercatat otomatis oleh sistem.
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
                            className="flex items-center gap-2 flex-1 min-w-[220px] max-w-sm"
                        >
                            <div className="relative flex-1">
                                <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-[#70747d]" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Cari pengirim, event, isi pesan..."
                                    className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <button type="submit" className="arcade-btn-dark h-9 px-3.5 rounded-[10px] text-xs">
                                Cari
                            </button>
                        </form>

                        <div className="flex items-center gap-2">
                            <div className="w-[160px]">
                                <Select
                                    size="sm"
                                    align="right"
                                    searchable={false}
                                    value={filters.range}
                                    onChange={(v) => applyFilters({ range: v })}
                                    options={[
                                        { value: '3d', label: '3 Hari Terakhir' },
                                        { value: '30d', label: '30 Hari Terakhir' },
                                        { value: 'all', label: 'Semua Waktu' },
                                    ]}
                                />
                            </div>
                            {filters.search && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSearch('');
                                        applyFilters({ search: '' });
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
                                    <th className="px-3 py-3 text-center font-semibold">Diterima</th>
                                    <th className="px-3 py-3 text-center font-semibold">Event</th>
                                    <th className="px-3 py-3 text-center font-semibold">Device ID</th>
                                    <th className="px-3 py-3 text-center font-semibold">Dari</th>
                                    <th className="px-3 py-3 text-center font-semibold">Pesan</th>
                                    <th className="px-4 py-3 text-center font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e5e7eb]">
                                {records.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={7} className="px-4 py-12 text-center text-[#70747d]">
                                            <MessageSquare className="h-6 w-6 mx-auto mb-2 opacity-50" />
                                            Belum ada pesan WhatsApp masuk pada rentang waktu ini.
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
                                                <span className="inline-flex rounded-full bg-[#2142e7]/10 text-[#2142e7] px-2.5 py-0.5 text-[10px] font-semibold">
                                                    {row.event || '-'}
                                                </span>
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-[11px] text-[#4b5563] max-w-[150px]">
                                                <span className="block mx-auto truncate">{row.device_id || '-'}</span>
                                            </td>
                                            <td className="px-3 py-3 text-center font-medium text-[#111827]">
                                                {row.sender_name}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563] max-w-[260px]">
                                                <span className="block mx-auto truncate">{row.body || '-'}</span>
                                            </td>
                                            <td className="px-4 py-3 text-center">
                                                <div className="inline-flex items-center justify-center gap-1">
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
                title={viewing?.sender_name ?? 'Detail Pesan WhatsApp'}
                subtitle={viewing ? `${viewing.from || '-'} · ${formatDateTime(viewing.created_at)}` : ''}
                maxWidth="xl"
                footer={
                    <div className="flex justify-end">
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
        </AppLayout>
    );
}
