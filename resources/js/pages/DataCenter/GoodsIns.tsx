import { Head, router, useForm } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import {
    ChevronDown,
    Eye,
    FileText,
    HardDrive,
    Pencil,
    Plus,
    Search,
    Server,
    Trash2,
    X,
} from '@/components/icons';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Modal from '@/components/Modal';
import MultiSelect from '@/components/MultiSelect';
import Pagination from '@/components/Pagination';
import ResellerPicker from '@/components/ResellerPicker';
import Select from '@/components/Select';
import type { Paginated } from '@/types';

interface GoodsInDeviceItem {
    vendor_perangkat: string;
    jenis_perangkat: string;
    tipe_perangkat: string;
    sn_perangkat: string;
    jumlah: number;
}

interface GoodsInRow {
    id: number;
    nama_pelanggan: string;
    vendor_perangkat: string;
    jenis_perangkat: string;
    tipe_perangkat: string;
    sn_perangkat: string;
    items?: GoodsInDeviceItem[] | null;
    tanggal_perangkat: string;
    dc_perangkat: string;
    rack_perangkat: string[] | null;
    sfp_perangkat: string;
    pc_perangkat: string;
    owner_perangkat: string;
    status_perangkat: string;
    deskripsi_perangkat: string | null;
    created_at?: string;
}

interface Props {
    records: Paginated<GoodsInRow>;
    filters: {
        search: string;
        nama_pelanggan: string;
        jenis_perangkat: string;
        rack_perangkat: string;
        vendor_perangkat: string;
        status_perangkat: string;
        per_page: number;
    };
    filterOptions: {
        customers: string[];
        types: string[];
        racks: string[];
        vendors: string[];
    };
}

const RACKS_BY_DC: Record<string, string[]> = {
    'IDC-3D': [
        'AU-126', 'AU-7167', 'AU-7168', 'SP-7153', 'SU-7350', 'SU-7351', 'SU-7352',
        'SP-7145', 'WI-142', 'WI-105', 'MMR GMDP IDC3D', 'MMR GMDP IDC#7',
        'MMR GMIS IDC3D', 'MMR GMIS IDC#7',
    ],
    'Cyber APJII': ['Rack E7', 'Rack C3', 'Rack Datakom L2'],
    Equinix: ['SG1', 'SG3'],
};

const DC_OPTIONS = ['IDC-3D', 'Cyber APJII', 'Equinix'];
const JENIS_OPTIONS = [
    { value: 'Router', label: 'Router' },
    { value: 'Switch', label: 'Switch' },
    { value: 'Server', label: 'Server' },
];
const OWNER_OPTIONS = [
    { value: 'Pelanggan', label: 'Pelanggan' },
    { value: 'GMDP', label: 'GMDP' },
];
const STATUS_OPTIONS = [
    { value: 'Pending', label: 'Pending' },
    { value: 'Disetujui', label: 'Disetujui' },
    { value: 'Selesai', label: 'Selesai' },
    { value: 'Dismantle', label: 'Dismantle' },
];

const emptyDevice = (): GoodsInDeviceItem => ({
    vendor_perangkat: '',
    jenis_perangkat: 'Router',
    tipe_perangkat: '',
    sn_perangkat: '',
    jumlah: 1,
});

const emptyForm = () => ({
    nama_pelanggan: '',
    items: [emptyDevice()] as GoodsInDeviceItem[],
    tanggal_perangkat: new Date().toISOString().slice(0, 10),
    dc_perangkat: 'IDC-3D',
    rack_perangkat: [] as string[],
    sfp_perangkat: 'Pelanggan',
    pc_perangkat: 'Pelanggan',
    owner_perangkat: 'Pelanggan',
    status_perangkat: 'Pending',
    deskripsi_perangkat: '',
});

const resolveRowItems = (row: GoodsInRow): GoodsInDeviceItem[] => {
    if (Array.isArray(row.items) && row.items.length > 0) {
        return row.items.map((it) => ({
            vendor_perangkat: it.vendor_perangkat || '',
            jenis_perangkat: it.jenis_perangkat || 'Router',
            tipe_perangkat: it.tipe_perangkat || '',
            sn_perangkat: it.sn_perangkat || '',
            jumlah: Number(it.jumlah) || 1,
        }));
    }
    return [
        {
            vendor_perangkat: row.vendor_perangkat || '',
            jenis_perangkat: row.jenis_perangkat || 'Router',
            tipe_perangkat: row.tipe_perangkat || '',
            sn_perangkat: row.sn_perangkat || '',
            jumlah: 1,
        },
    ];
};

const statusBadgeClass = (status: string) => {
    switch (status) {
        case 'Disetujui':
            return 'bg-emerald-50 text-emerald-700 border border-emerald-200';
        case 'Selesai':
            return 'bg-rose-50 text-rose-700 border border-rose-200';
        case 'Pending':
            return 'bg-amber-50 text-amber-700 border border-amber-200';
        default:
            return 'bg-[#f3f4f6] text-[#4b5563] border border-[#e5e7eb]';
    }
};

const statusDotClass = (status: string) => {
    switch (status) {
        case 'Disetujui':
            return 'bg-emerald-500';
        case 'Selesai':
            return 'bg-rose-500';
        case 'Pending':
            return 'bg-amber-500';
        default:
            return 'bg-[#70747d]';
    }
};

export default function GoodsIns({ records, filters, filterOptions }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [showFilters, setShowFilters] = useState(
        Boolean(filters.nama_pelanggan || filters.jenis_perangkat || filters.rack_perangkat || filters.vendor_perangkat || filters.status_perangkat)
    );
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<GoodsInRow | null>(null);
    const [viewing, setViewing] = useState<GoodsInRow | null>(null);
    const [createAnother, setCreateAnother] = useState(false);

    const form = useForm(emptyForm());

    const activeFilterCount = [
        filters.nama_pelanggan,
        filters.jenis_perangkat,
        filters.rack_perangkat,
        filters.vendor_perangkat,
        filters.status_perangkat,
    ].filter(Boolean).length;

    const applyFilters = (overrides: Record<string, string | number>) => {
        router.get(
            '/goods-in',
            {
                search,
                nama_pelanggan: filters.nama_pelanggan,
                jenis_perangkat: filters.jenis_perangkat,
                rack_perangkat: filters.rack_perangkat,
                vendor_perangkat: filters.vendor_perangkat,
                status_perangkat: filters.status_perangkat,
                per_page: filters.per_page,
                ...overrides,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const resetFilters = () => {
        setSearch('');
        router.get('/goods-in', { per_page: filters.per_page }, { preserveState: true, replace: true });
    };

    const openCreate = () => {
        setEditing(null);
        form.setData(emptyForm());
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (row: GoodsInRow) => {
        setEditing(row);
        form.setData({
            nama_pelanggan: row.nama_pelanggan || '',
            items: resolveRowItems(row),
            tanggal_perangkat: row.tanggal_perangkat ? row.tanggal_perangkat.slice(0, 10) : '',
            dc_perangkat: row.dc_perangkat || 'IDC-3D',
            rack_perangkat: Array.isArray(row.rack_perangkat) ? row.rack_perangkat : [],
            sfp_perangkat: row.sfp_perangkat || 'Pelanggan',
            pc_perangkat: row.pc_perangkat || 'Pelanggan',
            owner_perangkat: row.owner_perangkat || 'Pelanggan',
            status_perangkat: row.status_perangkat || 'Pending',
            deskripsi_perangkat: row.deskripsi_perangkat || '',
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submitForm = (e: FormEvent, keepOpen = false) => {
        e.preventDefault();
        setCreateAnother(keepOpen);
        if (editing) {
            form.put(`/goods-in/${editing.id}`, {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post('/goods-in', {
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

    const handleDelete = async (row: GoodsInRow) => {
        if (!(await confirmAction(`Hapus Goods In "${row.nama_pelanggan} (${row.sn_perangkat})"?`))) return;
        router.delete(`/goods-in/${row.id}`, { preserveScroll: true });
    };

    const handleBulkDelete = async () => {
        if (selectedIds.length === 0) return;
        if (!(await confirmAction(`Hapus ${selectedIds.length} data Goods In yang dipilih?`))) return;
        router.post(
            '/goods-in/bulk-delete',
            { ids: selectedIds },
            { preserveScroll: true, onSuccess: () => setSelectedIds([]) }
        );
    };

    const allChecked = records.data.length > 0 && records.data.every((r) => selectedIds.includes(r.id));
    const toggleAll = () => {
        setSelectedIds(allChecked ? [] : records.data.map((r) => r.id));
    };

    return (
        <AppLayout title="Goods In">
            <Head title="Goods In" />

            <div className="space-y-4">
                <div className="arcade-card">
                    {/* Card Header */}
                    <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-[15px] font-semibold text-[#111827]">
                                Form Surat Masuk Barang
                            </h2>
                            <p className="mt-0.5 text-xs text-[#70747d]">
                                Daftar Surat Masuk Barang (Goods In) di Rack Data Center GMDP.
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
                                Tambah Surat Masuk Barang
                            </button>
                        </div>
                    </div>

                    {/* Search & Filter Toolbar */}
                    <div className="px-5 py-3.5 bg-[#f9fafb]/60 border-b border-[#e5e7eb] space-y-3">
                        <div className="flex flex-wrap items-center justify-between gap-2.5">
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    applyFilters({ search });
                                }}
                                className="flex items-center gap-2 flex-1 min-w-[240px] max-w-md"
                            >
                                <div className="relative flex-1">
                                    <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-[#70747d]" />
                                    <input
                                        type="text"
                                        value={search}
                                        onChange={(e) => setSearch(e.target.value)}
                                        placeholder="Cari pelanggan, vendor, tipe, SN..."
                                        className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                    />
                                </div>
                                <button type="submit" className="arcade-btn-dark h-9 px-3.5 rounded-[10px] text-xs">
                                    Cari
                                </button>
                            </form>

                            <div className="flex flex-wrap items-center gap-2">
                                <button
                                    type="button"
                                    onClick={() => setShowFilters((v) => !v)}
                                    className="arcade-btn-ghost h-9 px-3 rounded-[10px] inline-flex items-center gap-1.5 text-xs"
                                >
                                    <span>Filter Lanjutan</span>
                                    {activeFilterCount > 0 && (
                                        <span className="inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-[#2142e7] px-1 text-[10px] font-bold text-white">
                                            {activeFilterCount}
                                        </span>
                                    )}
                                    <ChevronDown className={`h-3.5 w-3.5 transition-transform ${showFilters ? 'rotate-180' : ''}`} />
                                </button>
                                {(activeFilterCount > 0 || filters.search) && (
                                    <button
                                        type="button"
                                        onClick={resetFilters}
                                        className="arcade-btn-ghost h-9 px-3 rounded-[10px] inline-flex items-center gap-1 text-xs text-rose-600"
                                    >
                                        <X className="h-3.5 w-3.5" />
                                        Reset
                                    </button>
                                )}
                                <div className="w-[105px]">
                                    <Select
                                        size="sm"
                                        align="right"
                                        searchable={false}
                                        value={String(filters.per_page)}
                                        onChange={(v) => applyFilters({ per_page: Number(v) })}
                                        options={[
                                            { value: '10', label: '10 / hal' },
                                            { value: '25', label: '25 / hal' },
                                            { value: '50', label: '50 / hal' },
                                            { value: '200', label: '200 / hal' },
                                        ]}
                                    />
                                </div>
                            </div>
                        </div>

                        {showFilters && (
                            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 pt-2 border-t border-[#e5e7eb]">
                                <div>
                                    <label className="block text-[11px] font-medium text-[#70747d] mb-1">Nama Pelanggan</label>
                                    <Select
                                        size="sm"
                                        value={filters.nama_pelanggan}
                                        onChange={(v) => applyFilters({ nama_pelanggan: v })}
                                        placeholder="Semua Pelanggan"
                                        options={[
                                            { value: '', label: 'Semua Pelanggan' },
                                            ...filterOptions.customers.map((c) => ({ value: c, label: c })),
                                        ]}
                                    />
                                </div>
                                <div>
                                    <label className="block text-[11px] font-medium text-[#70747d] mb-1">Jenis Perangkat</label>
                                    <Select
                                        size="sm"
                                        searchable={false}
                                        value={filters.jenis_perangkat}
                                        onChange={(v) => applyFilters({ jenis_perangkat: v })}
                                        placeholder="Semua Jenis"
                                        options={[
                                            { value: '', label: 'Semua Jenis' },
                                            ...filterOptions.types.map((t) => ({ value: t, label: t })),
                                        ]}
                                    />
                                </div>
                                <div>
                                    <label className="block text-[11px] font-medium text-[#70747d] mb-1">Rack Perangkat</label>
                                    <Select
                                        size="sm"
                                        value={filters.rack_perangkat}
                                        onChange={(v) => applyFilters({ rack_perangkat: v })}
                                        placeholder="Semua Rack"
                                        options={[
                                            { value: '', label: 'Semua Rack' },
                                            ...filterOptions.racks.map((r) => ({ value: r, label: r })),
                                        ]}
                                    />
                                </div>
                                <div>
                                    <label className="block text-[11px] font-medium text-[#70747d] mb-1">Vendor</label>
                                    <Select
                                        size="sm"
                                        value={filters.vendor_perangkat}
                                        onChange={(v) => applyFilters({ vendor_perangkat: v })}
                                        placeholder="Semua Vendor"
                                        options={[
                                            { value: '', label: 'Semua Vendor' },
                                            ...filterOptions.vendors.map((v) => ({ value: v, label: v })),
                                        ]}
                                    />
                                </div>
                                <div>
                                    <label className="block text-[11px] font-medium text-[#70747d] mb-1">Status</label>
                                    <Select
                                        size="sm"
                                        align="right"
                                        searchable={false}
                                        value={filters.status_perangkat}
                                        onChange={(v) => applyFilters({ status_perangkat: v })}
                                        placeholder="Semua Status"
                                        options={[{ value: '', label: 'Semua Status' }, ...STATUS_OPTIONS]}
                                    />
                                </div>
                            </div>
                        )}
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
                                            onChange={toggleAll}
                                            className="rounded border-[#d9dadc] text-[#2142e7]"
                                        />
                                    </th>
                                    <th className="px-3 py-3 text-center font-semibold">Nama Pelanggan</th>
                                    <th className="px-3 py-3 text-center font-semibold">Vendor</th>
                                    <th className="px-3 py-3 text-center font-semibold">Jenis</th>
                                    <th className="px-3 py-3 text-center font-semibold">Tipe</th>
                                    <th className="px-3 py-3 text-center font-semibold">Serial Number</th>
                                    <th className="px-3 py-3 text-center font-semibold">Data Center</th>
                                    <th className="px-3 py-3 text-center font-semibold">Rack</th>
                                    <th className="px-3 py-3 text-center font-semibold">Tanggal Masuk</th>
                                    <th className="px-3 py-3 text-center font-semibold">Status</th>
                                    <th className="px-4 py-3 text-center font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e5e7eb]">
                                {records.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={11} className="px-4 py-12 text-center text-[#70747d]">
                                            Belum ada data Goods In.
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
                                                {row.nama_pelanggan}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563]">
                                                {row.vendor_perangkat}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563]">
                                                {row.jenis_perangkat}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563] max-w-[180px]">
                                                <span className="block mx-auto truncate">{row.tipe_perangkat}</span>
                                                {Array.isArray(row.items) && row.items.length > 1 && (
                                                    <span className="mt-0.5 inline-flex rounded-full bg-[#2142e7]/10 text-[#2142e7] px-2 py-0.5 text-[10px] font-semibold">
                                                        +{row.items.length - 1} perangkat lainnya
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-[11px] text-[#374151]">
                                                {row.sn_perangkat}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563]">
                                                {row.dc_perangkat}
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                <div className="flex flex-wrap justify-center gap-1">
                                                    {(row.rack_perangkat ?? []).map((r) => (
                                                        <span
                                                            key={r}
                                                            className="inline-flex rounded-md bg-[#f3f4f6] px-1.5 py-0.5 text-[10px] font-medium text-[#374151]"
                                                        >
                                                            {r}
                                                        </span>
                                                    ))}
                                                </div>
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563] whitespace-nowrap">
                                                {row.tanggal_perangkat}
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                <span
                                                    className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${statusBadgeClass(row.status_perangkat)}`}
                                                >
                                                    <span className={`h-1.5 w-1.5 rounded-full ${statusDotClass(row.status_perangkat)}`} />
                                                    {row.status_perangkat}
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
                                                        href={`/print-goods-in-gmdp/${row.id}`}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        title="Cetak PDF GMDP"
                                                        className="rounded-lg px-1.5 py-1 text-[10px] font-semibold text-[#2142e7] hover:bg-[#2142e7]/10 inline-flex items-center gap-0.5"
                                                    >
                                                        <FileText className="h-3.5 w-3.5" />
                                                        GMDP
                                                    </a>
                                                    <a
                                                        href={`/print-goods-in-gmis/${row.id}`}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        title="Cetak PDF GMIS"
                                                        className="rounded-lg px-1.5 py-1 text-[10px] font-semibold text-[#4b5563] hover:bg-[#f3f4f6]"
                                                    >
                                                        GMIS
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
                title={editing ? 'Edit Surat Masuk Barang' : 'Tambah Surat Masuk Barang'}
                subtitle="Form Permohonan Goods In di Data Center GMDP"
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
                            form="goods-in-form"
                            disabled={form.processing}
                            className="arcade-btn-primary h-9 px-4 text-xs"
                        >
                            {form.processing && !createAnother
                                ? 'Menyimpan...'
                                : editing
                                ? 'Simpan Perubahan'
                                : 'Buat Goods In'}
                        </button>
                    </div>
                }
            >
                <form id="goods-in-form" onSubmit={(e) => submitForm(e, false)} className="space-y-4">
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-4">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <Server className="h-4 w-4 text-[#2142e7]" />
                            <span>Pelanggan, Tanggal &amp; Lokasi Rack</span>
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                            <div className="md:col-span-2">
                                <label className="block text-xs font-medium text-[#374151] mb-1">Nama Pelanggan *</label>
                                <ResellerPicker
                                    value={form.data.nama_pelanggan}
                                    onChange={(v) => form.setData('nama_pelanggan', v)}
                                />
                                {form.errors.nama_pelanggan && (
                                    <p className="mt-1 text-[11px] text-rose-600">{form.errors.nama_pelanggan}</p>
                                )}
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
                                <label className="block text-xs font-medium text-[#374151] mb-1">Data Center *</label>
                                <div className="grid grid-cols-3 gap-1 rounded-[10px] bg-[#f3f4f6] p-1">
                                    {DC_OPTIONS.map((dc) => (
                                        <button
                                            key={dc}
                                            type="button"
                                            onClick={() => {
                                                form.setData((prev) => ({
                                                    ...prev,
                                                    dc_perangkat: dc,
                                                    rack_perangkat: [],
                                                }));
                                            }}
                                            className={`h-8 rounded-[8px] text-[11px] font-semibold transition-all ${
                                                form.data.dc_perangkat === dc
                                                    ? 'bg-white text-[#111827] shadow-xs'
                                                    : 'text-[#4b5563] hover:text-[#111827]'
                                            }`}
                                        >
                                            {dc}
                                        </button>
                                    ))}
                                </div>
                            </div>

                            <div className="md:col-span-2">
                                <label className="block text-xs font-medium text-[#374151] mb-1">Nama Rack *</label>
                                <MultiSelect
                                    values={form.data.rack_perangkat}
                                    onChange={(vals) => form.setData('rack_perangkat', vals)}
                                    options={RACKS_BY_DC[form.data.dc_perangkat] ?? []}
                                    placeholder="Pilih satu atau lebih rack..."
                                />
                                {form.errors.rack_perangkat && (
                                    <p className="mt-1 text-[11px] text-rose-600">{form.errors.rack_perangkat}</p>
                                )}
                            </div>
                        </div>
                    </div>

                    {/* Daftar Perangkat Repeater */}
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                                <Server className="h-4 w-4 text-[#2142e7]" />
                                <span>Daftar Perangkat Masuk ({form.data.items.length} item)</span>
                            </div>
                            <button
                                type="button"
                                onClick={() => form.setData('items', [...form.data.items, emptyDevice()])}
                                className="arcade-btn-ghost h-8 px-2.5 text-[11px] inline-flex items-center gap-1"
                            >
                                <Plus className="h-3.5 w-3.5" />
                                Tambah Perangkat
                            </button>
                        </div>

                        <div className="space-y-3">
                            {form.data.items.map((item, idx) => (
                                <div key={idx} className="rounded-[12px] border border-[#e5e7eb] bg-white p-3 space-y-2.5">
                                    <div className="flex items-center justify-between">
                                        <span className="text-[11px] font-semibold text-[#70747d]">
                                            Perangkat #{idx + 1}
                                        </span>
                                        {form.data.items.length > 1 && (
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    form.setData(
                                                        'items',
                                                        form.data.items.filter((_, i) => i !== idx)
                                                    )
                                                }
                                                className="inline-flex items-center gap-1 text-[11px] font-semibold text-rose-600 hover:underline"
                                            >
                                                <Trash2 className="h-3 w-3" />
                                                Hapus
                                            </button>
                                        )}
                                    </div>

                                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5">
                                        <div className="lg:col-span-3">
                                            <label className="block text-[11px] font-medium text-[#374151] mb-1">Vendor *</label>
                                            <input
                                                type="text"
                                                required
                                                value={item.vendor_perangkat}
                                                onChange={(e) => {
                                                    const copy = [...form.data.items];
                                                    copy[idx] = { ...copy[idx], vendor_perangkat: e.target.value };
                                                    form.setData('items', copy);
                                                }}
                                                placeholder="Juniper, Mikrotik..."
                                                className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                            />
                                        </div>

                                        <div className="lg:col-span-2">
                                            <label className="block text-[11px] font-medium text-[#374151] mb-1">Jenis *</label>
                                            <Select
                                                size="sm"
                                                searchable={false}
                                                value={item.jenis_perangkat}
                                                onChange={(v) => {
                                                    const copy = [...form.data.items];
                                                    copy[idx] = { ...copy[idx], jenis_perangkat: v };
                                                    form.setData('items', copy);
                                                }}
                                                options={JENIS_OPTIONS}
                                            />
                                        </div>

                                        <div className="lg:col-span-3">
                                            <label className="block text-[11px] font-medium text-[#374151] mb-1">Tipe / Seri *</label>
                                            <input
                                                type="text"
                                                required
                                                value={item.tipe_perangkat}
                                                onChange={(e) => {
                                                    const copy = [...form.data.items];
                                                    copy[idx] = { ...copy[idx], tipe_perangkat: e.target.value };
                                                    form.setData('items', copy);
                                                }}
                                                placeholder="Model / seri"
                                                className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                            />
                                        </div>

                                        <div className="lg:col-span-3">
                                            <label className="block text-[11px] font-medium text-[#374151] mb-1">Serial Number *</label>
                                            <input
                                                type="text"
                                                required
                                                value={item.sn_perangkat}
                                                onChange={(e) => {
                                                    const copy = [...form.data.items];
                                                    copy[idx] = { ...copy[idx], sn_perangkat: e.target.value };
                                                    form.setData('items', copy);
                                                }}
                                                placeholder="SN perangkat"
                                                className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white px-3 font-mono text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                            />
                                        </div>

                                        <div className="lg:col-span-1">
                                            <label className="block text-[11px] font-medium text-[#374151] mb-1">Qty *</label>
                                            <input
                                                type="number"
                                                min={1}
                                                required
                                                value={item.jumlah}
                                                onChange={(e) => {
                                                    const copy = [...form.data.items];
                                                    copy[idx] = { ...copy[idx], jumlah: Math.max(1, Number(e.target.value) || 1) };
                                                    form.setData('items', copy);
                                                }}
                                                className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white px-2 text-center font-mono text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                            />
                                        </div>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-4">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <HardDrive className="h-4 w-4 text-[#2142e7]" />
                            <span>Kepemilikan, Status & Deskripsi</span>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3.5">
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Kepemilikan SFP *</label>
                                <Select
                                    searchable={false}
                                    value={form.data.sfp_perangkat}
                                    onChange={(v) => form.setData('sfp_perangkat', v)}
                                    options={OWNER_OPTIONS}
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Kepemilikan Patch Core *</label>
                                <Select
                                    searchable={false}
                                    value={form.data.pc_perangkat}
                                    onChange={(v) => form.setData('pc_perangkat', v)}
                                    options={OWNER_OPTIONS}
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Kepemilikan Perangkat *</label>
                                <Select
                                    searchable={false}
                                    value={form.data.owner_perangkat}
                                    onChange={(v) => form.setData('owner_perangkat', v)}
                                    options={OWNER_OPTIONS}
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Status Perangkat *</label>
                                <Select
                                    searchable={false}
                                    value={form.data.status_perangkat}
                                    onChange={(v) => form.setData('status_perangkat', v)}
                                    options={STATUS_OPTIONS}
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-medium text-[#374151] mb-1">Deskripsi Perangkat</label>
                            <textarea
                                rows={3}
                                value={form.data.deskripsi_perangkat}
                                onChange={(e) => form.setData('deskripsi_perangkat', e.target.value)}
                                placeholder="Catatan atau deskripsi tambahan..."
                                className="w-full rounded-[12px] border border-[#e5e7eb] bg-white p-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                            />
                        </div>
                    </div>
                </form>
            </Modal>

            {/* View Detail Modal */}
            <Modal
                open={Boolean(viewing)}
                onClose={() => setViewing(null)}
                title={viewing?.nama_pelanggan ?? 'Detail Goods In'}
                subtitle={viewing ? `${viewing.jenis_perangkat} · ${viewing.vendor_perangkat} ${viewing.tipe_perangkat}` : ''}
                headerBadge={
                    viewing ? (
                        <span
                            className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ${statusBadgeClass(viewing.status_perangkat)}`}
                        >
                            <span className={`h-1.5 w-1.5 rounded-full ${statusDotClass(viewing.status_perangkat)}`} />
                            {viewing.status_perangkat}
                        </span>
                    ) : undefined
                }
                maxWidth="xl"
                footer={
                    viewing && (
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div className="flex items-center gap-2">
                                <a
                                    href={`/print-goods-in-gmdp/${viewing.id}`}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="arcade-btn-ghost h-9 px-3 text-xs inline-flex items-center gap-1.5"
                                >
                                    <FileText className="h-3.5 w-3.5 text-[#2142e7]" />
                                    PDF GMDP
                                </a>
                                <a
                                    href={`/print-goods-in-gmis/${viewing.id}`}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="arcade-btn-ghost h-9 px-3 text-xs inline-flex items-center gap-1.5"
                                >
                                    <FileText className="h-3.5 w-3.5" />
                                    PDF GMIS
                                </a>
                            </div>
                            <div className="flex items-center gap-2">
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
                        </div>
                    )
                }
            >
                {viewing && (
                    <div className="space-y-4">
                        <div className="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3">
                                <div className="text-[11px] text-[#70747d]">Data Center</div>
                                <div className="mt-1 text-xs font-semibold text-[#111827]">{viewing.dc_perangkat}</div>
                            </div>
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3">
                                <div className="text-[11px] text-[#70747d]">Tanggal Masuk</div>
                                <div className="mt-1 text-xs font-semibold text-[#111827]">{viewing.tanggal_perangkat}</div>
                            </div>
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3">
                                <div className="text-[11px] text-[#70747d]">Jenis</div>
                                <div className="mt-1 text-xs font-semibold text-[#111827]">{viewing.jenis_perangkat}</div>
                            </div>
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3">
                                <div className="text-[11px] text-[#70747d]">Serial Number</div>
                                <div className="mt-1 font-mono text-[11px] font-semibold text-[#111827] truncate">{viewing.sn_perangkat}</div>
                            </div>
                        </div>

                        <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                            <div className="px-4 py-2.5 bg-[#f9fafb] border-b border-[#e5e7eb] text-xs font-semibold text-[#111827]">
                                Daftar Perangkat ({resolveRowItems(viewing).length} item)
                            </div>
                            <table className="w-full text-xs">
                                <thead className="bg-[#f9fafb]/60 border-b border-[#e5e7eb] text-[#4b5563]">
                                    <tr>
                                        <th className="px-3 py-2 text-center font-semibold">No</th>
                                        <th className="px-3 py-2 text-center font-semibold">Jenis &amp; Vendor</th>
                                        <th className="px-3 py-2 text-center font-semibold">Tipe / Seri</th>
                                        <th className="px-3 py-2 text-center font-semibold">Serial Number</th>
                                        <th className="px-3 py-2 text-center font-semibold">Qty</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#e5e7eb]">
                                    {resolveRowItems(viewing).map((it, idx) => (
                                        <tr key={idx}>
                                            <td className="px-3 py-2 text-center text-[#70747d]">{idx + 1}</td>
                                            <td className="px-3 py-2 text-center font-medium text-[#111827]">
                                                {it.jenis_perangkat} {it.vendor_perangkat}
                                            </td>
                                            <td className="px-3 py-2 text-center text-[#4b5563]">{it.tipe_perangkat}</td>
                                            <td className="px-3 py-2 text-center font-mono text-[11px] text-[#374151]">{it.sn_perangkat}</td>
                                            <td className="px-3 py-2 text-center font-mono font-semibold text-[#111827]">{it.jumlah}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                            <dl className="divide-y divide-[#e5e7eb] text-xs">
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Rack</dt>
                                    <dd className="col-span-2 font-medium text-[#111827]">
                                        {(viewing.rack_perangkat ?? []).join(', ') || '-'}
                                    </dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Kepemilikan SFP</dt>
                                    <dd className="col-span-2 text-[#111827]">{viewing.sfp_perangkat}</dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Kepemilikan Patch Core</dt>
                                    <dd className="col-span-2 text-[#111827]">{viewing.pc_perangkat}</dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Kepemilikan Perangkat</dt>
                                    <dd className="col-span-2 text-[#111827]">{viewing.owner_perangkat}</dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Deskripsi</dt>
                                    <dd className="col-span-2 text-[#4b5563] whitespace-pre-wrap">
                                        {viewing.deskripsi_perangkat || '-'}
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
