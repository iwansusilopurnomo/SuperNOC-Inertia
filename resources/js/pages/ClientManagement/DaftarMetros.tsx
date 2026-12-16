import { Head, router, useForm } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import { Copy, Eye, MapPin, Pencil, Plus, Search, Trash2, User, Zap } from '@/components/icons';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Modal from '@/components/Modal';
import Pagination from '@/components/Pagination';
import Select from '@/components/Select';
import type { Paginated } from '@/types';

interface MetroRow {
    id: number;
    nama_pelanggan: string;
    nama_metro: string;
    site_metro: string | null;
    status_metro: string | null;
    kapasitas_metro: string | null;
    id_metro: string | null;
    nama_sales: string | null;
    aktivasi_metro: string | null;
    alamat_originate: string | null;
    alamat_terminate: string | null;
}

interface Props {
    records: Paginated<MetroRow>;
    knownMetros: string[];
    filters: { search: string; metro: string; status: string; per_page: number };
}

const metroStatusBadgeClass = (status: string | null) => {
    switch (String(status ?? '').toLowerCase()) {
        case 'aktif':
            return 'bg-emerald-50 text-emerald-700 border border-emerald-200';
        case 'progress':
            return 'bg-sky-50 text-sky-700 border border-sky-200';
        case 'pending':
            return 'bg-amber-50 text-amber-700 border border-amber-200';
        case 'dismantle':
        case 'nonaktif':
        case 'terminated':
            return 'bg-rose-50 text-rose-700 border border-rose-200';
        default:
            return 'bg-[#f3f4f6] text-[#374151] border border-[#e5e7eb]';
    }
};

const metroStatusDotClass = (status: string | null) => {
    switch (String(status ?? '').toLowerCase()) {
        case 'aktif':
            return 'bg-emerald-500';
        case 'progress':
            return 'bg-sky-500';
        case 'pending':
            return 'bg-amber-500';
        case 'dismantle':
        case 'nonaktif':
        case 'terminated':
            return 'bg-rose-500';
        default:
            return 'bg-[#70747d]';
    }
};

export default function DaftarMetros({ records, knownMetros, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<MetroRow | null>(null);
    const [viewing, setViewing] = useState<MetroRow | null>(null);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);

    const form = useForm({
        nama_pelanggan: '',
        nama_sales: '',
        nama_metro: '',
        site_metro: '',
        kapasitas_metro: '',
        id_metro: '',
        alamat_originate: '',
        alamat_terminate: '',
        aktivasi_metro: '',
        status_metro: 'aktif',
    });

    const applyFilters = (overrides: Record<string, string | number> = {}) => {
        router.get(
            '/daftar-metro',
            { search, metro: filters.metro, status: filters.status, per_page: filters.per_page, ...overrides },
            { preserveState: true, replace: true }
        );
    };

    const openCreate = () => {
        setEditing(null);
        form.reset();
        form.setData('status_metro', 'aktif');
        setModalOpen(true);
    };

    const openEdit = (row: MetroRow) => {
        setEditing(row);
        form.setData({
            nama_pelanggan: row.nama_pelanggan ?? '',
            nama_sales: row.nama_sales ?? '',
            nama_metro: row.nama_metro ?? '',
            site_metro: row.site_metro ?? '',
            kapasitas_metro: row.kapasitas_metro ?? '',
            id_metro: row.id_metro ?? '',
            alamat_originate: row.alamat_originate ?? '',
            alamat_terminate: row.alamat_terminate ?? '',
            aktivasi_metro: row.aktivasi_metro ? row.aktivasi_metro.replace(' ', 'T').slice(0, 16) : '',
            status_metro: (row.status_metro ?? 'aktif').toLowerCase(),
        });
        setModalOpen(true);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.put(`/daftar-metro/${editing.id}`, { onSuccess: () => setModalOpen(false) });
        } else {
            form.post('/daftar-metro', { onSuccess: () => setModalOpen(false) });
        }
    };

    const copyText = (text: string | null) => {
        if (text) navigator.clipboard?.writeText(text);
    };

    return (
        <AppLayout title="Daftar Metro">
            <Head title="Daftar Metro" />

            <div className="arcade-card">
                {/* Header Row */}
                <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <div>
                        <h2 className="text-[15px] font-semibold text-[#111827] tracking-[-0.015em]">
                            Daftar Jaringan Metro
                        </h2>
                        <p className="mt-0.5 text-xs text-[#70747d]">
                            Data sirkuit metro per pelanggan mencakup vendor, site, kapasitas, ID metro, dan sales.
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        {selectedIds.length > 0 && (
                            <button
                                type="button"
                                onClick={async () => {
                                    if (!(await confirmAction(`Hapus ${selectedIds.length} data metro?`))) return;
                                    router.post('/daftar-metro/bulk-delete', { ids: selectedIds }, { onSuccess: () => setSelectedIds([]) });
                                }}
                                className="arcade-btn-dark h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                            >
                                <Trash2 className="h-3.5 w-3.5" />
                                Hapus ({selectedIds.length})
                            </button>
                        )}
                        <button type="button" onClick={openCreate} className="arcade-btn-primary h-9 px-4 text-xs inline-flex items-center gap-1.5">
                            <Plus className="h-4 w-4" />
                            Tambah Daftar Metro
                        </button>
                    </div>
                </div>

                {/* Search & Filter Toolbar */}
                <div className="px-5 py-3.5 bg-[#f9fafb]/60 border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-2.5">
                    <form onSubmit={(e) => { e.preventDefault(); applyFilters({ search, page: 1 }); }} className="flex items-center gap-2 flex-1 min-w-[240px] max-w-md">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-[#70747d]" />
                            <input type="text" value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Cari pelanggan, ID metro, site, sales..." className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]" />
                        </div>
                        <button type="submit" className="arcade-btn-dark h-9 px-4 text-xs shrink-0">Cari</button>
                    </form>

                    <div className="flex flex-wrap items-center gap-2">
                        <Select
                            size="sm"
                            value={filters.metro}
                            onChange={(val) => applyFilters({ metro: val, page: 1 })}
                            options={[
                                { value: '', label: 'Semua Vendor Metro' },
                                ...knownMetros.map((m) => ({ value: m, label: m })),
                            ]}
                            className="w-52"
                        />
                        <Select
                            size="sm"
                            value={filters.status}
                            onChange={(val) => applyFilters({ status: val, page: 1 })}
                            options={[
                                { value: '', label: 'Semua Status' },
                                { value: 'aktif', label: 'Aktif' },
                                { value: 'nonaktif', label: 'Nonaktif' },
                                { value: 'progress', label: 'Progress' },
                                { value: 'pending', label: 'Pending' },
                            ]}
                            className="w-36"
                        />
                        {(filters.metro || filters.status || filters.search) && (
                            <button
                                type="button"
                                onClick={() => {
                                    setSearch('');
                                    router.get('/daftar-metro', { per_page: filters.per_page }, { preserveState: true, replace: true });
                                }}
                                className="h-9 px-3 rounded-[10px] text-xs font-medium text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"
                            >
                                Reset
                            </button>
                        )}
                    </div>
                </div>

                <div className="overflow-x-auto">
                    <table className="w-full text-center text-xs">
                        <thead className="bg-[#f9fafb] text-[#4b5563] border-b border-[#e5e7eb]">
                            <tr>
                                <th className="px-4 py-3 w-8">
                                    <input type="checkbox" checked={records.data.length > 0 && selectedIds.length === records.data.length} onChange={() => setSelectedIds(selectedIds.length === records.data.length ? [] : records.data.map((r) => r.id))} className="rounded border-[#d9dadc] text-[#2142e7]" />
                                </th>
                                <th className="px-4 py-3 font-semibold">Pelanggan</th>
                                <th className="px-4 py-3 font-semibold">Vendor Metro</th>
                                <th className="px-4 py-3 font-semibold">Site / ID Metro</th>
                                <th className="px-4 py-3 font-semibold">Kapasitas</th>
                                <th className="px-4 py-3 font-semibold">Sales</th>
                                <th className="px-4 py-3 font-semibold">Status</th>
                                <th className="px-4 py-3 font-semibold text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[#e5e7eb]/70">
                            {records.data.length === 0 ? (
                                <tr><td colSpan={8} className="px-4 py-10 text-center text-[#70747d]">Belum ada data metro.</td></tr>
                            ) : (
                                records.data.map((row) => (
                                    <tr key={row.id} className="hover:bg-[#f9fafb]/70">
                                        <td className="px-4 py-3">
                                            <input type="checkbox" checked={selectedIds.includes(row.id)} onChange={() => setSelectedIds((prev) => prev.includes(row.id) ? prev.filter((x) => x !== row.id) : [...prev, row.id])} className="rounded border-[#d9dadc] text-[#2142e7]" />
                                        </td>
                                        <td className="px-4 py-3 font-medium text-[#111827]">{row.nama_pelanggan}</td>
                                        <td className="px-4 py-3 text-[#374151]">{row.nama_metro}</td>
                                        <td className="px-4 py-3 text-[#4b5563]">
                                            <div className="flex items-center justify-center gap-1 font-mono text-[11px]">
                                                <span>{row.id_metro || '-'}</span>
                                                {row.id_metro && (
                                                    <button type="button" onClick={() => copyText(row.id_metro)} title="Copy ID Metro" className="text-[#70747d] hover:text-[#2142e7]"><Copy className="h-3 w-3" /></button>
                                                )}
                                            </div>
                                            {row.site_metro && <div className="text-[11px] text-[#70747d]">{row.site_metro}</div>}
                                        </td>
                                        <td className="px-4 py-3 text-[#4b5563]">{row.kapasitas_metro || '-'}</td>
                                        <td className="px-4 py-3 text-[#4b5563]">{row.nama_sales || '-'}</td>
                                        <td className="px-4 py-3">
                                            <span className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold capitalize ${metroStatusBadgeClass(row.status_metro)}`}>
                                                <span className={`h-1.5 w-1.5 rounded-full ${metroStatusDotClass(row.status_metro)}`} />
                                                {row.status_metro || '-'}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-center whitespace-nowrap">
                                            <button type="button" onClick={() => setViewing(row)} className="rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"><Eye className="h-3.5 w-3.5" /></button>
                                            <button type="button" onClick={() => openEdit(row)} className="rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"><Pencil className="h-3.5 w-3.5" /></button>
                                            <button type="button" onClick={async () => { if ((await confirmAction(`Hapus metro "${row.nama_pelanggan}"?`))) router.delete(`/daftar-metro/${row.id}`, { preserveScroll: true }); }} className="rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"><Trash2 className="h-3.5 w-3.5" /></button>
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
                    perPageOptions={[10, 25, 50, 200]}
                    onPerPageChange={(n) => applyFilters({ per_page: n, page: 1 })}
                />
            </div>

            {/* 1:1 Filament DaftarMetroForm Modal */}
            <Modal open={modalOpen} onClose={() => setModalOpen(false)} title={editing ? 'Edit Daftar Metro' : 'Tambah Daftar Metro'} maxWidth="2xl">
                <form onSubmit={submit} className="space-y-4 text-xs">
                    <section className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3">
                        <div className="flex items-center gap-2 text-[13px] font-semibold text-[#111827]">
                            <User className="h-4 w-4 text-[#2142e7]" />
                            <span>Informasi Pelanggan & Sales</span>
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Nama Pelanggan *</label>
                                <input type="text" required value={form.data.nama_pelanggan} onChange={(e) => form.setData('nama_pelanggan', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Nama Sales *</label>
                                <input type="text" required value={form.data.nama_sales} onChange={(e) => form.setData('nama_sales', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                            </div>
                        </div>
                    </section>

                    <section className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3">
                        <div className="flex items-center gap-2 text-[13px] font-semibold text-[#111827]">
                            <Zap className="h-4 w-4 text-[#2142e7]" />
                            <span>Informasi Layanan Metro</span>
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Nama Vendor Metro *</label>
                                <Select
                                    searchable
                                    required
                                    value={form.data.nama_metro}
                                    onChange={(val) => form.setData('nama_metro', val)}
                                    placeholder="Pilih Vendor Metro..."
                                    options={
                                        form.data.nama_metro && !knownMetros.includes(form.data.nama_metro)
                                            ? [form.data.nama_metro, ...knownMetros]
                                            : knownMetros
                                    }
                                />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Site Metro *</label>
                                <input type="text" required value={form.data.site_metro} onChange={(e) => form.setData('site_metro', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Kapasitas Metro *</label>
                                <input type="text" required value={form.data.kapasitas_metro} onChange={(e) => form.setData('kapasitas_metro', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">ID Metro *</label>
                                <input type="text" required value={form.data.id_metro} onChange={(e) => form.setData('id_metro', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                            </div>
                        </div>
                    </section>

                    <section className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3">
                        <div className="flex items-center gap-2 text-[13px] font-semibold text-[#111827]">
                            <MapPin className="h-4 w-4 text-[#2142e7]" />
                            <span>Lokasi & Aktivasi</span>
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Alamat Originate *</label>
                                <input type="text" required value={form.data.alamat_originate} onChange={(e) => form.setData('alamat_originate', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Alamat Terminate *</label>
                                <input type="text" required value={form.data.alamat_terminate} onChange={(e) => form.setData('alamat_terminate', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Tanggal Aktivasi Metro *</label>
                                <input type="datetime-local" required value={form.data.aktivasi_metro} onChange={(e) => form.setData('aktivasi_metro', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Status Metro *</label>
                                <Select
                                    required
                                    value={form.data.status_metro}
                                    onChange={(val) => form.setData('status_metro', val)}
                                    options={[
                                        { value: 'aktif', label: 'Aktif' },
                                        { value: 'nonaktif', label: 'Nonaktif' },
                                        { value: 'progress', label: 'Progress' },
                                        { value: 'pending', label: 'Pending' },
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
                title={viewing?.nama_pelanggan ?? 'Detail Metro'}
                subtitle={viewing ? `${viewing.nama_metro} · ${viewing.kapasitas_metro || '-'}` : ''}
                headerBadge={
                    viewing && (
                        <span
                            className={`inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold border ${
                                String(viewing.status_metro).toLowerCase() === 'aktif'
                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                    : 'bg-rose-50 text-rose-700 border-rose-200'
                            }`}
                        >
                            {viewing.status_metro || '-'}
                        </span>
                    )
                }
                footer={
                    viewing && (
                        <>
                            <span className="text-xs text-[#70747d]">
                                Sales: <strong className="text-[#111827]">{viewing.nama_sales || '-'}</strong>
                            </span>
                            <div className="flex items-center gap-2">
                                <button
                                    type="button"
                                    onClick={() => {
                                        const t = viewing;
                                        setViewing(null);
                                        openEdit(t);
                                    }}
                                    className="arcade-btn-primary h-9 px-4 text-xs inline-flex items-center gap-1.5"
                                >
                                    <Pencil className="h-3.5 w-3.5" />
                                    Edit Metro
                                </button>
                                <button type="button" onClick={() => setViewing(null)} className="arcade-btn-ghost h-9 px-4 text-xs">
                                    Tutup
                                </button>
                            </div>
                        </>
                    )
                }
                maxWidth="xl"
            >
                {viewing && (
                    <div className="space-y-4 text-xs">
                        <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                            <dl className="divide-y divide-[#e5e7eb]/70 px-4">
                                {[
                                    ['ID Metro', viewing.id_metro || '-'],
                                    ['Site Metro', viewing.site_metro || '-'],
                                    ['Vendor Metro', viewing.nama_metro],
                                    ['Kapasitas', viewing.kapasitas_metro || '-'],
                                    ['Tanggal Aktivasi', viewing.aktivasi_metro || '-'],
                                ].map(([k, v]) => (
                                    <div key={k} className="py-2.5 flex justify-between gap-3">
                                        <dt className="text-[#70747d]">{k}</dt>
                                        <dd className="font-medium text-[#111827] text-right">{v}</dd>
                                    </div>
                                ))}
                            </dl>
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div className="rounded-[14px] border border-[#e5e7eb] bg-white p-4">
                                <div className="text-[11px] font-semibold uppercase tracking-wider text-[#70747d] mb-1">
                                    Alamat Originate
                                </div>
                                <div className="text-[#111827] leading-relaxed">{viewing.alamat_originate || '-'}</div>
                            </div>
                            <div className="rounded-[14px] border border-[#e5e7eb] bg-white p-4">
                                <div className="text-[11px] font-semibold uppercase tracking-wider text-[#70747d] mb-1">
                                    Alamat Terminate
                                </div>
                                <div className="text-[#111827] leading-relaxed">{viewing.alamat_terminate || '-'}</div>
                            </div>
                        </div>
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
