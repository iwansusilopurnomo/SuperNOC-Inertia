import { Head, router } from '@inertiajs/react';
import { Clock, Eye, Search, User, X } from '@/components/icons';
import { useState } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Modal from '@/components/Modal';
import Pagination from '@/components/Pagination';
import Select from '@/components/Select';
import type { Paginated } from '@/types';

interface AuditRow {
    id: number;
    created_at: string | null;
    causer_name: string;
    description: string;
    subject_type: string | null;
    model_label: string;
    target_record: string;
    log_name: string | null;
    attributes: Record<string, unknown>;
    old: Record<string, unknown>;
}

interface Props {
    records: Paginated<AuditRow>;
    subjectOptions: Array<{ value: string; label: string }>;
    filters: {
        search: string;
        description: string;
        subject_type: string;
        per_page: number;
    };
}

const formatActionLabel = (desc: string) => {
    switch ((desc || '').toLowerCase()) {
        case 'created':
            return 'Dibuat';
        case 'updated':
            return 'Diperbarui';
        case 'deleted':
            return 'Dihapus';
        default:
            return desc || '-';
    }
};

const actionBadgeClass = (desc: string) => {
    switch ((desc || '').toLowerCase()) {
        case 'created':
            return 'bg-emerald-50 text-emerald-700 border border-emerald-200';
        case 'updated':
            return 'bg-amber-50 text-amber-700 border border-amber-200';
        case 'deleted':
            return 'bg-rose-50 text-rose-700 border border-rose-200';
        default:
            return 'bg-[#2142e7]/10 text-[#2142e7] border border-[#2142e7]/20';
    }
};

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
        second: '2-digit',
    });
};

export default function AuditLogs({ records, subjectOptions, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [viewing, setViewing] = useState<AuditRow | null>(null);

    const applyFilters = (overrides: Record<string, string | number>) => {
        router.get(
            '/audit-logs',
            {
                search,
                description: filters.description,
                subject_type: filters.subject_type,
                per_page: filters.per_page,
                ...overrides,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const hasActiveFilters = Boolean(filters.search || filters.description || filters.subject_type);

    return (
        <AppLayout title="Audit Logs">
            <Head title="Daftar Audit Log" />

            <div className="space-y-4">
                <div className="arcade-card">
                    <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-[15px] font-semibold text-[#111827]">Daftar Audit Log</h2>
                            <p className="mt-0.5 text-xs text-[#70747d]">
                                Riwayat aktivitas perubahan data, pencatatan transaksi, dan audit trail pengguna sistem (read-only).
                            </p>
                        </div>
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
                                    placeholder="Cari pengguna, aksi, model..."
                                    className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <button type="submit" className="arcade-btn-dark h-9 px-3.5 rounded-[10px] text-xs">
                                Cari
                            </button>
                        </form>

                        <div className="flex flex-wrap items-center gap-2">
                            <div className="w-[140px]">
                                <Select
                                    size="sm"
                                    searchable={false}
                                    value={filters.description}
                                    onChange={(v) => applyFilters({ description: v })}
                                    options={[
                                        { value: '', label: 'Semua Aksi' },
                                        { value: 'created', label: 'Dibuat' },
                                        { value: 'updated', label: 'Diperbarui' },
                                        { value: 'deleted', label: 'Dihapus' },
                                    ]}
                                />
                            </div>
                            <div className="w-[180px]">
                                <Select
                                    size="sm"
                                    align="right"
                                    value={filters.subject_type}
                                    onChange={(v) => applyFilters({ subject_type: v })}
                                    options={[{ value: '', label: 'Semua Modul' }, ...subjectOptions]}
                                />
                            </div>
                            {hasActiveFilters && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSearch('');
                                        router.get('/audit-logs', { per_page: filters.per_page }, { preserveState: true, replace: true });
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
                                    <th className="px-4 py-3 text-center font-semibold">Waktu</th>
                                    <th className="px-3 py-3 text-center font-semibold">Pengguna</th>
                                    <th className="px-3 py-3 text-center font-semibold">Aksi</th>
                                    <th className="px-3 py-3 text-center font-semibold">Modul / Model</th>
                                    <th className="px-3 py-3 text-center font-semibold">Target Record</th>
                                    <th className="px-4 py-3 text-center font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e5e7eb]">
                                {records.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={6} className="px-4 py-12 text-center text-[#70747d]">
                                            <Clock className="h-6 w-6 mx-auto mb-2 opacity-50" />
                                            Belum ada log aktivitas tercatat.
                                        </td>
                                    </tr>
                                ) : (
                                    records.data.map((row) => (
                                        <tr key={row.id} className="hover:bg-[#f9fafb] transition-colors">
                                            <td className="px-4 py-3 text-center font-mono text-[11px] text-[#4b5563] whitespace-nowrap">
                                                {formatDateTime(row.created_at)}
                                            </td>
                                            <td className="px-3 py-3 text-center font-medium text-[#111827]">
                                                <span className="inline-flex items-center justify-center gap-1.5">
                                                    <User className="h-3.5 w-3.5 text-[#70747d]" />
                                                    {row.causer_name}
                                                </span>
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                <span
                                                    className={`inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${actionBadgeClass(row.description)}`}
                                                >
                                                    {formatActionLabel(row.description)}
                                                </span>
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                <span className="inline-flex rounded-md bg-[#f3f4f6] px-2 py-0.5 font-mono text-[11px] text-[#374151]">
                                                    {row.model_label}
                                                </span>
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563] font-mono text-[11px]">
                                                {row.target_record}
                                            </td>
                                            <td className="px-4 py-3 text-center">
                                                <button
                                                    type="button"
                                                    onClick={() => setViewing(row)}
                                                    title="Lihat Detail Perubahan"
                                                    className="rounded-lg p-1.5 text-[#4b5563] hover:bg-[#f3f4f6] hover:text-[#111827]"
                                                >
                                                    <Eye className="h-3.5 w-3.5" />
                                                </button>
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

            {/* View Detail Modal */}
            <Modal
                open={Boolean(viewing)}
                onClose={() => setViewing(null)}
                title={viewing ? `Audit Log #${viewing.id}` : 'Detail Audit Log'}
                subtitle={viewing ? `${viewing.causer_name} · ${formatDateTime(viewing.created_at)}` : ''}
                headerBadge={
                    viewing ? (
                        <span className={`inline-flex rounded-full px-2.5 py-1 text-[11px] font-semibold ${actionBadgeClass(viewing.description)}`}>
                            {formatActionLabel(viewing.description)}
                        </span>
                    ) : undefined
                }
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
                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3">
                                <div className="text-[11px] text-[#70747d]">Modul / Model</div>
                                <div className="mt-1 font-mono text-xs font-semibold text-[#111827]">{viewing.model_label}</div>
                            </div>
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3">
                                <div className="text-[11px] text-[#70747d]">Target Record</div>
                                <div className="mt-1 font-mono text-xs font-semibold text-[#111827]">{viewing.target_record}</div>
                            </div>
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3">
                                <div className="text-[11px] text-[#70747d]">Channel</div>
                                <div className="mt-1 font-mono text-xs font-semibold text-[#111827]">{viewing.log_name || 'default'}</div>
                            </div>
                        </div>

                        {Object.keys(viewing.attributes).length > 0 && (
                            <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                                <div className="px-4 py-2.5 bg-[#f9fafb] border-b border-[#e5e7eb] text-xs font-semibold text-[#111827]">
                                    Perubahan Atribut
                                </div>
                                <dl className="divide-y divide-[#e5e7eb] text-xs">
                                    {Object.entries(viewing.attributes).map(([key, val]) => {
                                        const oldVal = viewing.old[key];
                                        return (
                                            <div key={key} className="grid grid-cols-3 px-4 py-2 gap-2">
                                                <dt className="font-mono text-[#70747d] truncate">{key}</dt>
                                                <dd className="col-span-2 text-[#111827] break-all">
                                                    {oldVal !== undefined && (
                                                        <span className="line-through text-rose-600 mr-2">
                                                            {typeof oldVal === 'object' ? JSON.stringify(oldVal) : String(oldVal ?? '')}
                                                        </span>
                                                    )}
                                                    <span className="font-medium">
                                                        {typeof val === 'object' ? JSON.stringify(val) : String(val ?? '-')}
                                                    </span>
                                                </dd>
                                            </div>
                                        );
                                    })}
                                </dl>
                            </div>
                        )}
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
