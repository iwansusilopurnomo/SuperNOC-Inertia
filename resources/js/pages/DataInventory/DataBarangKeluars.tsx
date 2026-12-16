import { Head, router, useForm } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import {
    AlertCircle,
    Eye,
    HardDrive,
    Pencil,
    Plus,
    Search,
    Trash2,
    X,
} from '@/components/icons';
import { useMemo, useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Modal from '@/components/Modal';
import Pagination from '@/components/Pagination';
import Select from '@/components/Select';
import type { Paginated } from '@/types';

interface InventoryOption {
    id: number;
    nama_perangkat: string;
    kategori_perangkat: string | null;
    jumlah_perangkat: number | null;
    lokasi_perangkat: string | null;
}

interface BarangKeluarRow {
    id: number;
    slug?: string | null;
    data_inventory_id: number;
    jumlah_keluar: number;
    tanggal_keluar: string;
    lokasi_keluar: string | null;
    keterangan_keluar: string | null;
    foto_keluar: string | null;
    inventory?: {
        id: number;
        nama_perangkat: string;
        kategori_perangkat?: string | null;
        vendor_perangkat?: string | null;
        tipe_perangkat?: string | null;
        sn_perangkat?: string | null;
        jumlah_perangkat?: number | null;
        lokasi_perangkat?: string | null;
    } | null;
}

interface Props {
    records: Paginated<BarangKeluarRow>;
    inventories: InventoryOption[];
    filters: {
        search: string;
        data_inventory_id: string;
        per_page: number;
    };
}

const formatDate = (val?: string | null) => {
    if (!val) return '-';
    const d = new Date(val);
    if (Number.isNaN(d.getTime())) return val;
    return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

const emptyForm = () => ({
    data_inventory_id: '',
    jumlah_keluar: '1',
    tanggal_keluar: new Date().toISOString().slice(0, 10),
    lokasi_keluar: '',
    keterangan_keluar: '',
    foto_keluar_file: null as File | null,
    remove_foto: false,
});

export default function DataBarangKeluars({ records, inventories, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<BarangKeluarRow | null>(null);
    const [viewing, setViewing] = useState<BarangKeluarRow | null>(null);
    const [createAnother, setCreateAnother] = useState(false);

    const form = useForm(emptyForm());

    const selectedInventory = useMemo(() => {
        return inventories.find((i) => String(i.id) === String(form.data.data_inventory_id)) ?? null;
    }, [inventories, form.data.data_inventory_id]);

    const maxAllowedStock = useMemo(() => {
        if (!selectedInventory) return null;
        const base = Number(selectedInventory.jumlah_perangkat ?? 0);
        if (editing && String(editing.data_inventory_id) === String(selectedInventory.id)) {
            return base + Number(editing.jumlah_keluar ?? 0);
        }
        return base;
    }, [selectedInventory, editing]);

    const overStock =
        maxAllowedStock !== null && Number(form.data.jumlah_keluar || 0) > maxAllowedStock;

    const applyFilters = (overrides: Record<string, string | number>) => {
        router.get(
            '/data-barang-keluar',
            {
                search,
                data_inventory_id: filters.data_inventory_id,
                per_page: filters.per_page,
                ...overrides,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const resetFilters = () => {
        setSearch('');
        router.get('/data-barang-keluar', { per_page: filters.per_page }, { preserveState: true, replace: true });
    };

    const openCreate = () => {
        setEditing(null);
        form.setData(emptyForm());
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (row: BarangKeluarRow) => {
        setEditing(row);
        form.setData({
            data_inventory_id: String(row.data_inventory_id),
            jumlah_keluar: String(row.jumlah_keluar),
            tanggal_keluar: row.tanggal_keluar ? row.tanggal_keluar.slice(0, 10) : '',
            lokasi_keluar: row.lokasi_keluar || '',
            keterangan_keluar: row.keterangan_keluar || '',
            foto_keluar_file: null,
            remove_foto: false,
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submitForm = (e: FormEvent, keepOpen = false) => {
        e.preventDefault();
        if (overStock) return;
        setCreateAnother(keepOpen);
        if (editing) {
            form.post(`/data-barang-keluar/${editing.id}`, {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post('/data-barang-keluar', {
                forceFormData: true,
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

    const handleDelete = async (row: BarangKeluarRow) => {
        if (!(await confirmAction(`Hapus catatan barang keluar "${row.inventory?.nama_perangkat ?? 'Item'}"? Stok akan otomatis dikembalikan.`))) return;
        router.delete(`/data-barang-keluar/${row.id}`, { preserveScroll: true });
    };

    const handleBulkDelete = async () => {
        if (selectedIds.length === 0) return;
        if (!(await confirmAction(`Hapus ${selectedIds.length} data barang keluar? Stok akan otomatis dikembalikan.`))) return;
        router.post(
            '/data-barang-keluar/bulk-delete',
            { ids: selectedIds },
            { preserveScroll: true, onSuccess: () => setSelectedIds([]) }
        );
    };

    const hasActiveFilters = Boolean(filters.search || filters.data_inventory_id);
    const allChecked = records.data.length > 0 && records.data.every((r) => selectedIds.includes(r.id));

    return (
        <AppLayout title="Barang Keluar">
            <Head title="Daftar Barang Keluar" />

            <div className="space-y-4">
                <div className="arcade-card">
                    {/* Card Header */}
                    <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-[15px] font-semibold text-[#111827]">
                                Daftar Barang Keluar
                            </h2>
                            <p className="mt-0.5 text-xs text-[#70747d]">
                                Daftar perangkat yang keluar dari inventory. Pengeluaran otomatis mengurangi stok dan penghapusan mengembalikan stok.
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
                                Tambah Barang Keluar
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
                                    placeholder="Cari perangkat, lokasi tujuan, keterangan..."
                                    className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <button type="submit" className="arcade-btn-dark h-9 px-3.5 rounded-[10px] text-xs">
                                Cari
                            </button>
                        </form>

                        <div className="flex flex-wrap items-center gap-2">
                            <div className="w-[220px]">
                                <Select
                                    size="sm"
                                    align="right"
                                    value={filters.data_inventory_id}
                                    onChange={(v) => applyFilters({ data_inventory_id: v })}
                                    options={[
                                        { value: '', label: 'Semua Perangkat' },
                                        ...inventories.map((i) => ({
                                            value: String(i.id),
                                            label: `${i.nama_perangkat} (Sisa: ${i.jumlah_perangkat ?? 0})`,
                                        })),
                                    ]}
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
                                    <th className="px-3 py-3 text-center font-semibold">Jumlah Keluar</th>
                                    <th className="px-3 py-3 text-center font-semibold">Tanggal Keluar</th>
                                    <th className="px-3 py-3 text-center font-semibold">Lokasi Tujuan</th>
                                    <th className="px-3 py-3 text-center font-semibold">Keterangan</th>
                                    <th className="px-4 py-3 text-center font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e5e7eb]">
                                {records.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={7} className="px-4 py-12 text-center text-[#70747d]">
                                            Belum ada data barang keluar.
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
                                                {row.inventory?.nama_perangkat ?? '-'}
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                <span className="inline-flex rounded-full bg-[#2142e7]/10 text-[#2142e7] px-2.5 py-0.5 font-mono text-[11px] font-semibold">
                                                    {row.jumlah_keluar}
                                                </span>
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563] whitespace-nowrap">
                                                {formatDate(row.tanggal_keluar)}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563]">
                                                {row.lokasi_keluar || '-'}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563] max-w-[220px]">
                                                <span className="block mx-auto truncate">{row.keterangan_keluar || '-'}</span>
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
                title={editing ? 'Edit Barang Keluar' : 'Tambah Barang Keluar'}
                subtitle="Catat barang keluar dari inventory beserta lokasi tujuan dan foto"
                maxWidth="xl"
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
                                disabled={form.processing || overStock}
                                onClick={(e) => submitForm(e, true)}
                                className="arcade-btn-ghost h-9 px-4 text-xs disabled:opacity-50"
                            >
                                {form.processing && createAnother ? 'Menyimpan...' : 'Buat & Buat Lainnya'}
                            </button>
                        )}
                        <button
                            type="submit"
                            form="barang-keluar-form"
                            disabled={form.processing || overStock}
                            className="arcade-btn-primary h-9 px-4 text-xs disabled:opacity-50"
                        >
                            {form.processing && !createAnother
                                ? 'Menyimpan...'
                                : editing
                                ? 'Simpan Perubahan'
                                : 'Simpan Barang Keluar'}
                        </button>
                    </div>
                }
            >
                <form id="barang-keluar-form" onSubmit={(e) => submitForm(e, false)} className="space-y-4">
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-4">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <HardDrive className="h-4 w-4 text-[#2142e7]" />
                            <span>Form Input Barang Keluar</span>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div className="sm:col-span-2">
                                <label className="block text-xs font-medium text-[#374151] mb-1">Nama Perangkat *</label>
                                <Select
                                    value={form.data.data_inventory_id}
                                    onChange={(v) => form.setData('data_inventory_id', v)}
                                    placeholder="Pilih perangkat yang keluar dari inventory..."
                                    options={inventories.map((i) => ({
                                        value: String(i.id),
                                        label: `${i.nama_perangkat} (Sisa: ${i.jumlah_perangkat ?? 0})`,
                                    }))}
                                />
                                {form.errors.data_inventory_id && (
                                    <p className="mt-1 text-[11px] text-rose-600">{form.errors.data_inventory_id}</p>
                                )}
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">
                                    Jumlah yang Keluar *
                                    {maxAllowedStock !== null && (
                                        <span className="ml-1.5 text-[11px] font-normal text-[#70747d]">
                                            (Maks: {maxAllowedStock})
                                        </span>
                                    )}
                                </label>
                                <input
                                    type="number"
                                    min={1}
                                    required
                                    value={form.data.jumlah_keluar}
                                    onChange={(e) => form.setData('jumlah_keluar', e.target.value)}
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                                {overStock && (
                                    <p className="mt-1 text-[11px] text-rose-600 flex items-center gap-1">
                                        <AlertCircle className="h-3.5 w-3.5" />
                                        Stok tidak mencukupi (tersedia: {maxAllowedStock}).
                                    </p>
                                )}
                                {form.errors.jumlah_keluar && (
                                    <p className="mt-1 text-[11px] text-rose-600">{form.errors.jumlah_keluar}</p>
                                )}
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Tanggal Keluar *</label>
                                <input
                                    type="date"
                                    required
                                    value={form.data.tanggal_keluar}
                                    onChange={(e) => form.setData('tanggal_keluar', e.target.value)}
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Lokasi Tujuan</label>
                                <input
                                    type="text"
                                    value={form.data.lokasi_keluar}
                                    onChange={(e) => form.setData('lokasi_keluar', e.target.value)}
                                    placeholder="Masukkan lokasi tujuan perangkat"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Keterangan</label>
                                <input
                                    type="text"
                                    value={form.data.keterangan_keluar}
                                    onChange={(e) => form.setData('keterangan_keluar', e.target.value)}
                                    placeholder="Misal: Maintenance di Site A"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>

                            <div className="sm:col-span-2">
                                <label className="block text-xs font-medium text-[#374151] mb-1">Foto Perangkat Keluar</label>
                                <input
                                    type="file"
                                    accept="image/*"
                                    onChange={(e) =>
                                        form.setData('foto_keluar_file', e.target.files?.[0] ?? null)
                                    }
                                    className="w-full"
                                />
                                {editing?.foto_keluar && !form.data.remove_foto && (
                                    <div className="mt-2 flex items-center gap-3 rounded-lg border border-[#e5e7eb] bg-white p-2">
                                        <img
                                            src={`/storage/${editing.foto_keluar}`}
                                            alt="Foto Keluar"
                                            className="h-14 w-20 object-cover rounded"
                                        />
                                        <button
                                            type="button"
                                            onClick={() => form.setData('remove_foto', true)}
                                            className="text-xs font-semibold text-rose-600 hover:underline"
                                        >
                                            Hapus foto saat ini
                                        </button>
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>
                </form>
            </Modal>

            {/* View Detail Modal */}
            <Modal
                open={Boolean(viewing)}
                onClose={() => setViewing(null)}
                title={viewing?.inventory?.nama_perangkat ?? 'Detail Barang Keluar'}
                subtitle={viewing?.slug ? `Ref: ${viewing.slug}` : 'Catatan Pengeluaran Inventory'}
                headerBadge={
                    viewing ? (
                        <span className="inline-flex rounded-full bg-[#2142e7]/10 text-[#2142e7] px-2.5 py-1 font-mono text-[11px] font-semibold">
                            Keluar: {viewing.jumlah_keluar} unit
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
                                <div className="text-[11px] text-[#70747d]">Jumlah Keluar</div>
                                <div className="mt-1 font-mono text-base font-bold text-[#2142e7]">{viewing.jumlah_keluar}</div>
                            </div>
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3 text-center">
                                <div className="text-[11px] text-[#70747d]">Tanggal Keluar</div>
                                <div className="mt-1 text-xs font-semibold text-[#111827]">{formatDate(viewing.tanggal_keluar)}</div>
                            </div>
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3 text-center">
                                <div className="text-[11px] text-[#70747d]">Sisa Stok Saat Ini</div>
                                <div className="mt-1 font-mono text-base font-bold text-[#111827]">
                                    {viewing.inventory?.jumlah_perangkat ?? '-'}
                                </div>
                            </div>
                        </div>

                        <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                            <dl className="divide-y divide-[#e5e7eb] text-xs">
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Kategori</dt>
                                    <dd className="col-span-2 text-[#111827]">{viewing.inventory?.kategori_perangkat || '-'}</dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Lokasi Tujuan</dt>
                                    <dd className="col-span-2 text-[#111827]">{viewing.lokasi_keluar || '-'}</dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Keterangan</dt>
                                    <dd className="col-span-2 text-[#4b5563]">{viewing.keterangan_keluar || '-'}</dd>
                                </div>
                            </dl>
                        </div>

                        {viewing.foto_keluar && (
                            <div className="space-y-2">
                                <div className="text-xs font-semibold text-[#111827]">Foto Perangkat Keluar</div>
                                <a
                                    href={`/storage/${viewing.foto_keluar}`}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="block rounded-[12px] border border-[#e5e7eb] overflow-hidden"
                                >
                                    <img
                                        src={`/storage/${viewing.foto_keluar}`}
                                        alt="Foto Perangkat Keluar"
                                        className="max-h-64 w-full object-contain bg-[#f9fafb]"
                                    />
                                </a>
                            </div>
                        )}
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
