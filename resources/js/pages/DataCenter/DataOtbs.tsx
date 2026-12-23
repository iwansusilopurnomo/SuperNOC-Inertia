import { Head, Link, router, useForm } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import {
    CableLink,
    Cpu,
    Eye,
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
import Select from '@/components/Select';
import type { Paginated } from '@/types';

interface OtbRow {
    id: number;
    nama_rack: string[] | null;
    nama_otb: string;
    kapasitas_otb: number;
    terpakai_otb: number;
    sisa_otb: number;
    kabel_otb: string | null;
    lokasi_otb: string;
    vendor_perangkat: string | null;
    jenis_perangkat: string | null;
    tipe_perangkat: string | null;
    sn_perangkat: string | null;
    tanggal_perangkat: string | null;
}

interface Props {
    records: Paginated<OtbRow>;
    filters: {
        search: string;
        nama_rack: string;
        jenis_perangkat: string;
        lokasi_otb: string;
        per_page: number;
    };
    filterOptions: {
        racks: string[];
        types: string[];
        locations: string[];
    };
}

const RACKS_BY_DC: Record<string, string[]> = {
    'IDC-3D': [
        'AU-126', 'AU-7167', 'AU-7168', 'SP-7153', 'SU-7350', 'SU-7351', 'SU-7352',
        'SP-7145', 'WI-142', 'WI-105', 'MMR GMDP IDC3D', 'MMR GMDP IDC#7',
        'MMR GMIS IDC3D', 'MMR GMIS IDC#7',
    ],
    'Cyber APJII': ['Rack E7', 'Rack C3', 'Rack Datakom L2'],
};

const DC_OPTIONS = ['IDC-3D', 'Cyber APJII'];
const JENIS_OPTIONS = [
    { value: '', label: 'Pilih jenis perangkat' },
    { value: 'Switch', label: 'Switch' },
    { value: 'OTB', label: 'OTB' },
    { value: 'ODF', label: 'ODF' },
    { value: 'Cassette', label: 'Cassette' },
    { value: 'Patch Panel', label: 'Patch Panel' },
];

const emptyForm = () => ({
    lokasi_otb: 'IDC-3D',
    nama_rack: [] as string[],
    nama_otb: '',
    kapasitas_otb: '24',
    terpakai_otb: '0',
    kabel_otb: '',
    vendor_perangkat: '',
    jenis_perangkat: 'OTB',
    tipe_perangkat: '',
    sn_perangkat: '',
    tanggal_perangkat: '',
});

const hasPortVisualization = (row: OtbRow) =>
    (row.jenis_perangkat ?? '').trim().toLowerCase() !== 'switch';

const sisaBadgeClass = (sisa: number) => {
    if (sisa <= 0) return 'bg-rose-50 text-rose-700 border border-rose-200';
    if (sisa <= 4) return 'bg-amber-50 text-amber-700 border border-amber-200';
    return 'bg-emerald-50 text-emerald-700 border border-emerald-200';
};

export default function DataOtbs({ records, filters, filterOptions }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<OtbRow | null>(null);
    const [viewing, setViewing] = useState<OtbRow | null>(null);
    const [createAnother, setCreateAnother] = useState(false);

    const form = useForm(emptyForm());

    const liveSisa = Math.max(0, (Number(form.data.kapasitas_otb) || 0) - (Number(form.data.terpakai_otb) || 0));

    const applyFilters = (overrides: Record<string, string | number>) => {
        router.get(
            '/data-otb',
            {
                search,
                nama_rack: filters.nama_rack,
                jenis_perangkat: filters.jenis_perangkat,
                lokasi_otb: filters.lokasi_otb,
                per_page: filters.per_page,
                ...overrides,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const resetFilters = () => {
        setSearch('');
        router.get('/data-otb', { per_page: filters.per_page }, { preserveState: true, replace: true });
    };

    const openCreate = () => {
        setEditing(null);
        form.setData(emptyForm());
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (row: OtbRow) => {
        setEditing(row);
        form.setData({
            lokasi_otb: row.lokasi_otb || 'IDC-3D',
            nama_rack: Array.isArray(row.nama_rack) ? row.nama_rack : [],
            nama_otb: row.nama_otb || '',
            kapasitas_otb: String(row.kapasitas_otb ?? 0),
            terpakai_otb: String(row.terpakai_otb ?? 0),
            kabel_otb: row.kabel_otb || '',
            vendor_perangkat: row.vendor_perangkat || '',
            jenis_perangkat: row.jenis_perangkat || '',
            tipe_perangkat: row.tipe_perangkat || '',
            sn_perangkat: row.sn_perangkat || '',
            tanggal_perangkat: row.tanggal_perangkat ? row.tanggal_perangkat.slice(0, 10) : '',
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submitForm = (e: FormEvent, keepOpen = false) => {
        e.preventDefault();
        setCreateAnother(keepOpen);
        if (editing) {
            form.put(`/data-otb/${editing.id}`, {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post('/data-otb', {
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

    const handleDelete = async (row: OtbRow) => {
        if (!(await confirmAction(`Hapus Data OTB "${row.nama_otb}"?`))) return;
        router.delete(`/data-otb/${row.id}`, { preserveScroll: true });
    };

    const handleBulkDelete = async () => {
        if (selectedIds.length === 0) return;
        if (!(await confirmAction(`Hapus ${selectedIds.length} data OTB yang dipilih?`))) return;
        router.post(
            '/data-otb/bulk-delete',
            { ids: selectedIds },
            { preserveScroll: true, onSuccess: () => setSelectedIds([]) }
        );
    };

    const hasActiveFilters = Boolean(filters.search || filters.nama_rack || filters.jenis_perangkat || filters.lokasi_otb);
    const allChecked = records.data.length > 0 && records.data.every((r) => selectedIds.includes(r.id));

    return (
        <AppLayout title="Data OTB">
            <Head title="Data OTB" />

            <div className="space-y-4">
                <div className="arcade-card">
                    {/* Card Header */}
                    <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-[15px] font-semibold text-[#111827]">
                                Data OTB
                            </h2>
                            <p className="mt-0.5 text-xs text-[#70747d]">
                                Daftar perangkat OTB, ODF, Switch, Cassette, dan kapasitas core/port di Data Center GMDP.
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
                                Tambah Data OTB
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
                                    placeholder="Cari nama OTB, rack, tipe, SN..."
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
                                    value={filters.nama_rack}
                                    onChange={(v) => applyFilters({ nama_rack: v })}
                                    options={[
                                        { value: '', label: 'Semua Rack' },
                                        ...filterOptions.racks.map((r) => ({ value: r, label: r })),
                                    ]}
                                />
                            </div>
                            <div className="w-[135px]">
                                <Select
                                    size="sm"
                                    searchable={false}
                                    value={filters.jenis_perangkat}
                                    onChange={(v) => applyFilters({ jenis_perangkat: v })}
                                    options={[
                                        { value: '', label: 'Semua Jenis' },
                                        ...filterOptions.types.map((t) => ({ value: t, label: t })),
                                    ]}
                                />
                            </div>
                            <div className="w-[135px]">
                                <Select
                                    size="sm"
                                    align="right"
                                    searchable={false}
                                    value={filters.lokasi_otb}
                                    onChange={(v) => applyFilters({ lokasi_otb: v })}
                                    options={[
                                        { value: '', label: 'Semua Lokasi' },
                                        ...filterOptions.locations.map((l) => ({ value: l, label: l })),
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
                                    <th className="px-3 py-3 text-center font-semibold">Nama Rack</th>
                                    <th className="px-3 py-3 text-center font-semibold">Nama OTB</th>
                                    <th className="px-3 py-3 text-center font-semibold">Kapasitas</th>
                                    <th className="px-3 py-3 text-center font-semibold">Terpakai</th>
                                    <th className="px-3 py-3 text-center font-semibold">Sisa</th>
                                    <th className="px-3 py-3 text-center font-semibold">Lokasi</th>
                                    <th className="px-3 py-3 text-center font-semibold">Jenis</th>
                                    <th className="px-3 py-3 text-center font-semibold">Tipe</th>
                                    <th className="px-4 py-3 text-center font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e5e7eb]">
                                {records.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={10} className="px-4 py-12 text-center text-[#70747d]">
                                            Belum ada data OTB.
                                        </td>
                                    </tr>
                                ) : (
                                    records.data.map((row) => {
                                        const canVisualize = hasPortVisualization(row);
                                        return (
                                        <tr
                                            key={row.id}
                                            onClick={canVisualize ? () => router.visit(`/data-otb/${row.id}`) : undefined}
                                            className={`${canVisualize ? 'cursor-pointer hover:bg-[#f3f4f6]/80' : 'hover:bg-[#f9fafb]'} transition-colors`}
                                            title={canVisualize ? 'Klik untuk membuka visualisasi port OTB' : undefined}
                                        >
                                            <td className="px-4 py-3 text-center" onClick={(e) => e.stopPropagation()}>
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
                                            <td className="px-3 py-3 text-center">
                                                <div className="flex flex-wrap justify-center gap-1">
                                                    {(row.nama_rack ?? []).map((r) => (
                                                        <span
                                                            key={r}
                                                            className="inline-flex rounded-md bg-[#f3f4f6] px-1.5 py-0.5 text-[10px] font-medium text-[#374151]"
                                                        >
                                                            {r}
                                                        </span>
                                                    ))}
                                                </div>
                                            </td>
                                            <td className="px-3 py-3 text-center font-medium text-[#111827]">
                                                {row.nama_otb}
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-[#374151]">
                                                {row.kapasitas_otb}
                                            </td>
                                            <td className="px-3 py-3 text-center font-mono text-[#374151]">
                                                {row.terpakai_otb}
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                <span
                                                    className={`inline-flex items-center justify-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold font-mono ${sisaBadgeClass(Number(row.sisa_otb))}`}
                                                >
                                                    {row.sisa_otb}
                                                </span>
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563]">
                                                {row.lokasi_otb}
                                            </td>
                                            <td className="px-3 py-3 text-center">
                                                {row.jenis_perangkat ? (
                                                    <span className="inline-flex rounded-full bg-[#2142e7]/10 text-[#2142e7] px-2.5 py-0.5 text-[11px] font-semibold">
                                                        {row.jenis_perangkat}
                                                    </span>
                                                ) : (
                                                    '-'
                                                )}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563]">
                                                {row.tipe_perangkat || '-'}
                                            </td>
                                            <td className="px-4 py-3 text-center" onClick={(e) => e.stopPropagation()}>
                                                <div className="inline-flex items-center justify-center gap-1">
                                                    {canVisualize && (
                                                        <Link
                                                            href={`/data-otb/${row.id}`}
                                                            title="Visualisasi & Edit Port"
                                                            className="rounded-lg p-1.5 text-[#2142e7] hover:bg-[#2142e7]/10"
                                                        >
                                                            <CableLink className="h-3.5 w-3.5" />
                                                        </Link>
                                                    )}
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
                                        );
                                    })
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
                title={editing ? 'Edit Data OTB' : 'Tambah Data OTB'}
                subtitle="Form Data OTB di Data Center GMDP"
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
                            form="data-otb-form"
                            disabled={form.processing}
                            className="arcade-btn-primary h-9 px-4 text-xs"
                        >
                            {form.processing && !createAnother
                                ? 'Menyimpan...'
                                : editing
                                ? 'Simpan Perubahan'
                                : 'Simpan Data OTB'}
                        </button>
                    </div>
                }
            >
                <form id="data-otb-form" onSubmit={(e) => submitForm(e, false)} className="space-y-4">
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-4">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <Server className="h-4 w-4 text-[#2142e7]" />
                            <span>Lokasi & Kapasitas OTB</span>
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Data Center OTB *</label>
                                <div className="grid grid-cols-2 gap-1 rounded-[10px] bg-[#f3f4f6] p-1">
                                    {DC_OPTIONS.map((dc) => (
                                        <button
                                            key={dc}
                                            type="button"
                                            onClick={() =>
                                                form.setData((prev) => ({
                                                    ...prev,
                                                    lokasi_otb: dc,
                                                    nama_rack: [],
                                                }))
                                            }
                                            className={`h-8 rounded-[8px] text-[11px] font-semibold transition-all ${
                                                form.data.lokasi_otb === dc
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
                                    values={form.data.nama_rack}
                                    onChange={(vals) => form.setData('nama_rack', vals)}
                                    options={RACKS_BY_DC[form.data.lokasi_otb] ?? []}
                                    placeholder="Pilih satu atau lebih rack..."
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Nama Perangkat *</label>
                                <input
                                    type="text"
                                    required
                                    value={form.data.nama_otb}
                                    onChange={(e) => form.setData('nama_otb', e.target.value)}
                                    placeholder="Masukkan nama perangkat"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Kapasitas Port/Core *</label>
                                <input
                                    type="number"
                                    min={0}
                                    required
                                    value={form.data.kapasitas_otb}
                                    onChange={(e) => form.setData('kapasitas_otb', e.target.value)}
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>

                            <div className="grid grid-cols-2 gap-2">
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Terpakai *</label>
                                    <input
                                        type="number"
                                        min={0}
                                        required
                                        value={form.data.terpakai_otb}
                                        onChange={(e) => form.setData('terpakai_otb', e.target.value)}
                                        className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                    />
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Sisa (Auto)</label>
                                    <input
                                        type="text"
                                        readOnly
                                        value={liveSisa}
                                        className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-[#f3f4f6] px-3 font-mono text-xs font-semibold text-[#111827] outline-none"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-4">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <Cpu className="h-4 w-4 text-[#2142e7]" />
                            <span>Detail Perangkat (Opsional)</span>
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Tipe Kabel OTB</label>
                                <input
                                    type="text"
                                    value={form.data.kabel_otb}
                                    onChange={(e) => form.setData('kabel_otb', e.target.value)}
                                    placeholder="Masukkan jenis kabel OTB"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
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
                                <label className="block text-xs font-medium text-[#374151] mb-1">Jenis Perangkat</label>
                                <Select
                                    searchable={false}
                                    value={form.data.jenis_perangkat}
                                    onChange={(v) => form.setData('jenis_perangkat', v)}
                                    options={JENIS_OPTIONS}
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Tipe Perangkat</label>
                                <input
                                    type="text"
                                    value={form.data.tipe_perangkat}
                                    onChange={(e) => form.setData('tipe_perangkat', e.target.value)}
                                    placeholder="Tipe / model perangkat"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Serial Number</label>
                                <input
                                    type="text"
                                    value={form.data.sn_perangkat}
                                    onChange={(e) => form.setData('sn_perangkat', e.target.value)}
                                    placeholder="Serial number perangkat"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 font-mono text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Tanggal Perangkat</label>
                                <input
                                    type="date"
                                    value={form.data.tanggal_perangkat}
                                    onChange={(e) => form.setData('tanggal_perangkat', e.target.value)}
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
                title={viewing?.nama_otb ?? 'Detail OTB'}
                subtitle={viewing ? `${viewing.lokasi_otb} · ${viewing.jenis_perangkat || 'Perangkat'}` : ''}
                headerBadge={
                    viewing ? (
                        <span
                            className={`inline-flex rounded-full px-2.5 py-1 text-[11px] font-semibold font-mono ${sisaBadgeClass(Number(viewing.sisa_otb))}`}
                        >
                            Sisa {viewing.sisa_otb} / {viewing.kapasitas_otb}
                        </span>
                    ) : undefined
                }
                maxWidth="lg"
                footer={
                    viewing && (
                        <div className="flex items-center justify-end gap-2">
                            {hasPortVisualization(viewing) && (
                                <Link
                                    href={`/data-otb/${viewing.id}`}
                                    className="arcade-btn-dark h-9 px-4 text-xs inline-flex items-center gap-1.5"
                                >
                                    <CableLink className="h-3.5 w-3.5" />
                                    Visualisasi Port
                                </Link>
                            )}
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
                                <div className="text-[11px] text-[#70747d]">Kapasitas</div>
                                <div className="mt-1 font-mono text-base font-bold text-[#111827]">{viewing.kapasitas_otb}</div>
                            </div>
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3 text-center">
                                <div className="text-[11px] text-[#70747d]">Terpakai</div>
                                <div className="mt-1 font-mono text-base font-bold text-[#111827]">{viewing.terpakai_otb}</div>
                            </div>
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3 text-center">
                                <div className="text-[11px] text-[#70747d]">Sisa</div>
                                <div className="mt-1 font-mono text-base font-bold text-[#2142e7]">{viewing.sisa_otb}</div>
                            </div>
                        </div>

                        <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                            <dl className="divide-y divide-[#e5e7eb] text-xs">
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Rack</dt>
                                    <dd className="col-span-2 font-medium text-[#111827]">
                                        {(viewing.nama_rack ?? []).join(', ') || '-'}
                                    </dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Kabel OTB</dt>
                                    <dd className="col-span-2 text-[#111827]">{viewing.kabel_otb || '-'}</dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Vendor / Tipe</dt>
                                    <dd className="col-span-2 text-[#111827]">
                                        {[viewing.vendor_perangkat, viewing.tipe_perangkat].filter(Boolean).join(' · ') || '-'}
                                    </dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Serial Number</dt>
                                    <dd className="col-span-2 font-mono text-[#111827]">{viewing.sn_perangkat || '-'}</dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Tanggal Perangkat</dt>
                                    <dd className="col-span-2 text-[#111827]">{viewing.tanggal_perangkat || '-'}</dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
