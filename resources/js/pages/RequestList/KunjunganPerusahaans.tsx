import { Head, router, useForm } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import {
    Building2,
    ChevronDown,
    Eye,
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
import Select from '@/components/Select';
import SignaturePad from '@/components/SignaturePad';
import type { Paginated } from '@/types';

interface KunjunganRow {
    id: number;
    nama_teknisi: string;
    nama_perusahaan: string;
    tujuan_kunjungan: string;
    pic_perusahaan: string;
    keterangan_kunjungan: string;
    tanggal_kunjungan: string;
    paraf_teknisi: string | null;
    paraf_pic: string | null;
}

interface Props {
    records: Paginated<KunjunganRow>;
    filters: {
        search: string;
        dari_tanggal: string;
        sampai_tanggal: string;
        bulan: string;
        tahun: string;
        per_page: number;
    };
}

const BULAN_OPTIONS = [
    { value: '', label: 'Semua Bulan' },
    { value: '1', label: 'Januari' },
    { value: '2', label: 'Februari' },
    { value: '3', label: 'Maret' },
    { value: '4', label: 'April' },
    { value: '5', label: 'Mei' },
    { value: '6', label: 'Juni' },
    { value: '7', label: 'Juli' },
    { value: '8', label: 'Agustus' },
    { value: '9', label: 'September' },
    { value: '10', label: 'Oktober' },
    { value: '11', label: 'November' },
    { value: '12', label: 'Desember' },
];

const currentYear = new Date().getFullYear();
const TAHUN_OPTIONS = [
    { value: '', label: 'Semua Tahun' },
    ...Array.from({ length: 6 }, (_, i) => {
        const y = String(currentYear - i);
        return { value: y, label: y };
    }),
];

const formatDate = (val?: string | null) => {
    if (!val) return '-';
    const d = new Date(val);
    if (Number.isNaN(d.getTime())) return val;
    return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

const emptyForm = () => ({
    nama_teknisi: '',
    nama_perusahaan: '',
    tujuan_kunjungan: '',
    tanggal_kunjungan: new Date().toISOString().slice(0, 10),
    pic_perusahaan: '',
    keterangan_kunjungan: '',
    paraf_teknisi: '',
    paraf_pic: '',
});

export default function KunjunganPerusahaans({ records, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [showFilters, setShowFilters] = useState(
        Boolean(filters.dari_tanggal || filters.sampai_tanggal || filters.bulan || filters.tahun)
    );
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<KunjunganRow | null>(null);
    const [viewing, setViewing] = useState<KunjunganRow | null>(null);

    const form = useForm(emptyForm());

    const activeFilterCount = [filters.dari_tanggal, filters.sampai_tanggal, filters.bulan, filters.tahun].filter(Boolean).length;

    const applyFilters = (overrides: Record<string, string | number>) => {
        router.get(
            '/kunjungan-perusahaan',
            {
                search,
                dari_tanggal: filters.dari_tanggal,
                sampai_tanggal: filters.sampai_tanggal,
                bulan: filters.bulan,
                tahun: filters.tahun,
                per_page: filters.per_page,
                ...overrides,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const resetFilters = () => {
        setSearch('');
        router.get('/kunjungan-perusahaan', { per_page: filters.per_page }, { preserveState: true, replace: true });
    };

    const openCreate = () => {
        setEditing(null);
        form.setData(emptyForm());
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (row: KunjunganRow) => {
        setEditing(row);
        form.setData({
            nama_teknisi: row.nama_teknisi || '',
            nama_perusahaan: row.nama_perusahaan || '',
            tujuan_kunjungan: row.tujuan_kunjungan || '',
            tanggal_kunjungan: row.tanggal_kunjungan ? row.tanggal_kunjungan.slice(0, 10) : '',
            pic_perusahaan: row.pic_perusahaan || '',
            keterangan_kunjungan: row.keterangan_kunjungan || '',
            paraf_teknisi: row.paraf_teknisi || '',
            paraf_pic: row.paraf_pic || '',
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submitForm = (e: FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.put(`/kunjungan-perusahaan/${editing.id}`, {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post('/kunjungan-perusahaan', {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        }
    };

    const handleDelete = async (row: KunjunganRow) => {
        if (!(await confirmAction(`Hapus kunjungan ke "${row.nama_perusahaan}"?`))) return;
        router.delete(`/kunjungan-perusahaan/${row.id}`, { preserveScroll: true });
    };

    const handleBulkDelete = async () => {
        if (selectedIds.length === 0) return;
        if (!(await confirmAction(`Hapus ${selectedIds.length} data kunjungan yang dipilih?`))) return;
        router.post(
            '/kunjungan-perusahaan/bulk-delete',
            { ids: selectedIds },
            { preserveScroll: true, onSuccess: () => setSelectedIds([]) }
        );
    };

    const allChecked = records.data.length > 0 && records.data.every((r) => selectedIds.includes(r.id));

    return (
        <AppLayout title="Kunjungan Perusahaan">
            <Head title="Daftar Kunjungan Perusahaan" />

            <div className="space-y-4">
                <div className="arcade-card">
                    {/* Card Header */}
                    <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-[15px] font-semibold text-[#111827]">
                                Daftar Kunjungan Perusahaan
                            </h2>
                            <p className="mt-0.5 text-xs text-[#70747d]">
                                Kelola riwayat kunjungan teknisi ke perusahaan lengkap dengan paraf digital Teknisi &amp; PIC.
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
                                Tambah Data Kunjungan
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
                                className="flex items-center gap-2 flex-1 min-w-[220px] max-w-sm"
                            >
                                <div className="relative flex-1">
                                    <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-[#70747d]" />
                                    <input
                                        type="text"
                                        value={search}
                                        onChange={(e) => setSearch(e.target.value)}
                                        placeholder="Cari teknisi, perusahaan, tujuan, PIC..."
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
                                    <span>Filter Tanggal</span>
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
                                        className="arcade-btn-ghost h-9 px-3 rounded-[10px] text-xs text-rose-600 inline-flex items-center gap-1"
                                    >
                                        <X className="h-3.5 w-3.5" />
                                        Reset
                                    </button>
                                )}
                            </div>
                        </div>

                        {showFilters && (
                            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 pt-2 border-t border-[#e5e7eb]">
                                <div>
                                    <label className="block text-[11px] font-medium text-[#70747d] mb-1">Dari Tanggal</label>
                                    <input
                                        type="date"
                                        value={filters.dari_tanggal}
                                        onChange={(e) => applyFilters({ dari_tanggal: e.target.value })}
                                        className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                    />
                                </div>
                                <div>
                                    <label className="block text-[11px] font-medium text-[#70747d] mb-1">Sampai Tanggal</label>
                                    <input
                                        type="date"
                                        value={filters.sampai_tanggal}
                                        onChange={(e) => applyFilters({ sampai_tanggal: e.target.value })}
                                        className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                    />
                                </div>
                                <div>
                                    <label className="block text-[11px] font-medium text-[#70747d] mb-1">Bulan</label>
                                    <Select
                                        size="sm"
                                        value={filters.bulan}
                                        onChange={(v) => applyFilters({ bulan: v })}
                                        options={BULAN_OPTIONS}
                                    />
                                </div>
                                <div>
                                    <label className="block text-[11px] font-medium text-[#70747d] mb-1">Tahun</label>
                                    <Select
                                        size="sm"
                                        align="right"
                                        searchable={false}
                                        value={filters.tahun}
                                        onChange={(v) => applyFilters({ tahun: v })}
                                        options={TAHUN_OPTIONS}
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
                                            onChange={() =>
                                                setSelectedIds(allChecked ? [] : records.data.map((r) => r.id))
                                            }
                                            className="rounded border-[#d9dadc] text-[#2142e7]"
                                        />
                                    </th>
                                    <th className="px-3 py-3 text-center font-semibold">Nama Teknisi</th>
                                    <th className="px-3 py-3 text-center font-semibold">Nama Perusahaan</th>
                                    <th className="px-3 py-3 text-center font-semibold">Tujuan Kunjungan</th>
                                    <th className="px-3 py-3 text-center font-semibold">Tanggal</th>
                                    <th className="px-3 py-3 text-center font-semibold">PIC Perusahaan</th>
                                    <th className="px-4 py-3 text-center font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e5e7eb]">
                                {records.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={7} className="px-4 py-12 text-center text-[#70747d]">
                                            Belum ada data kunjungan perusahaan.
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
                                                {row.nama_teknisi}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563]">
                                                {row.nama_perusahaan}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563] max-w-[200px]">
                                                <span className="block mx-auto truncate">{row.tujuan_kunjungan}</span>
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563] whitespace-nowrap">
                                                {formatDate(row.tanggal_kunjungan)}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563]">
                                                {row.pic_perusahaan}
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
                title={editing ? 'Edit Kunjungan Perusahaan' : 'Tambah Data Kunjungan'}
                subtitle="Detail teknisi, perusahaan tujuan, hasil kunjungan, dan paraf pengesahan"
                maxWidth="2xl"
                footer={
                    <div className="flex items-center justify-end gap-2">
                        <button type="button" onClick={() => setModalOpen(false)} className="arcade-btn-ghost h-9 px-4 text-xs">
                            Batal
                        </button>
                        <button
                            type="submit"
                            form="kunjungan-form"
                            disabled={form.processing}
                            className="arcade-btn-primary h-9 px-4 text-xs"
                        >
                            {form.processing ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Simpan Kunjungan'}
                        </button>
                    </div>
                }
            >
                <form id="kunjungan-form" onSubmit={submitForm} className="space-y-4">
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3.5">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <Building2 className="h-4 w-4 text-[#2142e7]" />
                            <span>Informasi Kunjungan</span>
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Nama Teknisi *</label>
                                <input type="text" required value={form.data.nama_teknisi} onChange={(e) => form.setData('nama_teknisi', e.target.value)} placeholder="Nama teknisi bertugas" className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Nama Perusahaan *</label>
                                <input type="text" required value={form.data.nama_perusahaan} onChange={(e) => form.setData('nama_perusahaan', e.target.value)} placeholder="Nama perusahaan tujuan" className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Tujuan Kunjungan *</label>
                                <input type="text" required value={form.data.tujuan_kunjungan} onChange={(e) => form.setData('tujuan_kunjungan', e.target.value)} placeholder="Tujuan kunjungan" className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Tanggal Kunjungan *</label>
                                <input type="date" required value={form.data.tanggal_kunjungan} onChange={(e) => form.setData('tanggal_kunjungan', e.target.value)} className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                        </div>
                    </div>

                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3.5">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <FileText className="h-4 w-4 text-[#2142e7]" />
                            <span>Detail &amp; Catatan Kunjungan</span>
                        </div>
                        <div className="space-y-3">
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">PIC Perusahaan *</label>
                                <input type="text" required value={form.data.pic_perusahaan} onChange={(e) => form.setData('pic_perusahaan', e.target.value)} placeholder="Nama PIC perusahaan" className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Keterangan / Catatan Kunjungan *</label>
                                <textarea rows={3} required value={form.data.keterangan_kunjungan} onChange={(e) => form.setData('keterangan_kunjungan', e.target.value)} placeholder="Rincian pekerjaan atau hasil kunjungan" className="w-full rounded-[12px] border border-[#e5e7eb] bg-white p-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                        </div>
                    </div>

                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3.5">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <Pencil className="h-4 w-4 text-[#2142e7]" />
                            <span>Verifikasi &amp; Paraf</span>
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <SignaturePad
                                    label="Paraf Teknisi On Site"
                                    required
                                    value={form.data.paraf_teknisi}
                                    onChange={(val) => form.setData('paraf_teknisi', val)}
                                />
                                {form.errors.paraf_teknisi && (
                                    <p className="mt-1 text-[11px] text-rose-600">{form.errors.paraf_teknisi}</p>
                                )}
                            </div>
                            <div>
                                <SignaturePad
                                    label="Paraf PIC Perusahaan"
                                    required
                                    value={form.data.paraf_pic}
                                    onChange={(val) => form.setData('paraf_pic', val)}
                                />
                                {form.errors.paraf_pic && (
                                    <p className="mt-1 text-[11px] text-rose-600">{form.errors.paraf_pic}</p>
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
                title={viewing?.nama_perusahaan ?? 'Detail Kunjungan'}
                subtitle={viewing ? `Teknisi: ${viewing.nama_teknisi} · ${formatDate(viewing.tanggal_kunjungan)}` : ''}
                maxWidth="xl"
                footer={
                    viewing && (
                        <div className="flex items-center justify-end gap-2">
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
                    )
                }
            >
                {viewing && (
                    <div className="space-y-4">
                        <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                            <dl className="divide-y divide-[#e5e7eb] text-xs">
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Tujuan Kunjungan</dt>
                                    <dd className="col-span-2 text-[#111827]">{viewing.tujuan_kunjungan}</dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">PIC Perusahaan</dt>
                                    <dd className="col-span-2 text-[#111827]">{viewing.pic_perusahaan}</dd>
                                </div>
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Catatan</dt>
                                    <dd className="col-span-2 text-[#4b5563] whitespace-pre-wrap">{viewing.keterangan_kunjungan}</dd>
                                </div>
                            </dl>
                        </div>

                        <div className="grid grid-cols-2 gap-3">
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-white p-3 text-center">
                                <div className="text-[11px] font-medium text-[#70747d] mb-2">Paraf Teknisi</div>
                                {viewing.paraf_teknisi ? (
                                    <img src={viewing.paraf_teknisi} alt="Paraf Teknisi" className="h-24 mx-auto object-contain" />
                                ) : (
                                    <span className="text-xs text-[#70747d]">-</span>
                                )}
                            </div>
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-white p-3 text-center">
                                <div className="text-[11px] font-medium text-[#70747d] mb-2">Paraf PIC Perusahaan</div>
                                {viewing.paraf_pic ? (
                                    <img src={viewing.paraf_pic} alt="Paraf PIC" className="h-24 mx-auto object-contain" />
                                ) : (
                                    <span className="text-xs text-[#70747d]">-</span>
                                )}
                            </div>
                        </div>
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
