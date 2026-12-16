import { Head, router, useForm } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import {
    Eye,
    HardDrive,
    Pencil,
    Plus,
    Search,
    Settings,
    Trash2,
    X,
} from '@/components/icons';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Modal from '@/components/Modal';
import Pagination from '@/components/Pagination';
import Select from '@/components/Select';
import type { Paginated } from '@/types';

interface InventoryRow {
    id: number;
    nama_perangkat: string;
    kategori_perangkat: string | null;
    vendor_perangkat: string | null;
    tipe_perangkat: string | null;
    sn_perangkat: string | null;
    jumlah_perangkat: number | null;
    lokasi_perangkat: string | null;
    tanggal_perangkat: string | null;
    status_perangkat: string | null;
    keterangan_perangkat: string | null;
}

interface Props {
    records: Paginated<InventoryRow>;
    filters: {
        search: string;
        kategori_perangkat: string;
        status_perangkat: string;
        per_page: number;
    };
}

const KATEGORI_OPTIONS = [
    { value: 'Router', label: 'Router' },
    { value: 'Switch', label: 'Switch' },
    { value: 'Server', label: 'Server' },
    { value: 'SFP1G', label: 'SFP1G' },
    { value: 'SFP10G', label: 'SFP10G' },
    { value: 'QSFP40G', label: 'QSFP40G' },
    { value: 'QSFP100G-CWDM4', label: 'QSFP100G-CWDM4' },
    { value: 'QSFP100G-LR4', label: 'QSFP100G-LR4' },
    { value: 'Kabel Patch Core', label: 'Kabel Patch Core' },
];

const STATUS_OPTIONS = [
    { value: 'Aktif', label: 'Aktif' },
    { value: 'Backup', label: 'Backup' },
    { value: 'Rusak', label: 'Rusak' },
    { value: 'Idle', label: 'Idle' },
];

const statusBadgeClass = (status?: string | null) => {
    switch (status) {
        case 'Aktif':
            return 'bg-emerald-50 text-emerald-700 border border-emerald-200';
        case 'Rusak':
            return 'bg-rose-50 text-rose-700 border border-rose-200';
        case 'Backup':
            return 'bg-amber-50 text-amber-700 border border-amber-200';
        case 'Idle':
            return 'bg-[#2142e7]/10 text-[#2142e7] border border-[#2142e7]/20';
        default:
            return 'bg-[#f3f4f6] text-[#4b5563] border border-[#e5e7eb]';
    }
};

const statusDotClass = (status?: string | null) => {
    switch (status) {
        case 'Aktif':
            return 'bg-emerald-500';
        case 'Rusak':
            return 'bg-rose-500';
        case 'Backup':
            return 'bg-amber-500';
        case 'Idle':
            return 'bg-[#2142e7]';
        default:
            return 'bg-[#70747d]';
    }
};

const formatDate = (val?: string | null) => {
    if (!val) return '-';
    const d = new Date(val);
    if (Number.isNaN(d.getTime())) return val;
    return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

const emptyForm = () => ({
    nama_perangkat: '',
    kategori_perangkat: '',
    vendor_perangkat: '',
    tipe_perangkat: '',
    sn_perangkat: '',
    jumlah_perangkat: '1',
    lokasi_perangkat: '',
    status_perangkat: 'Aktif',
    tanggal_perangkat: new Date().toISOString().slice(0, 10),
    keterangan_perangkat: '',
});

export default function DataInventories({ records, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<InventoryRow | null>(null);
    const [viewing, setViewing] = useState<InventoryRow | null>(null);
    const [createAnother, setCreateAnother] = useState(false);

    const form = useForm(emptyForm());

    const applyFilters = (overrides: Record<string, string | number>) => {
        router.get(
            '/data-inventory',
            {
                search,
                kategori_perangkat: filters.kategori_perangkat,
                status_perangkat: filters.status_perangkat,
                per_page: filters.per_page,
                ...overrides,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const resetFilters = () => {
        setSearch('');
        router.get('/data-inventory', { per_page: filters.per_page }, { preserveState: true, replace: true });
    };

    const openCreate = () => {
        setEditing(null);
        form.setData(emptyForm());
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (row: InventoryRow) => {
        setEditing(row);
        form.setData({
            nama_perangkat: row.nama_perangkat || '',
            kategori_perangkat: row.kategori_perangkat || '',
            vendor_perangkat: row.vendor_perangkat || '',
            tipe_perangkat: row.tipe_perangkat || '',
            sn_perangkat: row.sn_perangkat || '',
            jumlah_perangkat: row.jumlah_perangkat !== null && row.jumlah_perangkat !== undefined ? String(row.jumlah_perangkat) : '',
            lokasi_perangkat: row.lokasi_perangkat || '',
            status_perangkat: row.status_perangkat || '',
            tanggal_perangkat: row.tanggal_perangkat ? row.tanggal_perangkat.slice(0, 10) : '',
            keterangan_perangkat: row.keterangan_perangkat || '',
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submitForm = (e: FormEvent, keepOpen = false) => {
        e.preventDefault();
        setCreateAnother(keepOpen);
        if (editing) {
            form.put(`/data-inventory/${editing.id}`, {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post('/data-inventory', {
                preserveScroll: true,
                onSuccess: () => {
                    if (keepOpen) {
                        form.setData(emptyForm());
                        form.clearErrors();
                    } else {
                        setModalOpen(false);
                    }
                },
            });
        }
    };

    const handleDelete = async (row: InventoryRow) => {
        if (!(await confirmAction(`Hapus barang masuk "${row.nama_perangkat}"?`))) return;
        router.delete(`/data-inventory/${row.id}`, { preserveScroll: true });
    };

    const handleBulkDelete = async () => {
        if (selectedIds.length === 0) return;
        if (!(await confirmAction(`Hapus ${selectedIds.length} data barang masuk yang dipilih?`))) return;
        router.post(
            '/data-inventory/bulk-delete',
            { ids: selectedIds },
            { preserveScroll: true, onSuccess: () => setSelectedIds([]) }
        );
    };

    const hasActiveFilters = Boolean(filters.search || filters.kategori_perangkat || filters.status_perangkat);
    const allChecked = records.data.length > 0 && records.data.every((r) => selectedIds.includes(r.id));

    return (
        <AppLayout title="Barang Masuk (Inventory)">
            <Head title="Daftar Barang Masuk" />

            <div className="space-y-4">
                <div className="arcade-card">
                    {/* Card Header */}
                    <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-[15px] font-semibold text-[#111827]">
                                Daftar Barang Masuk
                            </h2>
                            <p className="mt-0.5 text-xs text-[#70747d]">
                                Daftar inventaris perangkat yang digunakan dalam infrastruktur jaringan.
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            {selectedIds.length > 0 && (
                                <button
                                    type="button"
                                    onClick={handleBulkDelete}
                                    className="h-9 px-3.5 rounded-[10px] bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold inline-flex items-center gap-1.5 hover:bg-rose-100 transition-colors"
                                >
                                    <Trash2 className="h-3.5 w-3.5" />
                                    Hapus ({selectedIds.length})
                                </button>
                            )}
                            <button
                                type="button"
                                onClick={openCreate}
                                className="arcade-btn-primary h-9 px-3.5 inline-flex items-center gap-1.5 text-xs"
                            >
                                <Plus className="h-4 w-4" />
                                Tambah Barang Masuk
                            </button>
                        </div>
                    </div>

                    {/* Search & Filter Toolbar */}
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
                                    placeholder="Cari perangkat, vendor, SN, lokasi..."
                                    className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <button type="submit" className="arcade-btn-dark h-9 px-3.5 rounded-[10px] text-xs">
                                Cari
                            </button>
                        </form>

                        <div className="flex flex-wrap items-center gap-2">
                            <div className="w-[170px]">
                                <Select
                                    size="sm"
                                    value={filters.kategori_perangkat}
                                    onChange={(v) => applyFilters({ kategori_perangkat: v })}
                                    options={[{ value: '', label: 'Semua Kategori' }, ...KATEGORI_OPTIONS]}
                                />
                            </div>
                            <div className="w-[135px]">
                                <Select
                                    size="sm"
                                    align="right"
                                    searchable={false}
                                    value={filters.status_perangkat}
                                    onChange={(v) => applyFilters({ status_perangkat: v })}
                                    options={[{ value: '', label: 'Semua Status' }, ...STATUS_OPTIONS]}
                                />
                            </div>
                            {hasActiveFilters && (
                                <button
                                    type="button"
                                    onClick={resetFilters}
                                    className="arcade-btn-ghost h-9 px-3 rounded-[10px] inline-flex items-center gap-1 text-xs text-rose-600"
                                >
                                    <X className="h-3.5 w-3.5" />
                                    Reset
                                </button>
                            )}
                        </div>
                    </div>

                    {/* Table */}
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
                                    <th className="px-3 py-3 text-center font-semibold">Nama Perangkat</th>
                                    <th className="px-3 py-3 text-center font-semibold">Kategori</th>
                                    <th className="px-3 py-3 text-center font-semibold">Vendor</th>
                                    <th className="px-3 py-3 text-center font-semibold">Tipe/Model</th>
                                    <th className="px-3 py-3 text-center font-semibold">Serial Number</th>
                                    <th className="px-3 py-3 text-center font-semibold">Jumlah</th>
                                    <th className="px-3 py-3 text-center font-semibold">Lokasi</th>
                                    <th className="px-3 py-3 text-center font-semibold">Tanggal Masuk</th>
                                    <th className="px-3 py-3 text-center font-semibold">Status</th>
                                    <th className="px-4 py-3 text-center font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e5e7eb]">
                                {records.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={11} className="px-4 py-12 text-center text-[#70747d]">
                                            Belum ada data barang masuk.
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
                                            <td className="px-3 py-3 text-center font-medium text-[#111827]">
                                                {row.nama_perangkat}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563]">
                                                {row.kategori_perangkat || '-'}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563]">
                                                {row.vendor_perangkat || '-'}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563]">
                                                {row.tipe_perangkat || '-'}
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-[11px] text-[#374151]">
                                                {row.sn_perangkat || '-'}
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono font-semibold text-[#111827]">
                                                {row.jumlah_perangkat ?? '-'}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563]">
                                                {row.lokasi_perangkat || '-'}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563] whitespace-nowrap">
                                                {formatDate(row.tanggal_perangkat)}
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                {row.status_perangkat ? (
                                                    <span
                                                        className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${statusBadgeClass(row.status_perangkat)}`}
                                                    >
                                                        <span className={`h-1.5 w-1.5 rounded-full ${statusDotClass(row.status_perangkat)}`} />
                                                        {row.status_perangkat}
                                                    </span>
                                                ) : (
                                                    '-'
                                                )}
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
                                                        onClick={() => openEdit(row)}
                                                        title="Edit"
                                                        className="rounded-lg p-1.5 text-[#4b5563] hover:bg-[#f3f4f6] hover:text-[#111827]"
                                                    >
                                                        <Pencil className="h-3.5 w-3.5" />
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

            {/* Create / Edit Modal */}
            <Modal
                open={modalOpen}
                onClose={() => setModalOpen(false)}
                title={editing ? 'Edit Barang Masuk' : 'Tambah Barang Masuk'}
                subtitle="Form inventaris perangkat masuk ke dalam stok jaringan"
                maxWidth="2xl"
                footer={
                    <div className="flex flex-wrap items-center justify-end gap-2">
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
                                onClick={(e) => submitForm(e, true)}
                                className="arcade-btn-ghost h-9 px-4 text-xs"
                            >
                                {form.processing && createAnother ? 'Menyimpan...' : 'Buat & Buat Lainnya'}
                            </button>
                        )}
                        <button
                            type="submit"
                            form="inventory-form"
                            disabled={form.processing}
                            className="arcade-btn-primary h-9 px-4 text-xs"
                        >
                            {form.processing && !createAnother
                                ? 'Menyimpan...'
                                : editing
                                ? 'Simpan Perubahan'
                                : 'Simpan Barang'}
                        </button>
                    </div>
                }
            >
                <form id="inventory-form" onSubmit={(e) => submitForm(e, false)} className="space-y-4">
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-4">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <HardDrive className="h-4 w-4 text-[#2142e7]" />
                            <span>Informasi Barang Masuk</span>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Nama Perangkat *</label>
                                <input
                                    type="text"
                                    required
                                    value={form.data.nama_perangkat}
                                    onChange={(e) => form.setData('nama_perangkat', e.target.value)}
                                    placeholder="Masukkan nama perangkat"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Kategori Perangkat</label>
                                <Select
                                    value={form.data.kategori_perangkat}
                                    onChange={(v) => form.setData('kategori_perangkat', v)}
                                    placeholder="Pilih kategori perangkat"
                                    options={[{ value: '', label: 'Pilih kategori perangkat' }, ...KATEGORI_OPTIONS]}
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Vendor Perangkat</label>
                                <input
                                    type="text"
                                    value={form.data.vendor_perangkat}
                                    onChange={(e) => form.setData('vendor_perangkat', e.target.value)}
                                    placeholder="Masukkan nama vendor"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Tipe/Model Perangkat</label>
                                <input
                                    type="text"
                                    value={form.data.tipe_perangkat}
                                    onChange={(e) => form.setData('tipe_perangkat', e.target.value)}
                                    placeholder="Masukkan tipe atau model"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Serial Number</label>
                                <input
                                    type="text"
                                    value={form.data.sn_perangkat}
                                    onChange={(e) => form.setData('sn_perangkat', e.target.value)}
                                    placeholder="Masukkan serial number"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 font-mono text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Jumlah</label>
                                <input
                                    type="number"
                                    min={0}
                                    value={form.data.jumlah_perangkat}
                                    onChange={(e) => form.setData('jumlah_perangkat', e.target.value)}
                                    placeholder="Jumlah perangkat masuk"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                        </div>
                    </div>

                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-4">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <Settings className="h-4 w-4 text-[#2142e7]" />
                            <span>Status &amp; Keterangan</span>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Lokasi Perangkat</label>
                                <input
                                    type="text"
                                    value={form.data.lokasi_perangkat}
                                    onChange={(e) => form.setData('lokasi_perangkat', e.target.value)}
                                    placeholder="Lokasi penyimpanan perangkat"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Status Perangkat</label>
                                <Select
                                    searchable={false}
                                    value={form.data.status_perangkat}
                                    onChange={(v) => form.setData('status_perangkat', v)}
                                    placeholder="Pilih status"
                                    options={[{ value: '', label: 'Pilih status' }, ...STATUS_OPTIONS]}
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Tanggal Masuk *</label>
                                <input
                                    type="date"
                                    required
                                    value={form.data.tanggal_perangkat}
                                    onChange={(e) => form.setData('tanggal_perangkat', e.target.value)}
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Keterangan</label>
                                <input
                                    type="text"
                                    value={form.data.keterangan_perangkat}
                                    onChange={(e) => form.setData('keterangan_perangkat', e.target.value)}
                                    placeholder="Keterangan tambahan"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                        </div>
                    </div>
                </form>
            </Modal>

            {/* View Detail Modal */}
            <Modal
                open={Boolean(viewing)}
                onClose={() => setViewing(null)}
                title={viewing?.nama_perangkat ?? 'Detail Inventory'}
                subtitle={viewing ? `${viewing.kategori_perangkat || '-'} · ${viewing.vendor_perangkat || '-'}` : ''}
                headerBadge={
                    viewing?.status_perangkat ? (
                        <span
                            className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ${statusBadgeClass(viewing.status_perangkat)}`}
                        >
                            <span className={`h-1.5 w-1.5 rounded-full ${statusDotClass(viewing.status_perangkat)}`} />
                            {viewing.status_perangkat}
                        </span>
                    ) : undefined
                }
                maxWidth="lg"
                footer={
                    viewing && (
                        <div className="flex items-center justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => {
                                    const target = viewing;
                                    setViewing(null);
                                    openEdit(target);
                                }}
                                className="arcade-btn-primary h-9 px-4 text-xs"
                            >
                                Edit Data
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
                    <div className="space-y-4">
                        <div className="grid grid-cols-3 gap-2.5">
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3 text-center">
                                <div className="text-[11px] text-[#70747d]">Sisa Stok</div>
                                <div className="mt-1 font-mono text-base font-bold text-[#2142e7]">
                                    {viewing.jumlah_perangkat ?? 0}
                                </div>
                            </div>
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3 text-center">
                                <div className="text-[11px] text-[#70747d]">Tanggal Masuk</div>
                                <div className="mt-1 text-xs font-semibold text-[#111827]">
                                    {formatDate(viewing.tanggal_perangkat)}
                                </div>
                            </div>
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3 text-center">
                                <div className="text-[11px] text-[#70747d]">Lokasi</div>
                                <div className="mt-1 text-xs font-semibold text-[#111827] truncate">
                                    {viewing.lokasi_perangkat || '-'}
                                </div>
                            </div>
                        </div>

                        <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                            <dl className="divide-y divide-[#e5e7eb] text-xs">
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Tipe / Model</dt>
                                    <dd className="col-span-2 text-[#111827]">{viewing.tipe_perangkat || '-'}</dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Serial Number</dt>
                                    <dd className="col-span-2 font-mono text-[#111827]">{viewing.sn_perangkat || '-'}</dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Keterangan</dt>
                                    <dd className="col-span-2 text-[#4b5563]">{viewing.keterangan_perangkat || '-'}</dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
