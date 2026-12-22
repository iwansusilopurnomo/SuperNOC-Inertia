import { Head, router, useForm } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import {
    ArrowSwapHorizontal,
    CableLink,
    Eye,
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

interface OtbOption {
    id: number;
    nama_otb: string;
    nama_rack: string[];
    jenis_perangkat: string | null;
    kapasitas_otb: number;
    used_otb_ports: string[];
    used_mmr_ports: string[];
}

interface CustomerOption {
    value: string;
    label: string;
}

interface InterkoneksiRow {
    id: number;
    label_interkoneksi: string;
    tenant_interkoneksi: string;
    nama_pelanggan: string | null;
    dest_interkoneksi: string;
    arah_interkoneksi: 'rack' | 'otb' | 'mmr';
    tujuan_interkoneksi: number;
    tujuan_o_t_b?: { id: number; nama_otb: string } | null;
    tujuanOTB?: { id: number; nama_otb: string } | null;
    port_otb: string | null;
    port_mmr: string | null;
    port_switch: string | null;
    kabel_interkoneksi: 'Fiber Optic' | 'UTP';
    tipe_sfp: string | null;
    sfp_interkoneksi: 'GMDP' | 'Pelanggan';
    tanggal_interkoneksi: string | null;
    kapasitas_interkoneksi: string | null;
    status_interkoneksi: 'Aktif' | 'Dismantle' | 'Progress';
    keterangan_interkoneksi: string | null;
}

interface Props {
    records: Paginated<InterkoneksiRow>;
    otbs: OtbOption[];
    customerOptions: CustomerOption[];
    filters: {
        search: string;
        arah_interkoneksi: string;
        tujuan_interkoneksi: string;
        status_interkoneksi: string;
        per_page: number;
    };
}

const emptyForm = () => ({
    label_interkoneksi: '',
    tenant_interkoneksi: '',
    nama_pelanggan: '',
    dest_interkoneksi: '',
    arah_interkoneksi: '' as '' | 'rack' | 'otb' | 'mmr',
    tujuan_interkoneksi: '',
    port_otb: '',
    port_mmr: '',
    port_switch: '',
    kabel_interkoneksi: 'Fiber Optic' as 'Fiber Optic' | 'UTP',
    sfp_interkoneksi: 'GMDP' as 'GMDP' | 'Pelanggan',
    tipe_sfp: '',
    tanggal_interkoneksi: '',
    kapasitas_interkoneksi: '',
    status_interkoneksi: 'Aktif' as 'Aktif' | 'Dismantle' | 'Progress',
    keterangan_interkoneksi: '',
});

const statusBadgeClass = (status: string) => {
    switch (status) {
        case 'Aktif':
            return 'bg-emerald-50 text-emerald-700 border border-emerald-200';
        case 'Dismantle':
            return 'bg-rose-50 text-rose-700 border border-rose-200';
        case 'Progress':
            return 'bg-sky-50 text-sky-700 border border-sky-200';
        default:
            return 'bg-[#f3f4f6] text-[#4b5563] border border-[#e5e7eb]';
    }
};

const statusDotClass = (status: string) => {
    switch (status) {
        case 'Aktif':
            return 'bg-emerald-500';
        case 'Dismantle':
            return 'bg-rose-500';
        case 'Progress':
            return 'bg-sky-500';
        default:
            return 'bg-amber-500';
    }
};

const arahBadgeClass = (arah: string) => {
    switch (arah) {
        case 'otb':
            return 'bg-[#2142e7]/10 text-[#2142e7]';
        case 'rack':
            return 'bg-amber-50 text-amber-700 border border-amber-200';
        case 'mmr':
            return 'bg-sky-50 text-sky-700 border border-sky-200';
        default:
            return 'bg-[#f3f4f6] text-[#4b5563]';
    }
};

export default function DataInterkoneksis({ records, otbs, customerOptions, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<InterkoneksiRow | null>(null);
    const [viewing, setViewing] = useState<InterkoneksiRow | null>(null);
    const [createAnother, setCreateAnother] = useState(false);
    const [manualCustomer, setManualCustomer] = useState(false);

    const form = useForm(emptyForm());

    const namaPelangganOptions = useMemo<CustomerOption[]>(() => {
        const list: CustomerOption[] = [
            { value: 'Internal', label: 'Internal (Antar Rack Internal)' },
            ...customerOptions,
        ];
        const current = form.data.nama_pelanggan?.trim();
        if (current && !list.some((opt) => opt.value === current)) {
            list.splice(1, 0, { value: current, label: current });
        }
        return list;
    }, [customerOptions, form.data.nama_pelanggan]);

    // Filter OTBs by arah_interkoneksi (1:1 parity with Filament)
    const filteredOtbs = useMemo(() => {
        const arah = form.data.arah_interkoneksi;
        if (!arah) return [];
        return otbs.filter((otb) => {
            if (arah === 'otb') {
                return ['OTB', 'ODF', 'Cassette'].includes(otb.jenis_perangkat ?? '');
            }
            if (arah === 'rack') {
                return Array.isArray(otb.nama_rack) && otb.nama_rack.length > 0;
            }
            if (arah === 'mmr') {
                const inRack = (otb.nama_rack ?? []).some((r) => r.toLowerCase().includes('mmr'));
                const inName = (otb.nama_otb ?? '').toLowerCase().includes('mmr');
                return inRack || inName;
            }
            return true;
        });
    }, [otbs, form.data.arah_interkoneksi]);

    const selectedOtb = useMemo(() => {
        return otbs.find((o) => String(o.id) === String(form.data.tujuan_interkoneksi)) ?? null;
    }, [otbs, form.data.tujuan_interkoneksi]);

    const availableOtbPorts = useMemo(() => {
        if (!selectedOtb) return [];
        const used = new Set(selectedOtb.used_otb_ports);
        if (editing && String(editing.tujuan_interkoneksi) === String(selectedOtb.id) && editing.port_otb) {
            used.delete(editing.port_otb);
        }
        const opts: { value: string; label: string }[] = [];
        for (let i = 1; i <= selectedOtb.kapasitas_otb; i++) {
            const key = `Port ${i}`;
            if (!used.has(key)) opts.push({ value: key, label: key });
        }
        return opts;
    }, [selectedOtb, editing]);

    const availableMmrPorts = useMemo(() => {
        if (!selectedOtb) return [];
        const used = new Set(selectedOtb.used_mmr_ports);
        if (editing && String(editing.tujuan_interkoneksi) === String(selectedOtb.id) && editing.port_mmr) {
            used.delete(editing.port_mmr);
        }
        const opts: { value: string; label: string }[] = [];
        for (let i = 1; i <= selectedOtb.kapasitas_otb; i++) {
            const key = `Port ${i}`;
            if (!used.has(key)) opts.push({ value: key, label: key });
        }
        return opts;
    }, [selectedOtb, editing]);

    const getOtbName = (row: InterkoneksiRow) => {
        const rel = row.tujuan_o_t_b ?? row.tujuanOTB;
        if (rel?.nama_otb) return rel.nama_otb;
        const found = otbs.find((o) => o.id === row.tujuan_interkoneksi);
        return found?.nama_otb ?? '-';
    };

    const applyFilters = (overrides: Record<string, string | number>) => {
        router.get(
            '/data-interkoneksi',
            {
                search,
                arah_interkoneksi: filters.arah_interkoneksi,
                tujuan_interkoneksi: filters.tujuan_interkoneksi,
                status_interkoneksi: filters.status_interkoneksi,
                per_page: filters.per_page,
                ...overrides,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const resetFilters = () => {
        setSearch('');
        router.get('/data-interkoneksi', { per_page: filters.per_page }, { preserveState: true, replace: true });
    };

    const openCreate = () => {
        setEditing(null);
        setManualCustomer(false);
        form.setData(emptyForm());
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (row: InterkoneksiRow) => {
        setEditing(row);
        const value = row.nama_pelanggan || '';
        const isKnown =
            value === '' ||
            value === 'Internal' ||
            customerOptions.some((opt) => opt.value === value);
        setManualCustomer(!isKnown);
        form.setData({
            label_interkoneksi: row.label_interkoneksi || '',
            tenant_interkoneksi: row.tenant_interkoneksi || '',
            nama_pelanggan: value,
            dest_interkoneksi: row.dest_interkoneksi || '',
            arah_interkoneksi: row.arah_interkoneksi || 'otb',
            tujuan_interkoneksi: String(row.tujuan_interkoneksi || ''),
            port_otb: row.port_otb || '',
            port_mmr: row.port_mmr || '',
            port_switch: row.port_switch || '',
            kabel_interkoneksi: row.kabel_interkoneksi || 'Fiber Optic',
            sfp_interkoneksi: row.sfp_interkoneksi || 'GMDP',
            tipe_sfp: row.tipe_sfp || '',
            tanggal_interkoneksi: row.tanggal_interkoneksi ? row.tanggal_interkoneksi.slice(0, 10) : '',
            kapasitas_interkoneksi: row.kapasitas_interkoneksi || '',
            status_interkoneksi: row.status_interkoneksi || 'Aktif',
            keterangan_interkoneksi: row.keterangan_interkoneksi || '',
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submitForm = (e: FormEvent, keepOpen = false) => {
        e.preventDefault();
        setCreateAnother(keepOpen);
        if (editing) {
            form.put(`/data-interkoneksi/${editing.id}`, {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post('/data-interkoneksi', {
                preserveScroll: true,
                onSuccess: () => {
                    if (keepOpen) {
                        setManualCustomer(false);
                        form.setData(emptyForm());
                        form.clearErrors();
                    } else {
                        setModalOpen(false);
                    }
                },
            });
        }
    };

    const handleDelete = async (row: InterkoneksiRow) => {
        if (!(await confirmAction(`Hapus Data Interkoneksi "${row.label_interkoneksi}"?`))) return;
        router.delete(`/data-interkoneksi/${row.id}`, { preserveScroll: true });
    };

    const handleBulkDelete = async () => {
        if (selectedIds.length === 0) return;
        if (!(await confirmAction(`Hapus ${selectedIds.length} data Interkoneksi yang dipilih?`))) return;
        router.post(
            '/data-interkoneksi/bulk-delete',
            { ids: selectedIds },
            { preserveScroll: true, onSuccess: () => setSelectedIds([]) }
        );
    };

    const hasActiveFilters = Boolean(
        filters.search || filters.arah_interkoneksi || filters.tujuan_interkoneksi || filters.status_interkoneksi
    );
    const allChecked = records.data.length > 0 && records.data.every((r) => selectedIds.includes(r.id));

    return (
        <AppLayout title="Data Interkoneksi">
            <Head title="Data Interkoneksi" />

            <div className="space-y-4">
                <div className="arcade-card">
                    {/* Card Header */}
                    <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-[15px] font-semibold text-[#111827]">
                                Data Interkoneksi
                            </h2>
                            <p className="mt-0.5 text-xs text-[#70747d]">
                                Daftar interkoneksi OTB, Rack, dan MMR di Data Center GMDP dengan penghitungan port terpakai otomatis.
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
                                Tambah Interkoneksi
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
                                    placeholder="Cari label, tenant, pelanggan, destinasi, port..."
                                    className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <button type="submit" className="arcade-btn-dark h-9 px-3.5 rounded-[10px] text-xs">
                                Cari
                            </button>
                        </form>

                        <div className="flex flex-wrap items-center gap-2">
                            <div className="w-[130px]">
                                <Select
                                    size="sm"
                                    searchable={false}
                                    value={filters.arah_interkoneksi}
                                    onChange={(v) => applyFilters({ arah_interkoneksi: v })}
                                    options={[
                                        { value: '', label: 'Semua Arah' },
                                        { value: 'rack', label: 'Rack' },
                                        { value: 'otb', label: 'OTB' },
                                        { value: 'mmr', label: 'MMR' },
                                    ]}
                                />
                            </div>
                            <div className="w-[170px]">
                                <Select
                                    size="sm"
                                    value={filters.tujuan_interkoneksi}
                                    onChange={(v) => applyFilters({ tujuan_interkoneksi: v })}
                                    options={[
                                        { value: '', label: 'Semua Perangkat OTB' },
                                        ...otbs.map((o) => ({ value: String(o.id), label: o.nama_otb })),
                                    ]}
                                />
                            </div>
                            <div className="w-[135px]">
                                <Select
                                    size="sm"
                                    align="right"
                                    searchable={false}
                                    value={filters.status_interkoneksi}
                                    onChange={(v) => applyFilters({ status_interkoneksi: v })}
                                    options={[
                                        { value: '', label: 'Semua Status' },
                                        { value: 'Aktif', label: 'Aktif' },
                                        { value: 'Progress', label: 'Progress' },
                                        { value: 'Dismantle', label: 'Dismantle' },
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
                                    <th className="px-3 py-3 text-center font-semibold">Label</th>
                                    <th className="px-3 py-3 text-center font-semibold">Nama Tenant</th>
                                    <th className="px-3 py-3 text-center font-semibold">Nama Pelanggan</th>
                                    <th className="px-3 py-3 text-center font-semibold">Destinasi</th>
                                    <th className="px-3 py-3 text-center font-semibold">Tempat</th>
                                    <th className="px-3 py-3 text-center font-semibold">Perangkat</th>
                                    <th className="px-3 py-3 text-center font-semibold">Port OTB</th>
                                    <th className="px-3 py-3 text-center font-semibold">Port MMR</th>
                                    <th className="px-3 py-3 text-center font-semibold">Status</th>
                                    <th className="px-4 py-3 text-center font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e5e7eb]">
                                {records.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={11} className="px-4 py-12 text-center text-[#70747d]">
                                            Belum ada data interkoneksi.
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
                                            <td className="px-3 py-3 text-center font-mono font-semibold text-[#111827]">
                                                {row.label_interkoneksi}
                                            </td>
                                            <td className="px-3 py-3 text-center font-medium text-[#111827]">
                                                {row.tenant_interkoneksi}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#111827]">
                                                {row.nama_pelanggan === 'Internal' ? (
                                                    <span className="inline-flex rounded-full bg-indigo-50 border border-indigo-200 px-2.5 py-0.5 text-[10px] font-semibold text-indigo-700">
                                                        Internal
                                                    </span>
                                                ) : (
                                                    row.nama_pelanggan || '-'
                                                )}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563]">
                                                {row.dest_interkoneksi}
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                <span
                                                    className={`inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-semibold uppercase ${arahBadgeClass(row.arah_interkoneksi)}`}
                                                >
                                                    {row.arah_interkoneksi}
                                                </span>
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#374151]">
                                                {getOtbName(row)}
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-[11px] text-[#4b5563]">
                                                {row.port_otb || '-'}
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-[11px] text-[#4b5563]">
                                                {row.port_mmr || '-'}
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                <span
                                                    className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${statusBadgeClass(row.status_interkoneksi)}`}
                                                >
                                                    <span className={`h-1.5 w-1.5 rounded-full ${statusDotClass(row.status_interkoneksi)}`} />
                                                    {row.status_interkoneksi}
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
                title={editing ? 'Edit Data Interkoneksi' : 'Tambah Data Interkoneksi'}
                subtitle="Form Data Interkoneksi OTB / Rack / MMR"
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
                            form="interkoneksi-form"
                            disabled={form.processing}
                            className="arcade-btn-primary h-9 px-4 text-xs"
                        >
                            {form.processing && !createAnother
                                ? 'Menyimpan...'
                                : editing
                                ? 'Simpan Perubahan'
                                : 'Simpan Interkoneksi'}
                        </button>
                    </div>
                }
            >
                <form id="interkoneksi-form" onSubmit={(e) => submitForm(e, false)} className="space-y-4">
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-4">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <ArrowSwapHorizontal className="h-4 w-4 text-[#2142e7]" />
                            <span>Identitas & Routing Interkoneksi</span>
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Label Interkoneksi *</label>
                                <input
                                    type="text"
                                    required
                                    value={form.data.label_interkoneksi}
                                    onChange={(e) => form.setData('label_interkoneksi', e.target.value)}
                                    placeholder="e.g. IKN-001"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 font-mono text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Tenant / Provider *</label>
                                <input
                                    type="text"
                                    required
                                    value={form.data.tenant_interkoneksi}
                                    onChange={(e) => form.setData('tenant_interkoneksi', e.target.value)}
                                    placeholder="Nama tenant atau pelanggan"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>

                            <div>
                                <div className="flex items-center justify-between gap-1 mb-1">
                                    <label className="block text-xs font-medium text-[#374151]">Nama Pelanggan *</label>
                                    <div className="flex items-center gap-1">
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setManualCustomer((prev) => {
                                                    const next = !prev;
                                                    if (!next && form.data.nama_pelanggan && form.data.nama_pelanggan !== 'Internal' && !customerOptions.some((opt) => opt.value === form.data.nama_pelanggan)) {
                                                        form.setData('nama_pelanggan', '');
                                                    }
                                                    return next;
                                                });
                                            }}
                                            className={`rounded-full px-2 py-0.5 text-[10px] font-semibold transition-colors ${
                                                manualCustomer
                                                    ? 'bg-[#111827] text-white'
                                                    : 'bg-[#f3f4f6] text-[#4b5563] hover:bg-[#e5e7eb]'
                                            }`}
                                        >
                                            Manual
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setManualCustomer(false);
                                                form.setData('nama_pelanggan', 'Internal');
                                            }}
                                            className={`rounded-full px-2 py-0.5 text-[10px] font-semibold transition-colors ${
                                                !manualCustomer && form.data.nama_pelanggan === 'Internal'
                                                    ? 'bg-indigo-600 text-white'
                                                    : 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100'
                                            }`}
                                        >
                                            Internal
                                        </button>
                                    </div>
                                </div>
                                {manualCustomer ? (
                                    <input
                                        type="text"
                                        required
                                        value={form.data.nama_pelanggan}
                                        onChange={(e) => form.setData('nama_pelanggan', e.target.value)}
                                        placeholder="Ketik nama pelanggan..."
                                        className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                    />
                                ) : (
                                    <Select
                                        searchable
                                        required
                                        value={form.data.nama_pelanggan}
                                        onChange={(v) => form.setData('nama_pelanggan', v)}
                                        placeholder="Pilih pelanggan atau Internal..."
                                        options={namaPelangganOptions}
                                    />
                                )}
                                {form.errors.nama_pelanggan && (
                                    <p className="mt-1 text-[11px] text-rose-600">{form.errors.nama_pelanggan}</p>
                                )}
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Destinasi / Tujuan *</label>
                                <input
                                    type="text"
                                    required
                                    value={form.data.dest_interkoneksi}
                                    onChange={(e) => form.setData('dest_interkoneksi', e.target.value)}
                                    placeholder="e.g. NOC, Router Core"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Arah Interkoneksi *</label>
                                <Select
                                    searchable={false}
                                    value={form.data.arah_interkoneksi}
                                    onChange={(v) =>
                                        form.setData((prev) => ({
                                            ...prev,
                                            arah_interkoneksi: v as '' | 'rack' | 'otb' | 'mmr',
                                            tujuan_interkoneksi: '',
                                            port_otb: '',
                                            port_mmr: '',
                                        }))
                                    }
                                    placeholder="Pilih arah..."
                                    options={[
                                        { value: 'rack', label: 'Rack' },
                                        { value: 'otb', label: 'OTB' },
                                        { value: 'mmr', label: 'MMR' },
                                    ]}
                                />
                            </div>

                            {form.data.arah_interkoneksi && (
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">
                                        Perangkat Interkoneksi *
                                    </label>
                                    <Select
                                        value={form.data.tujuan_interkoneksi}
                                        onChange={(v) =>
                                            form.setData((prev) => ({
                                                ...prev,
                                                tujuan_interkoneksi: v,
                                                port_otb: '',
                                                port_mmr: '',
                                            }))
                                        }
                                        placeholder="Pilih perangkat OTB..."
                                        options={filteredOtbs.map((o) => ({
                                            value: String(o.id),
                                            label: `${o.nama_otb} (${o.kapasitas_otb} port)`,
                                        }))}
                                    />
                                </div>
                            )}

                            {form.data.arah_interkoneksi && form.data.arah_interkoneksi !== 'mmr' && (
                                <>
                                    <div>
                                        <label className="block text-xs font-medium text-[#374151] mb-1">
                                            Port OTB / Cassette *
                                        </label>
                                        <Select
                                            value={form.data.port_otb}
                                            onChange={(v) => form.setData('port_otb', v)}
                                            placeholder={selectedOtb ? 'Pilih port tersedia...' : 'Pilih perangkat dulu'}
                                            options={availableOtbPorts}
                                        />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-[#374151] mb-1">Port Switch</label>
                                        <input
                                            type="text"
                                            value={form.data.port_switch}
                                            onChange={(e) => form.setData('port_switch', e.target.value)}
                                            placeholder="Masukkan port switch"
                                            className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                        />
                                    </div>
                                </>
                            )}

                            {form.data.arah_interkoneksi === 'mmr' && (
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Port MMR *</label>
                                    <Select
                                        value={form.data.port_mmr}
                                        onChange={(v) => form.setData('port_mmr', v)}
                                        placeholder={selectedOtb ? 'Pilih port MMR tersedia...' : 'Pilih perangkat dulu'}
                                        options={availableMmrPorts}
                                    />
                                </div>
                            )}
                        </div>
                    </div>

                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-4">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <CableLink className="h-4 w-4 text-[#2142e7]" />
                            <span>Spesifikasi Kabel, SFP & Status</span>
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Tipe Kabel *</label>
                                <div className="grid grid-cols-2 gap-1 rounded-[10px] bg-[#f3f4f6] p-1">
                                    {(['Fiber Optic', 'UTP'] as const).map((k) => (
                                        <button
                                            key={k}
                                            type="button"
                                            onClick={() => form.setData('kabel_interkoneksi', k)}
                                            className={`h-8 rounded-[8px] text-[11px] font-semibold transition-all ${
                                                form.data.kabel_interkoneksi === k
                                                    ? 'bg-white text-[#111827] shadow-xs'
                                                    : 'text-[#4b5563]'
                                            }`}
                                        >
                                            {k}
                                        </button>
                                    ))}
                                </div>
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">SFP Interkoneksi *</label>
                                <div className="grid grid-cols-2 gap-1 rounded-[10px] bg-[#f3f4f6] p-1">
                                    {(['GMDP', 'Pelanggan'] as const).map((s) => (
                                        <button
                                            key={s}
                                            type="button"
                                            onClick={() => form.setData('sfp_interkoneksi', s)}
                                            className={`h-8 rounded-[8px] text-[11px] font-semibold transition-all ${
                                                form.data.sfp_interkoneksi === s
                                                    ? 'bg-white text-[#111827] shadow-xs'
                                                    : 'text-[#4b5563]'
                                            }`}
                                        >
                                            {s}
                                        </button>
                                    ))}
                                </div>
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Tipe SFP</label>
                                <input
                                    type="text"
                                    value={form.data.tipe_sfp}
                                    onChange={(e) => form.setData('tipe_sfp', e.target.value)}
                                    placeholder="e.g. SFP+, QSFP28"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Tanggal Interkoneksi</label>
                                <input
                                    type="date"
                                    value={form.data.tanggal_interkoneksi}
                                    onChange={(e) => form.setData('tanggal_interkoneksi', e.target.value)}
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Kapasitas</label>
                                <input
                                    type="text"
                                    value={form.data.kapasitas_interkoneksi}
                                    onChange={(e) => form.setData('kapasitas_interkoneksi', e.target.value)}
                                    placeholder="e.g. 1G, 10G"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Status *</label>
                                <div className="grid grid-cols-3 gap-1 rounded-[10px] bg-[#f3f4f6] p-1">
                                    {(['Aktif', 'Progress', 'Dismantle'] as const).map((st) => (
                                        <button
                                            key={st}
                                            type="button"
                                            onClick={() => form.setData('status_interkoneksi', st)}
                                            className={`h-8 rounded-[8px] text-[11px] font-semibold transition-all ${
                                                form.data.status_interkoneksi === st
                                                    ? 'bg-white text-[#111827] shadow-xs'
                                                    : 'text-[#4b5563]'
                                            }`}
                                        >
                                            {st}
                                        </button>
                                    ))}
                                </div>
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-medium text-[#374151] mb-1">Keterangan</label>
                            <textarea
                                rows={3}
                                value={form.data.keterangan_interkoneksi}
                                onChange={(e) => form.setData('keterangan_interkoneksi', e.target.value)}
                                placeholder="Keterangan tambahan"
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
                title={viewing?.label_interkoneksi ?? 'Detail Interkoneksi'}
                subtitle={viewing ? `${viewing.tenant_interkoneksi} → ${viewing.dest_interkoneksi}` : ''}
                headerBadge={
                    viewing ? (
                        <span
                            className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ${statusBadgeClass(viewing.status_interkoneksi)}`}
                        >
                            <span className={`h-1.5 w-1.5 rounded-full ${statusDotClass(viewing.status_interkoneksi)}`} />
                            {viewing.status_interkoneksi}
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
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3">
                                <div className="text-[11px] text-[#70747d]">Arah</div>
                                <div className="mt-1 text-xs font-bold uppercase text-[#111827]">{viewing.arah_interkoneksi}</div>
                            </div>
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3">
                                <div className="text-[11px] text-[#70747d]">Kapasitas</div>
                                <div className="mt-1 text-xs font-bold text-[#111827]">{viewing.kapasitas_interkoneksi || '-'}</div>
                            </div>
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3">
                                <div className="text-[11px] text-[#70747d]">Kabel</div>
                                <div className="mt-1 text-xs font-bold text-[#111827]">{viewing.kabel_interkoneksi}</div>
                            </div>
                        </div>

                        <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                            <dl className="divide-y divide-[#e5e7eb] text-xs">
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Nama Pelanggan</dt>
                                    <dd className="col-span-2 font-medium text-[#111827]">
                                        {viewing.nama_pelanggan === 'Internal' ? (
                                            <span className="inline-flex rounded-full bg-indigo-50 border border-indigo-200 px-2.5 py-0.5 text-[10px] font-semibold text-indigo-700">
                                                Internal (Antar Rack Internal)
                                            </span>
                                        ) : (
                                            viewing.nama_pelanggan || '-'
                                        )}
                                    </dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Perangkat</dt>
                                    <dd className="col-span-2 font-medium text-[#111827]">{getOtbName(viewing)}</dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Port OTB / MMR</dt>
                                    <dd className="col-span-2 font-mono text-[#111827]">
                                        {viewing.port_otb || viewing.port_mmr || '-'}
                                    </dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Port Switch</dt>
                                    <dd className="col-span-2 font-mono text-[#111827]">{viewing.port_switch || '-'}</dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">SFP</dt>
                                    <dd className="col-span-2 text-[#111827]">
                                        {viewing.sfp_interkoneksi} {viewing.tipe_sfp ? `(${viewing.tipe_sfp})` : ''}
                                    </dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Tanggal</dt>
                                    <dd className="col-span-2 text-[#111827]">{viewing.tanggal_interkoneksi || '-'}</dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Keterangan</dt>
                                    <dd className="col-span-2 text-[#4b5563] whitespace-pre-wrap">
                                        {viewing.keterangan_interkoneksi || '-'}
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
