import { Head, router, useForm } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import {
    Building2,
    Eye,
    FileText,
    MessageSquare,
    Pencil,
    Plus,
    Search,
    Trash2,
    Users,
    X,
} from '@/components/icons';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Modal from '@/components/Modal';
import MultiSelect from '@/components/MultiSelect';
import Pagination from '@/components/Pagination';
import Select from '@/components/Select';
import type { Paginated } from '@/types';

interface PicItem {
    name: string;
}

interface VisitRow {
    id: number;
    type: 'internal' | 'external';
    pic_internal: PicItem[] | null;
    pic_external: PicItem[] | null;
    nama_perusahaan: string | null;
    upload_ktp: string[] | null;
    tujuan_kunjungan: string;
    lokasi_datacenter: string;
    nama_rack: string[] | null;
    tanggal_kunjungan: string;
    catatan_kunjungan: string | null;
    status_kunjungan: 'pending' | 'approved' | 'rejected';
}

interface Props {
    records: Paginated<VisitRow>;
    filters: {
        search: string;
        type: string;
        status_kunjungan: string;
        lokasi_datacenter: string;
        per_page: number;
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
const TUJUAN_LABELS: Record<string, string> = {
    install: 'Install Perangkat',
    cabut: 'Cabut Perangkat',
    troubleshoot: 'Troubleshooting',
    audit: 'Audit Rack',
    lainnya: 'Lainnya',
};

const TUJUAN_OPTIONS = Object.entries(TUJUAN_LABELS).map(([value, label]) => ({ value, label }));

const statusBadgeClass = (status: string) => {
    switch (status) {
        case 'approved':
            return 'bg-emerald-50 text-emerald-700 border border-emerald-200';
        case 'rejected':
            return 'bg-rose-50 text-rose-700 border border-rose-200';
        default:
            return 'bg-amber-50 text-amber-700 border border-amber-200';
    }
};

const statusDotClass = (status: string) => {
    switch (status) {
        case 'approved':
            return 'bg-emerald-500';
        case 'rejected':
            return 'bg-rose-500';
        default:
            return 'bg-amber-500';
    }
};

const formatDate = (val?: string | null) => {
    if (!val) return '-';
    const d = new Date(val);
    if (Number.isNaN(d.getTime())) return val;
    return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

const emptyForm = () => ({
    type: 'internal' as 'internal' | 'external',
    nama_perusahaan: 'PT Global Media Data Prima',
    tujuan_kunjungan: 'install',
    lokasi_datacenter: 'IDC-3D',
    nama_rack: [] as string[],
    tanggal_kunjungan: new Date().toISOString().slice(0, 10),
    pic_internal: [{ name: '' }, { name: '' }] as PicItem[],
    pic_external: [{ name: '' }] as PicItem[],
    existing_ktp: [] as string[],
    upload_ktp_files: [] as File[],
    catatan_kunjungan: '',
    status_kunjungan: 'pending' as 'pending' | 'approved' | 'rejected',
});

export default function DataCenterVisits({ records, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<VisitRow | null>(null);
    const [viewing, setViewing] = useState<VisitRow | null>(null);
    const [sendingWaId, setSendingWaId] = useState<number | null>(null);

    const form = useForm(emptyForm());

    const applyFilters = (overrides: Record<string, string | number>) => {
        router.get(
            '/data-center-visits',
            {
                search,
                type: filters.type,
                status_kunjungan: filters.status_kunjungan,
                lokasi_datacenter: filters.lokasi_datacenter,
                per_page: filters.per_page,
                ...overrides,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const resetFilters = () => {
        setSearch('');
        router.get('/data-center-visits', { per_page: filters.per_page }, { preserveState: true, replace: true });
    };

    const openCreate = () => {
        setEditing(null);
        form.setData(emptyForm());
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (row: VisitRow) => {
        setEditing(row);
        const picInt = Array.isArray(row.pic_internal) && row.pic_internal.length > 0 ? row.pic_internal : [{ name: '' }];
        const picExt = Array.isArray(row.pic_external) && row.pic_external.length > 0 ? row.pic_external : [{ name: '' }];
        form.setData({
            type: row.type || 'internal',
            nama_perusahaan: row.nama_perusahaan || (row.type === 'internal' ? 'PT Global Media Data Prima' : ''),
            tujuan_kunjungan: row.tujuan_kunjungan || 'install',
            lokasi_datacenter: row.lokasi_datacenter || 'IDC-3D',
            nama_rack: Array.isArray(row.nama_rack) ? row.nama_rack : [],
            tanggal_kunjungan: row.tanggal_kunjungan ? row.tanggal_kunjungan.slice(0, 10) : '',
            pic_internal: picInt,
            pic_external: picExt,
            existing_ktp: Array.isArray(row.upload_ktp) ? row.upload_ktp : [],
            upload_ktp_files: [],
            catatan_kunjungan: row.catatan_kunjungan || '',
            status_kunjungan: row.status_kunjungan || 'pending',
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submitForm = (e: FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.post(`/data-center-visits/${editing.id}`, {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post('/data-center-visits', {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        }
    };

    const handleSendWa = async (row: VisitRow) => {
        if (!(await confirmAction('Kirim pesan WhatsApp berisi link Approve dan Reject kepada nomor yang dikonfigurasi?'))) return;
        setSendingWaId(row.id);
        router.post(
            `/data-center-visits/${row.id}/send-wa`,
            {},
            {
                preserveScroll: true,
                onFinish: () => setSendingWaId(null),
            }
        );
    };

    const handleDelete = async (row: VisitRow) => {
        if (!(await confirmAction(`Hapus kunjungan "${row.nama_perusahaan || row.type}"?`))) return;
        router.delete(`/data-center-visits/${row.id}`, { preserveScroll: true });
    };

    const handleBulkDelete = async () => {
        if (selectedIds.length === 0) return;
        if (!(await confirmAction(`Hapus ${selectedIds.length} data kunjungan yang dipilih?`))) return;
        router.post(
            '/data-center-visits/bulk-delete',
            { ids: selectedIds },
            { preserveScroll: true, onSuccess: () => setSelectedIds([]) }
        );
    };

    const hasActiveFilters = Boolean(filters.search || filters.type || filters.status_kunjungan || filters.lokasi_datacenter);
    const allChecked = records.data.length > 0 && records.data.every((r) => selectedIds.includes(r.id));

    return (
        <AppLayout title="Data Center Visit">
            <Head title="Data Center Visit" />

            <div className="space-y-4">
                <div className="arcade-card">
                    {/* Card Header */}
                    <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-[15px] font-semibold text-[#111827]">
                                Data Center Visits
                            </h2>
                            <p className="mt-0.5 text-xs text-[#70747d]">
                                Daftar kunjungan ke data center internal maupun eksternal beserta approval WA dan surat tugas PDF.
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
                                Buat Kunjungan Data Center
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
                                    placeholder="Cari perusahaan, PIC, catatan..."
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
                                    value={filters.type}
                                    onChange={(v) => applyFilters({ type: v })}
                                    options={[
                                        { value: '', label: 'Semua Tipe' },
                                        { value: 'internal', label: 'Internal' },
                                        { value: 'external', label: 'External' },
                                    ]}
                                />
                            </div>
                            <div className="w-[140px]">
                                <Select
                                    size="sm"
                                    searchable={false}
                                    value={filters.status_kunjungan}
                                    onChange={(v) => applyFilters({ status_kunjungan: v })}
                                    options={[
                                        { value: '', label: 'Semua Status' },
                                        { value: 'pending', label: 'Pending' },
                                        { value: 'approved', label: 'Approved' },
                                        { value: 'rejected', label: 'Rejected' },
                                    ]}
                                />
                            </div>
                            <div className="w-[140px]">
                                <Select
                                    size="sm"
                                    align="right"
                                    searchable={false}
                                    value={filters.lokasi_datacenter}
                                    onChange={(v) => applyFilters({ lokasi_datacenter: v })}
                                    options={[
                                        { value: '', label: 'Semua Lokasi' },
                                        ...DC_OPTIONS.map((dc) => ({ value: dc, label: dc })),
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
                                    <th className="px-3 py-3 text-center font-semibold">Tipe</th>
                                    <th className="px-3 py-3 text-center font-semibold">Perusahaan</th>
                                    <th className="px-3 py-3 text-center font-semibold">Tujuan</th>
                                    <th className="px-3 py-3 text-center font-semibold">Lokasi</th>
                                    <th className="px-3 py-3 text-center font-semibold">Rack</th>
                                    <th className="px-3 py-3 text-center font-semibold">Tanggal</th>
                                    <th className="px-3 py-3 text-center font-semibold">PIC Internal</th>
                                    <th className="px-3 py-3 text-center font-semibold">PIC External</th>
                                    <th className="px-3 py-3 text-center font-semibold">Status</th>
                                    <th className="px-4 py-3 text-center font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e5e7eb]">
                                {records.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={11} className="px-4 py-12 text-center text-[#70747d]">
                                            Belum ada data kunjungan Data Center.
                                        </td>
                                    </tr>
                                ) : (
                                    records.data.map((row) => {
                                        const picInt = (row.pic_internal ?? []).map((p) => p.name).filter(Boolean).join(', ');
                                        const picExt = (row.pic_external ?? []).map((p) => p.name).filter(Boolean).join(', ');
                                        return (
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
                                                <td className="px-3 py-3 text-center font-medium text-[#111827] capitalize">
                                                    {row.type}
                                                </td>
                                                <td className="px-3 py-3 text-center text-[#4b5563] max-w-[180px]">
                                                    <span className="block mx-auto truncate">{row.nama_perusahaan || '-'}</span>
                                                </td>
                                                <td className="px-3 py-3 text-center text-[#4b5563]">
                                                    {TUJUAN_LABELS[row.tujuan_kunjungan] ?? row.tujuan_kunjungan}
                                                </td>
                                                <td className="px-3 py-3 text-center text-[#4b5563]">
                                                    {row.lokasi_datacenter}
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
                                                <td className="px-3 py-3 text-center text-[#4b5563] whitespace-nowrap">
                                                    {formatDate(row.tanggal_kunjungan)}
                                                </td>
                                                <td className="px-3 py-3 text-center text-[#4b5563] max-w-[150px]">
                                                    <span className="block mx-auto truncate">{picInt || '-'}</span>
                                                </td>
                                                <td className="px-3 py-3 text-center text-[#4b5563] max-w-[150px]">
                                                    <span className="block mx-auto truncate">{picExt || '-'}</span>
                                                </td>
                                                <td className="px-3 py-3 text-center">
                                                    <span
                                                        className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold capitalize ${statusBadgeClass(row.status_kunjungan)}`}
                                                    >
                                                        <span className={`h-1.5 w-1.5 rounded-full ${statusDotClass(row.status_kunjungan)}`} />
                                                        {row.status_kunjungan}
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
                                                        {row.status_kunjungan === 'pending' && (
                                                            <button
                                                                type="button"
                                                                disabled={sendingWaId === row.id}
                                                                onClick={() => handleSendWa(row)}
                                                                title="Kirim Approval WA"
                                                                className="rounded-lg px-2 py-1 text-[10px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 inline-flex items-center gap-1 disabled:opacity-50"
                                                            >
                                                                <MessageSquare className="h-3 w-3" />
                                                                WA
                                                            </button>
                                                        )}
                                                        {row.status_kunjungan === 'approved' && (
                                                            <>
                                                                <a
                                                                    href={`/print-surat-tugas-gmdp/${row.id}`}
                                                                    target="_blank"
                                                                    rel="noreferrer"
                                                                    title="Surat Tugas GMDP"
                                                                    className="rounded-lg px-1.5 py-1 text-[10px] font-semibold text-[#2142e7] hover:bg-[#2142e7]/10 inline-flex items-center gap-0.5"
                                                                >
                                                                    <FileText className="h-3.5 w-3.5" />
                                                                    GMDP
                                                                </a>
                                                                <a
                                                                    href={`/print-surat-tugas-gmis/${row.id}`}
                                                                    target="_blank"
                                                                    rel="noreferrer"
                                                                    title="Surat Tugas GMIS"
                                                                    className="rounded-lg px-1.5 py-1 text-[10px] font-semibold text-[#4b5563] hover:bg-[#f3f4f6]"
                                                                >
                                                                    GMIS
                                                                </a>
                                                            </>
                                                        )}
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
                title={editing ? 'Edit Kunjungan Data Center' : 'Buat Kunjungan Data Center'}
                subtitle="Formulir kunjungan ke data center internal maupun eksternal"
                maxWidth="2xl"
                footer={
                    <div className="flex items-center justify-end gap-2">
                        <button
                            type="button"
                            onClick={() => setModalOpen(false)}
                            className="arcade-btn-ghost h-9 px-4 text-xs"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            form="dc-visit-form"
                            disabled={form.processing}
                            className="arcade-btn-primary h-9 px-4 text-xs"
                        >
                            {form.processing ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Simpan Kunjungan'}
                        </button>
                    </div>
                }
            >
                <form id="dc-visit-form" onSubmit={submitForm} className="space-y-4">
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-4">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <Building2 className="h-4 w-4 text-[#2142e7]" />
                            <span>Informasi Kunjungan</span>
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Tipe Kunjungan *</label>
                                <Select
                                    searchable={false}
                                    value={form.data.type}
                                    onChange={(v) => {
                                        const next = v as 'internal' | 'external';
                                        form.setData((prev) => ({
                                            ...prev,
                                            type: next,
                                            nama_perusahaan: next === 'internal' ? 'PT Global Media Data Prima' : '',
                                        }));
                                    }}
                                    options={[
                                        { value: 'internal', label: 'Internal' },
                                        { value: 'external', label: 'External' },
                                    ]}
                                />
                            </div>

                            {form.data.type === 'external' && (
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Nama Perusahaan *</label>
                                    <input
                                        type="text"
                                        required
                                        value={form.data.nama_perusahaan}
                                        onChange={(e) => form.setData('nama_perusahaan', e.target.value)}
                                        placeholder="Masukkan nama perusahaan"
                                        className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                    />
                                </div>
                            )}

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Tujuan Kunjungan *</label>
                                <Select
                                    searchable={false}
                                    value={form.data.tujuan_kunjungan}
                                    onChange={(v) => form.setData('tujuan_kunjungan', v)}
                                    options={TUJUAN_OPTIONS}
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Tanggal Kunjungan *</label>
                                <input
                                    type="date"
                                    required
                                    value={form.data.tanggal_kunjungan}
                                    onChange={(e) => form.setData('tanggal_kunjungan', e.target.value)}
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
                                            onClick={() =>
                                                form.setData((prev) => ({
                                                    ...prev,
                                                    lokasi_datacenter: dc,
                                                    nama_rack: [],
                                                }))
                                            }
                                            className={`h-8 rounded-[8px] text-[11px] font-semibold transition-all ${
                                                form.data.lokasi_datacenter === dc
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
                                    options={RACKS_BY_DC[form.data.lokasi_datacenter] ?? []}
                                    placeholder="Pilih satu atau lebih rack..."
                                />
                            </div>
                        </div>
                    </div>

                    {/* PIC Repeaters */}
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-4">
                        <div className="flex items-center justify-between">
                            <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                                <Users className="h-4 w-4 text-[#2142e7]" />
                                <span>PIC Internal * (Min. 1 orang)</span>
                            </div>
                            <button
                                type="button"
                                onClick={() =>
                                    form.setData('pic_internal', [...form.data.pic_internal, { name: '' }])
                                }
                                className="arcade-btn-ghost h-8 px-2.5 text-[11px] inline-flex items-center gap-1"
                            >
                                <Plus className="h-3.5 w-3.5" />
                                Tambahkan PIC
                            </button>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            {form.data.pic_internal.map((pic, idx) => (
                                <div key={idx} className="flex items-center gap-1.5">
                                    <input
                                        type="text"
                                        required
                                        value={pic.name}
                                        onChange={(e) => {
                                            const copy = [...form.data.pic_internal];
                                            copy[idx] = { name: e.target.value };
                                            form.setData('pic_internal', copy);
                                        }}
                                        placeholder={`Nama PIC internal #${idx + 1}`}
                                        className="h-10 flex-1 rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                    />
                                    {form.data.pic_internal.length > 1 && (
                                        <button
                                            type="button"
                                            onClick={() =>
                                                form.setData(
                                                    'pic_internal',
                                                    form.data.pic_internal.filter((_, i) => i !== idx)
                                                )
                                            }
                                            className="h-10 w-10 rounded-[10px] border border-[#e5e7eb] bg-white text-rose-600 hover:bg-rose-50 flex items-center justify-center shrink-0"
                                        >
                                            <Trash2 className="h-3.5 w-3.5" />
                                        </button>
                                    )}
                                </div>
                            ))}
                        </div>

                        {form.data.type === 'external' && (
                            <div className="pt-3 border-t border-[#e5e7eb] space-y-3">
                                <div className="flex items-center justify-between">
                                    <span className="text-xs font-semibold text-[#111827]">PIC External</span>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            form.setData('pic_external', [...form.data.pic_external, { name: '' }])
                                        }
                                        className="arcade-btn-ghost h-8 px-2.5 text-[11px] inline-flex items-center gap-1"
                                    >
                                        <Plus className="h-3.5 w-3.5" />
                                        Tambahkan PIC External
                                    </button>
                                </div>

                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    {form.data.pic_external.map((pic, idx) => (
                                        <div key={idx} className="flex items-center gap-1.5">
                                            <input
                                                type="text"
                                                required
                                                value={pic.name}
                                                onChange={(e) => {
                                                    const copy = [...form.data.pic_external];
                                                    copy[idx] = { name: e.target.value };
                                                    form.setData('pic_external', copy);
                                                }}
                                                placeholder={`Nama PIC external #${idx + 1}`}
                                                className="h-10 flex-1 rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                            />
                                            {form.data.pic_external.length > 1 && (
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        form.setData(
                                                            'pic_external',
                                                            form.data.pic_external.filter((_, i) => i !== idx)
                                                        )
                                                    }
                                                    className="h-10 w-10 rounded-[10px] border border-[#e5e7eb] bg-white text-rose-600 hover:bg-rose-50 flex items-center justify-center shrink-0"
                                                >
                                                    <Trash2 className="h-3.5 w-3.5" />
                                                </button>
                                            )}
                                        </div>
                                    ))}
                                </div>

                                <div className="pt-2">
                                    <label className="block text-xs font-medium text-[#374151] mb-1">
                                        Upload KTP / ID Card (Bisa beberapa gambar)
                                    </label>
                                    <input
                                        type="file"
                                        accept="image/*"
                                        multiple
                                        onChange={(e) =>
                                            form.setData('upload_ktp_files', Array.from(e.target.files ?? []))
                                        }
                                        className="w-full"
                                    />
                                    {form.data.existing_ktp.length > 0 && (
                                        <div className="mt-2 flex flex-wrap gap-2">
                                            {form.data.existing_ktp.map((path) => (
                                                <div
                                                    key={path}
                                                    className="relative rounded-lg border border-[#e5e7eb] bg-white p-1"
                                                >
                                                    <img
                                                        src={`/storage/${path}`}
                                                        alt="KTP"
                                                        className="h-16 w-24 object-cover rounded"
                                                    />
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            form.setData(
                                                                'existing_ktp',
                                                                form.data.existing_ktp.filter((p) => p !== path)
                                                            )
                                                        }
                                                        className="absolute -top-1.5 -right-1.5 h-5 w-5 rounded-full bg-rose-600 text-white flex items-center justify-center"
                                                    >
                                                        <X className="h-3 w-3" />
                                                    </button>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            </div>
                        )}

                        <div className="grid grid-cols-1 md:grid-cols-3 gap-3.5 pt-2 border-t border-[#e5e7eb]">
                            <div className={editing ? 'md:col-span-2' : 'md:col-span-3'}>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Catatan Kunjungan</label>
                                <input
                                    type="text"
                                    value={form.data.catatan_kunjungan}
                                    onChange={(e) => form.setData('catatan_kunjungan', e.target.value)}
                                    placeholder="Masukkan catatan kunjungan..."
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            {editing && (
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Status Kunjungan</label>
                                    <Select
                                        searchable={false}
                                        value={form.data.status_kunjungan}
                                        onChange={(v) => form.setData('status_kunjungan', v as 'pending' | 'approved' | 'rejected')}
                                        options={[
                                            { value: 'pending', label: 'Pending' },
                                            { value: 'approved', label: 'Approved' },
                                            { value: 'rejected', label: 'Rejected' },
                                        ]}
                                    />
                                </div>
                            )}
                        </div>
                    </div>
                </form>
            </Modal>

            {/* View Detail Modal */}
            <Modal
                open={Boolean(viewing)}
                onClose={() => setViewing(null)}
                title={viewing?.nama_perusahaan || 'Detail Kunjungan Data Center'}
                subtitle={viewing ? `${viewing.type.toUpperCase()} · ${TUJUAN_LABELS[viewing.tujuan_kunjungan] ?? viewing.tujuan_kunjungan}` : ''}
                headerBadge={
                    viewing ? (
                        <span
                            className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold capitalize ${statusBadgeClass(viewing.status_kunjungan)}`}
                        >
                            <span className={`h-1.5 w-1.5 rounded-full ${statusDotClass(viewing.status_kunjungan)}`} />
                            {viewing.status_kunjungan}
                        </span>
                    ) : undefined
                }
                maxWidth="xl"
                footer={
                    viewing && (
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div className="flex items-center gap-2">
                                {viewing.status_kunjungan === 'pending' && (
                                    <button
                                        type="button"
                                        onClick={() => handleSendWa(viewing)}
                                        className="arcade-btn-ghost h-9 px-3 text-xs inline-flex items-center gap-1.5 text-emerald-700"
                                    >
                                        <MessageSquare className="h-3.5 w-3.5" />
                                        Kirim Approval WA
                                    </button>
                                )}
                                {viewing.status_kunjungan === 'approved' && (
                                    <>
                                        <a
                                            href={`/print-surat-tugas-gmdp/${viewing.id}`}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="arcade-btn-ghost h-9 px-3 text-xs inline-flex items-center gap-1.5"
                                        >
                                            <FileText className="h-3.5 w-3.5 text-[#2142e7]" />
                                            Surat Tugas GMDP
                                        </a>
                                        <a
                                            href={`/print-surat-tugas-gmis/${viewing.id}`}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="arcade-btn-ghost h-9 px-3 text-xs inline-flex items-center gap-1.5"
                                        >
                                            <FileText className="h-3.5 w-3.5" />
                                            Surat Tugas GMIS
                                        </a>
                                    </>
                                )}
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
                                    Edit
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
                        <div className="grid grid-cols-3 gap-2.5">
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3">
                                <div className="text-[11px] text-[#70747d]">Lokasi DC</div>
                                <div className="mt-1 text-xs font-semibold text-[#111827]">{viewing.lokasi_datacenter}</div>
                            </div>
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3">
                                <div className="text-[11px] text-[#70747d]">Tanggal</div>
                                <div className="mt-1 text-xs font-semibold text-[#111827]">{formatDate(viewing.tanggal_kunjungan)}</div>
                            </div>
                            <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3">
                                <div className="text-[11px] text-[#70747d]">Rack</div>
                                <div className="mt-1 text-xs font-semibold text-[#111827] truncate">
                                    {(viewing.nama_rack ?? []).join(', ') || '-'}
                                </div>
                            </div>
                        </div>

                        <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                            <dl className="divide-y divide-[#e5e7eb] text-xs">
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">PIC Internal</dt>
                                    <dd className="col-span-2 text-[#111827]">
                                        {(viewing.pic_internal ?? []).map((p) => p.name).filter(Boolean).join(', ') || '-'}
                                    </dd>
                                </div>
                                {viewing.type === 'external' && (
                                    <div className="grid grid-cols-3 px-4 py-2.5">
                                        <dt className="text-[#70747d]">PIC External</dt>
                                        <dd className="col-span-2 text-[#111827]">
                                            {(viewing.pic_external ?? []).map((p) => p.name).filter(Boolean).join(', ') || '-'}
                                        </dd>
                                    </div>
                                )}
                                <div className="grid grid-cols-3 px-4 py-2.5">
                                    <dt className="text-[#70747d]">Catatan</dt>
                                    <dd className="col-span-2 text-[#4b5563]">{viewing.catatan_kunjungan || '-'}</dd>
                                </div>
                            </dl>
                        </div>

                        {(viewing.upload_ktp ?? []).length > 0 && (
                            <div className="space-y-2">
                                <div className="text-xs font-semibold text-[#111827]">Lampiran KTP / ID Card</div>
                                <div className="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                                    {(viewing.upload_ktp ?? []).map((path) => (
                                        <a
                                            key={path}
                                            href={`/storage/${path}`}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="block rounded-[12px] border border-[#e5e7eb] overflow-hidden hover:opacity-90"
                                        >
                                            <img
                                                src={`/storage/${path}`}
                                                alt="KTP"
                                                className="h-32 w-full object-cover"
                                            />
                                        </a>
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
