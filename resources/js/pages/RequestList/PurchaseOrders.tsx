import { Head, router, useForm } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import {
    Building2,
    Eye,
    FileSpreadsheet,
    FileText,
    Pencil,
    Plus,
    Search,
    Trash2,
    X,
} from '@/components/icons';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Modal from '@/components/Modal';
import Pagination from '@/components/Pagination';
import ResellerPicker from '@/components/ResellerPicker';
import Select from '@/components/Select';
import type { Paginated } from '@/types';

interface VendorOption {
    id: number;
    nama_vendor: string;
    alamat_vendor: string | null;
    payment_vendor: string | null;
    otc_vendor: string | null;
}

interface PurchaseOrderRow {
    id: number;
    nama_pelanggan: string;
    nama_vendor: string;
    alamat_vendor: string;
    jenis_po: string;
    alamat_lastmile: string;
    kapasitas_sebelumnya: string | null;
    kapasitas_po: string | null;
    payment_vendor: string | null;
    rfs_po: string | null;
    kontrak_po: string;
    monthly_po: string;
    otc_vendor: string;
    status_po: string | null;
    upload_kesanggupan: string[] | string | null;
    keterangan: string | null;
}

interface Props {
    records: Paginated<PurchaseOrderRow>;
    vendors: VendorOption[];
    filters: {
        search: string;
        nama_pelanggan: string;
        nama_vendor: string;
        status_po: string;
        per_page: number;
    };
    filterOptions: {
        customers: string[];
        vendors: string[];
    };
}

const STATUS_LABELS: Record<string, string> = {
    Sent: 'Terkirim',
    Pending: 'Menunggu',
    Rejected: 'Ditolak',
    Completed: 'Selesai',
    Canceled: 'Dibatalkan',
};

const statusBadgeClass = (status?: string | null) => {
    switch (status) {
        case 'Completed':
            return 'bg-emerald-50 text-emerald-700 border border-emerald-200';
        case 'Rejected':
        case 'Canceled':
            return 'bg-rose-50 text-rose-700 border border-rose-200';
        case 'Pending':
            return 'bg-amber-50 text-amber-700 border border-amber-200';
        case 'Sent':
            return 'bg-[#2142e7]/10 text-[#2142e7] border border-[#2142e7]/20';
        default:
            return 'bg-[#f3f4f6] text-[#4b5563] border border-[#e5e7eb]';
    }
};

const formatRp = (val?: string | number | null) => {
    const digits = String(val ?? '').replace(/\D/g, '');
    if (!digits) return '-';
    return 'Rp ' + Number(digits).toLocaleString('id-ID');
};

const formatDigits = (val?: string | number | null) => {
    const digits = String(val ?? '').replace(/\D/g, '');
    if (!digits) return '';
    return Number(digits).toLocaleString('id-ID');
};

const formatRfs = (val?: string | null) => {
    if (!val || val === 'ASAP') return 'ASAP';
    const d = new Date(val);
    if (Number.isNaN(d.getTime())) return val;
    return d.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' });
};

const emptyForm = () => ({
    nama_pelanggan: '',
    nama_vendor: '',
    alamat_vendor: '',
    jenis_po: 'PO Layanan Baru',
    alamat_lastmile: '',
    kapasitas_sebelumnya: '',
    kapasitas_po: '',
    payment_vendor: '',
    rfs_po: 'ASAP',
    kontrak_po: '',
    monthly_po: '',
    otc_vendor: '',
    status_po: 'Pending',
    upload_kesanggupan_file: null as File | null,
    keterangan: '',
});

export default function PurchaseOrders({ records, vendors, filters, filterOptions }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<PurchaseOrderRow | null>(null);
    const [viewing, setViewing] = useState<PurchaseOrderRow | null>(null);
    const [rfsMode, setRfsMode] = useState<'asap' | 'tanggal'>('asap');

    const form = useForm(emptyForm());

    const needsPrevCapacity = ['PO Upgrade', 'PO Downgrade', 'Upgrade', 'Downgrade'].includes(form.data.jenis_po);

    const handleVendorChange = (vendorName: string) => {
        const v = vendors.find((item) => item.nama_vendor === vendorName);
        form.setData((prev) => ({
            ...prev,
            nama_vendor: vendorName,
            alamat_vendor: v?.alamat_vendor ?? '',
            payment_vendor: v?.payment_vendor ?? '',
            otc_vendor: formatDigits(v?.otc_vendor),
        }));
    };

    const applyFilters = (overrides: Record<string, string | number>) => {
        router.get(
            '/purchase-orders',
            {
                search,
                nama_pelanggan: filters.nama_pelanggan,
                nama_vendor: filters.nama_vendor,
                status_po: filters.status_po,
                per_page: filters.per_page,
                ...overrides,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const resetFilters = () => {
        setSearch('');
        router.get('/purchase-orders', { per_page: filters.per_page }, { preserveState: true, replace: true });
    };

    const openCreate = () => {
        setEditing(null);
        setRfsMode('asap');
        form.setData(emptyForm());
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (row: PurchaseOrderRow) => {
        setEditing(row);
        const isDate = Boolean(row.rfs_po && row.rfs_po !== 'ASAP');
        setRfsMode(isDate ? 'tanggal' : 'asap');
        form.setData({
            nama_pelanggan: row.nama_pelanggan || '',
            nama_vendor: row.nama_vendor || '',
            alamat_vendor: row.alamat_vendor || '',
            jenis_po: row.jenis_po || 'PO Layanan Baru',
            alamat_lastmile: row.alamat_lastmile || '',
            kapasitas_sebelumnya: row.kapasitas_sebelumnya || '',
            kapasitas_po: row.kapasitas_po || '',
            payment_vendor: row.payment_vendor || '',
            rfs_po: row.rfs_po || 'ASAP',
            kontrak_po: row.kontrak_po || '',
            monthly_po: formatDigits(row.monthly_po),
            otc_vendor: formatDigits(row.otc_vendor),
            status_po: row.status_po || 'Pending',
            upload_kesanggupan_file: null,
            keterangan: row.keterangan || '',
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submitForm = (e: FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.post(`/purchase-orders/${editing.id}`, {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post('/purchase-orders', {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        }
    };

    const handleDelete = async (row: PurchaseOrderRow) => {
        if (!(await confirmAction(`Hapus Purchase Order "${row.nama_pelanggan} - ${row.nama_vendor}"?`))) return;
        router.delete(`/purchase-orders/${row.id}`, { preserveScroll: true });
    };

    const handleBulkDelete = async () => {
        if (selectedIds.length === 0) return;
        if (!(await confirmAction(`Hapus ${selectedIds.length} Purchase Order yang dipilih?`))) return;
        router.post(
            '/purchase-orders/bulk-delete',
            { ids: selectedIds },
            { preserveScroll: true, onSuccess: () => setSelectedIds([]) }
        );
    };

    const hasActiveFilters = Boolean(filters.search || filters.nama_pelanggan || filters.nama_vendor || filters.status_po);
    const allChecked = records.data.length > 0 && records.data.every((r) => selectedIds.includes(r.id));

    return (
        <AppLayout title="Purchase Order">
            <Head title="Manajemen Purchase Order" />

            <div className="space-y-4">
                <div className="arcade-card">
                    {/* Card Header */}
                    <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-[15px] font-semibold text-[#111827]">
                                Manajemen Purchase Order
                            </h2>
                            <p className="mt-0.5 text-xs text-[#70747d]">
                                Daftar seluruh dokumen pesanan pembelian (PO), pelacakan vendor, pengiriman lastmile, dan cetak PDF.
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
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
                            <button
                                type="button"
                                onClick={openCreate}
                                className="arcade-btn-primary h-9 px-3.5 inline-flex items-center gap-1.5 text-xs"
                            >
                                <Plus className="h-4 w-4" />
                                Tambah Purchase Order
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
                                    placeholder="Cari pelanggan, vendor, lastmile..."
                                    className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <button type="submit" className="arcade-btn-dark h-9 px-3.5 rounded-[10px] text-xs">
                                Cari
                            </button>
                        </form>

                        <div className="flex flex-wrap items-center gap-2">
                            <div className="w-[150px]">
                                <Select
                                    size="sm"
                                    value={filters.nama_pelanggan}
                                    onChange={(v) => applyFilters({ nama_pelanggan: v })}
                                    options={[
                                        { value: '', label: 'Semua Pelanggan' },
                                        ...filterOptions.customers.map((c) => ({ value: c, label: c })),
                                    ]}
                                />
                            </div>
                            <div className="w-[150px]">
                                <Select
                                    size="sm"
                                    value={filters.nama_vendor}
                                    onChange={(v) => applyFilters({ nama_vendor: v })}
                                    options={[
                                        { value: '', label: 'Semua Vendor' },
                                        ...filterOptions.vendors.map((v) => ({ value: v, label: v })),
                                    ]}
                                />
                            </div>
                            <div className="w-[130px]">
                                <Select
                                    size="sm"
                                    align="right"
                                    searchable={false}
                                    value={filters.status_po}
                                    onChange={(v) => applyFilters({ status_po: v })}
                                    options={[
                                        { value: '', label: 'Semua Status' },
                                        ...Object.entries(STATUS_LABELS).map(([value, label]) => ({ value, label })),
                                    ]}
                                />
                            </div>
                            {hasActiveFilters && (
                                <button
                                    type="button"
                                    onClick={resetFilters}
                                    className="arcade-btn-ghost h-9 px-3 rounded-[10px] text-xs text-rose-600 inline-flex items-center gap-1"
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
                                    <th className="px-3 py-3 text-center font-semibold">Nama Pelanggan</th>
                                    <th className="px-3 py-3 text-center font-semibold">Nama Vendor</th>
                                    <th className="px-3 py-3 text-center font-semibold">Alamat Lastmile</th>
                                    <th className="px-3 py-3 text-center font-semibold">Jenis PO</th>
                                    <th className="px-3 py-3 text-center font-semibold">RFS</th>
                                    <th className="px-3 py-3 text-center font-semibold">Status PO</th>
                                    <th className="px-4 py-3 text-center font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e5e7eb]">
                                {records.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={8} className="px-4 py-12 text-center text-[#70747d]">
                                            Belum ada data Purchase Order.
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
                                                {row.nama_pelanggan || '-'}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563]">
                                                {row.nama_vendor || '-'}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563] max-w-[220px]">
                                                <span className="block mx-auto truncate">{row.alamat_lastmile}</span>
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563]">
                                                {row.jenis_po}
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-[11px] text-[#374151]">
                                                {formatRfs(row.rfs_po)}
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                <span
                                                    className={`inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${statusBadgeClass(row.status_po)}`}
                                                >
                                                    {STATUS_LABELS[row.status_po ?? ''] ?? row.status_po ?? '-'}
                                                </span>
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
                                                    <a
                                                        href={`/print-purchase-order/${row.id}`}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        title="Cetak PDF PO"
                                                        className="rounded-lg px-2 py-1 text-[10px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 inline-flex items-center gap-1"
                                                    >
                                                        <FileText className="h-3 w-3" />
                                                        PDF
                                                    </a>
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
                title={editing ? 'Edit Purchase Order' : 'Tambah Purchase Order'}
                subtitle="Form input purchase order pelanggan dengan auto-fill detail vendor"
                maxWidth="2xl"
                footer={
                    <div className="flex items-center justify-end gap-2">
                        <button type="button" onClick={() => setModalOpen(false)} className="arcade-btn-ghost h-9 px-4 text-xs">
                            Batal
                        </button>
                        <button
                            type="submit"
                            form="po-form"
                            disabled={form.processing}
                            className="arcade-btn-primary h-9 px-4 text-xs"
                        >
                            {form.processing ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Simpan PO'}
                        </button>
                    </div>
                }
            >
                <form id="po-form" onSubmit={submitForm} className="space-y-4">
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3.5">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <Building2 className="h-4 w-4 text-[#2142e7]" />
                            <span>Pelanggan &amp; Vendor</span>
                        </div>
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Nama Pelanggan *</label>
                                <ResellerPicker
                                    value={form.data.nama_pelanggan}
                                    onChange={(v) => form.setData('nama_pelanggan', v)}
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Nama Vendor *</label>
                                <Select
                                    value={form.data.nama_vendor}
                                    onChange={handleVendorChange}
                                    placeholder="Pilih vendor..."
                                    options={vendors.map((v) => ({ value: v.nama_vendor, label: v.nama_vendor }))}
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Alamat Vendor (Auto) *</label>
                                <input
                                    type="text"
                                    required
                                    readOnly
                                    value={form.data.alamat_vendor}
                                    placeholder="Otomatis terisi dari vendor"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-[#f3f4f6] px-3 text-xs text-[#4b5563]"
                                />
                            </div>
                        </div>
                    </div>

                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3.5">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <FileSpreadsheet className="h-4 w-4 text-[#2142e7]" />
                            <span>Detail Layanan, Biaya &amp; Dokumen</span>
                        </div>
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Jenis Purchase Order *</label>
                                <Select
                                    searchable={false}
                                    value={form.data.jenis_po}
                                    onChange={(v) =>
                                        form.setData((prev) => ({
                                            ...prev,
                                            jenis_po: v,
                                            kapasitas_sebelumnya: v === 'PO Layanan Baru' ? '' : prev.kapasitas_sebelumnya,
                                        }))
                                    }
                                    options={[
                                        { value: 'PO Layanan Baru', label: 'PO Layanan Baru' },
                                        { value: 'PO Upgrade', label: 'PO Upgrade' },
                                        { value: 'PO Downgrade', label: 'PO Downgrade' },
                                    ]}
                                />
                            </div>
                            <div className="md:col-span-2">
                                <label className="block text-xs font-medium text-[#374151] mb-1">Alamat Lastmile Reseller *</label>
                                <input
                                    type="text"
                                    required
                                    value={form.data.alamat_lastmile}
                                    onChange={(e) => form.setData('alamat_lastmile', e.target.value)}
                                    placeholder="Masukkan alamat lastmile"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>

                            {needsPrevCapacity && (
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Kapasitas Sebelumnya *</label>
                                    <input
                                        type="text"
                                        required
                                        value={form.data.kapasitas_sebelumnya}
                                        onChange={(e) => form.setData('kapasitas_sebelumnya', e.target.value)}
                                        placeholder="Contoh: 100 Mbps"
                                        className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                    />
                                </div>
                            )}

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">
                                    {needsPrevCapacity ? 'Kapasitas Baru' : 'Kapasitas PO'}
                                </label>
                                <input
                                    type="text"
                                    value={form.data.kapasitas_po}
                                    onChange={(e) => form.setData('kapasitas_po', e.target.value)}
                                    placeholder="Contoh: 1 Gbps"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Payment Vendor (Auto)</label>
                                <input
                                    type="text"
                                    readOnly
                                    value={form.data.payment_vendor}
                                    placeholder="Otomatis dari vendor"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-[#f3f4f6] px-3 text-xs text-[#4b5563]"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">RFS</label>
                                <div className="grid grid-cols-2 gap-1 rounded-[10px] bg-[#f3f4f6] p-1">
                                    {(['asap', 'tanggal'] as const).map((m) => (
                                        <button
                                            key={m}
                                            type="button"
                                            onClick={() => {
                                                setRfsMode(m);
                                                form.setData('rfs_po', m === 'asap' ? 'ASAP' : new Date().toISOString().slice(0, 10));
                                            }}
                                            className={`h-8 rounded-[8px] text-[11px] font-semibold transition-all ${
                                                rfsMode === m ? 'bg-white text-[#111827] shadow-xs' : 'text-[#4b5563]'
                                            }`}
                                        >
                                            {m === 'asap' ? 'ASAP' : 'Tanggal'}
                                        </button>
                                    ))}
                                </div>
                            </div>

                            {rfsMode === 'tanggal' && (
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Tanggal RFS</label>
                                    <input
                                        type="date"
                                        value={form.data.rfs_po === 'ASAP' ? '' : form.data.rfs_po}
                                        onChange={(e) => form.setData('rfs_po', e.target.value || 'ASAP')}
                                        className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                    />
                                </div>
                            )}

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Kontrak PO (Bulan) *</label>
                                <input
                                    type="text"
                                    required
                                    value={form.data.kontrak_po}
                                    onChange={(e) => form.setData('kontrak_po', e.target.value)}
                                    placeholder="Contoh: 12"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Biaya Bulanan (Rp) *</label>
                                <input
                                    type="text"
                                    required
                                    value={form.data.monthly_po}
                                    onChange={(e) => form.setData('monthly_po', formatDigits(e.target.value))}
                                    placeholder="Contoh: 5.000.000"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 font-mono text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">OTC Vendor (Rp) *</label>
                                <input
                                    type="text"
                                    required
                                    value={form.data.otc_vendor}
                                    onChange={(e) => form.setData('otc_vendor', formatDigits(e.target.value))}
                                    placeholder="Contoh: 2.500.000"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 font-mono text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Status PO</label>
                                <Select
                                    searchable={false}
                                    value={form.data.status_po}
                                    onChange={(v) => form.setData('status_po', v)}
                                    options={Object.entries(STATUS_LABELS).map(([value, label]) => ({ value, label }))}
                                />
                            </div>

                            <div className="md:col-span-2">
                                <label className="block text-xs font-medium text-[#374151] mb-1">
                                    Upload Surat Kesanggupan {!editing && '*'}
                                </label>
                                <input
                                    type="file"
                                    required={!editing}
                                    onChange={(e) => form.setData('upload_kesanggupan_file', e.target.files?.[0] ?? null)}
                                    className="w-full"
                                />
                                {form.errors.upload_kesanggupan_file && (
                                    <p className="mt-1 text-[11px] text-rose-600">{form.errors.upload_kesanggupan_file}</p>
                                )}
                            </div>

                            <div className="md:col-span-3">
                                <label className="block text-xs font-medium text-[#374151] mb-1">Keterangan</label>
                                <input
                                    type="text"
                                    value={form.data.keterangan}
                                    onChange={(e) => form.setData('keterangan', e.target.value)}
                                    placeholder="Masukkan keterangan tambahan"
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
                title={viewing?.nama_pelanggan ?? 'Detail Purchase Order'}
                subtitle={viewing ? `${viewing.nama_vendor} · ${viewing.jenis_po}` : ''}
                headerBadge={
                    viewing?.status_po ? (
                        <span className={`inline-flex rounded-full px-2.5 py-1 text-[11px] font-semibold ${statusBadgeClass(viewing.status_po)}`}>
                            {STATUS_LABELS[viewing.status_po] ?? viewing.status_po}
                        </span>
                    ) : undefined
                }
                maxWidth="xl"
                footer={
                    viewing && (
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <a
                                href={`/print-purchase-order/${viewing.id}`}
                                target="_blank"
                                rel="noreferrer"
                                className="arcade-btn-ghost h-9 px-3.5 text-xs inline-flex items-center gap-1.5 text-emerald-700"
                            >
                                <FileText className="h-3.5 w-3.5" />
                                Cetak PDF PO
                            </a>
                            <div className="flex items-center gap-2">
                                <button
                                    type="button"
                                    onClick={() => {
                                        const t = viewing;
                                        setViewing(null);
                                        openEdit(t);
                                    }}
                                    className="arcade-btn-primary h-9 px-4 text-xs"
                                >
                                    Edit
                                </button>
                                <button type="button" onClick={() => setViewing(null)} className="arcade-btn-ghost h-9 px-4 text-xs">
                                    Tutup
                                </button>
                            </div>
                        </div>
                    )
                }
            >
                {viewing && (
                    <div className="space-y-4">
                        <div className="grid grid-cols-3 gap-2.5">
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3">
                                <div className="text-[11px] text-[#70747d]">Biaya Bulanan</div>
                                <div className="mt-1 font-mono text-xs font-bold text-[#111827]">{formatRp(viewing.monthly_po)}</div>
                            </div>
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3">
                                <div className="text-[11px] text-[#70747d]">OTC Vendor</div>
                                <div className="mt-1 font-mono text-xs font-bold text-[#111827]">{formatRp(viewing.otc_vendor)}</div>
                            </div>
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3">
                                <div className="text-[11px] text-[#70747d]">RFS / Kontrak</div>
                                <div className="mt-1 text-xs font-bold text-[#111827]">
                                    {formatRfs(viewing.rfs_po)} · {viewing.kontrak_po} bln
                                </div>
                            </div>
                        </div>

                        <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                            <dl className="divide-y divide-[#e5e7eb] text-xs">
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Alamat Lastmile</dt>
                                    <dd className="col-span-2 text-[#111827]">{viewing.alamat_lastmile}</dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Kapasitas</dt>
                                    <dd className="col-span-2 text-[#111827]">
                                        {viewing.kapasitas_sebelumnya ? `${viewing.kapasitas_sebelumnya} → ` : ''}
                                        {viewing.kapasitas_po || '-'}
                                    </dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Payment Vendor</dt>
                                    <dd className="col-span-2 text-[#111827]">{viewing.payment_vendor || '-'}</dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Keterangan</dt>
                                    <dd className="col-span-2 text-[#4b5563]">{viewing.keterangan || '-'}</dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
