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
    Wrench,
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
}

interface PemutusanRow {
    id: number;
    no_surat?: string | null;
    hal?: string | null;
    tempat_surat?: string | null;
    tanggal_surat?: string | null;
    vendor_tujuan_id: number;
    vendor_layanan_id: number;
    vendor_tujuan?: VendorOption | null;
    vendor_layanan?: VendorOption | null;
    nama_pelanggan: string;
    nama_pemohon: string;
    jabatan_pemohon: string;
    perusahaan_pemohon: string;
    telp_pemohon: string;
    alamat_pemohon: string;
    jenis_layanan: string;
    kecepatan: string;
    tanggal_terminate: string;
    alasan: string;
    lokasi_pemasangan: string;
    sid_pelanggan: string | null;
    note: string | null;
}

interface Props {
    records: Paginated<PemutusanRow>;
    vendors: VendorOption[];
    filters: {
        search: string;
        per_page: number;
    };
}

const formatDate = (val?: string | null) => {
    if (!val) return '-';
    const d = new Date(val);
    if (Number.isNaN(d.getTime())) return val;
    return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
};

const emptyForm = () => ({
    vendor_tujuan_id: '',
    vendor_layanan_id: '',
    nama_pelanggan: '',
    nama_pemohon: 'Bravo Drajat Niti Totowibowo',
    jabatan_pemohon: 'Direktur',
    perusahaan_pemohon: 'PT. Global Media Data Prima',
    telp_pemohon: '027-15723699',
    alamat_pemohon:
        'Kawasan Bisnis Terpadu The Park, Jl Soekarno Blok.C, Madegondo, Grogol, Kabupaten Sukoharjo Provinsi Jawa Tengah',
    jenis_layanan: '',
    kecepatan: '',
    tanggal_terminate: '',
    alasan: '',
    lokasi_pemasangan: '',
    sid_pelanggan: '',
    note: '',
});

export default function PemutusanLayanans({ records, vendors, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<PemutusanRow | null>(null);
    const [viewing, setViewing] = useState<PemutusanRow | null>(null);
    const [showPemohon, setShowPemohon] = useState(false);

    const form = useForm(emptyForm());

    const applyFilters = (overrides: Record<string, string | number>) => {
        router.get(
            '/pemutusan-layanan',
            { search, per_page: filters.per_page, ...overrides },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const openCreate = () => {
        setEditing(null);
        setShowPemohon(false);
        form.setData(emptyForm());
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (row: PemutusanRow) => {
        setEditing(row);
        setShowPemohon(false);
        form.setData({
            vendor_tujuan_id: String(row.vendor_tujuan_id || ''),
            vendor_layanan_id: String(row.vendor_layanan_id || ''),
            nama_pelanggan: row.nama_pelanggan || '',
            nama_pemohon: row.nama_pemohon || 'Bravo Drajat Niti Totowibowo',
            jabatan_pemohon: row.jabatan_pemohon || 'Direktur',
            perusahaan_pemohon: row.perusahaan_pemohon || 'PT. Global Media Data Prima',
            telp_pemohon: row.telp_pemohon || '027-15723699',
            alamat_pemohon: row.alamat_pemohon || '',
            jenis_layanan: row.jenis_layanan || '',
            kecepatan: row.kecepatan || '',
            tanggal_terminate: row.tanggal_terminate ? row.tanggal_terminate.slice(0, 10) : '',
            alasan: row.alasan || '',
            lokasi_pemasangan: row.lokasi_pemasangan || '',
            sid_pelanggan: row.sid_pelanggan || '',
            note: row.note || '',
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submitForm = (e: FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.put(`/pemutusan-layanan/${editing.id}`, {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post('/pemutusan-layanan', {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        }
    };

    const handleDelete = async (row: PemutusanRow) => {
        if (!(await confirmAction(`Hapus surat pemutusan layanan "${row.nama_pelanggan}"?`))) return;
        router.delete(`/pemutusan-layanan/${row.id}`, { preserveScroll: true });
    };

    const handleBulkDelete = async () => {
        if (selectedIds.length === 0) return;
        if (!(await confirmAction(`Hapus ${selectedIds.length} surat pemutusan layanan yang dipilih?`))) return;
        router.post(
            '/pemutusan-layanan/bulk-delete',
            { ids: selectedIds },
            { preserveScroll: true, onSuccess: () => setSelectedIds([]) }
        );
    };

    const allChecked = records.data.length > 0 && records.data.every((r) => selectedIds.includes(r.id));

    return (
        <AppLayout title="Pemutusan Layanan">
            <Head title="Pemutusan Layanan Pelanggan" />

            <div className="space-y-4">
                <div className="arcade-card">
                    {/* Card Header */}
                    <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-[15px] font-semibold text-[#111827]">
                                Pemutusan Layanan Pelanggan
                            </h2>
                            <p className="mt-0.5 text-xs text-[#70747d]">
                                Daftar seluruh surat permohonan pemutusan layanan internet pelanggan GMDP beserta cetak PDF.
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
                                Buat Form Pemutusan Layanan
                            </button>
                        </div>
                    </div>

                    {/* Search Toolbar */}
                    <div className="px-5 py-3.5 bg-[#f9fafb]/60 border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-2.5">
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
                                    placeholder="Cari pelanggan, vendor, layanan, SID..."
                                    className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <button type="submit" className="arcade-btn-dark h-9 px-3.5 rounded-[10px] text-xs">
                                Cari
                            </button>
                            {filters.search && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSearch('');
                                        applyFilters({ search: '' });
                                    }}
                                    className="arcade-btn-ghost h-9 px-3 rounded-[10px] text-xs text-rose-600 inline-flex items-center gap-1"
                                >
                                    <X className="h-3.5 w-3.5" />
                                    Reset
                                </button>
                            )}
                        </form>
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
                                    <th className="px-3 py-3 text-center font-semibold">Tanggal Surat</th>
                                    <th className="px-3 py-3 text-center font-semibold">Vendor Tujuan</th>
                                    <th className="px-3 py-3 text-center font-semibold">Vendor Layanan</th>
                                    <th className="px-3 py-3 text-center font-semibold">Layanan</th>
                                    <th className="px-3 py-3 text-center font-semibold">Tanggal Terminate</th>
                                    <th className="px-4 py-3 text-center font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e5e7eb]">
                                {records.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={8} className="px-4 py-12 text-center text-[#70747d]">
                                            Belum ada data pemutusan layanan.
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
                                            <td className="px-3 py-3 text-center text-[#4b5563] whitespace-nowrap">
                                                {formatDate(row.tanggal_surat)}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563]">
                                                {row.vendor_tujuan?.nama_vendor ?? '-'}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563]">
                                                {row.vendor_layanan?.nama_vendor ?? '-'}
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563]">
                                                {row.jenis_layanan} ({row.kecepatan})
                                            </td>
                                            <td className="px-3 py-3 text-center text-[#4b5563] whitespace-nowrap">
                                                {formatDate(row.tanggal_terminate)}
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
                                                        href={`/print-pemutusan-layanan/${row.id}`}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        title="Cetak PDF"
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
                title={editing ? 'Edit Form Pemutusan Layanan' : 'Buat Form Pemutusan Layanan'}
                subtitle="Surat Permohonan Pemutusan Layanan PT Global Media Data Prima"
                maxWidth="2xl"
                footer={
                    <div className="flex items-center justify-end gap-2">
                        <button type="button" onClick={() => setModalOpen(false)} className="arcade-btn-ghost h-9 px-4 text-xs">
                            Batal
                        </button>
                        <button
                            type="submit"
                            form="pemutusan-form"
                            disabled={form.processing}
                            className="arcade-btn-primary h-9 px-4 text-xs"
                        >
                            {form.processing ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Buat Surat Pemutusan'}
                        </button>
                    </div>
                }
            >
                <form id="pemutusan-form" onSubmit={submitForm} className="space-y-4">
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3.5">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <Building2 className="h-4 w-4 text-[#2142e7]" />
                            <span>Pihak Terkait &amp; Vendor</span>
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
                                <label className="block text-xs font-medium text-[#374151] mb-1">Vendor Tujuan (Kepada Yth.) *</label>
                                <Select
                                    value={form.data.vendor_tujuan_id}
                                    onChange={(v) => form.setData('vendor_tujuan_id', v)}
                                    placeholder="Pilih PT penerima surat..."
                                    options={vendors.map((v) => ({ value: String(v.id), label: v.nama_vendor }))}
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Vendor Layanan (Yang Diputus) *</label>
                                <Select
                                    value={form.data.vendor_layanan_id}
                                    onChange={(v) => form.setData('vendor_layanan_id', v)}
                                    placeholder="Pilih PT penyedia layanan..."
                                    options={vendors.map((v) => ({ value: String(v.id), label: v.nama_vendor }))}
                                />
                            </div>
                        </div>

                        {/* Collapsible Data Pemohon */}
                        <div className="pt-2 border-t border-[#e5e7eb]">
                            <button
                                type="button"
                                onClick={() => setShowPemohon((v) => !v)}
                                className="w-full flex items-center justify-between text-left text-xs font-semibold text-[#374151]"
                            >
                                <span>Data Pemohon (Pihak Pertama) — Default: {form.data.nama_pemohon}</span>
                                <ChevronDown className={`h-4 w-4 transition-transform ${showPemohon ? 'rotate-180' : ''}`} />
                            </button>
                            {showPemohon && (
                                <div className="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label className="block text-xs font-medium text-[#374151] mb-1">Nama Pemohon *</label>
                                        <input type="text" required value={form.data.nama_pemohon} onChange={(e) => form.setData('nama_pemohon', e.target.value)} className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-[#374151] mb-1">Jabatan *</label>
                                        <input type="text" required value={form.data.jabatan_pemohon} onChange={(e) => form.setData('jabatan_pemohon', e.target.value)} className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-[#374151] mb-1">Perusahaan *</label>
                                        <input type="text" required value={form.data.perusahaan_pemohon} onChange={(e) => form.setData('perusahaan_pemohon', e.target.value)} className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-[#374151] mb-1">Telepon *</label>
                                        <input type="text" required value={form.data.telp_pemohon} onChange={(e) => form.setData('telp_pemohon', e.target.value)} className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                                    </div>
                                    <div className="sm:col-span-2">
                                        <label className="block text-xs font-medium text-[#374151] mb-1">Alamat Pemohon *</label>
                                        <textarea rows={2} required value={form.data.alamat_pemohon} onChange={(e) => form.setData('alamat_pemohon', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] bg-white p-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>

                    <div className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3.5">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#111827]">
                            <Wrench className="h-4 w-4 text-[#2142e7]" />
                            <span>Rincian Layanan &amp; Terminate</span>
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Nama Layanan *</label>
                                <input type="text" required value={form.data.jenis_layanan} onChange={(e) => form.setData('jenis_layanan', e.target.value)} placeholder="Contoh: Metro" className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Bandwidth *</label>
                                <input type="text" required value={form.data.kecepatan} onChange={(e) => form.setData('kecepatan', e.target.value)} placeholder="Contoh: 200 Mbps" className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Tanggal Berhenti (Terminate) *</label>
                                <input type="date" required value={form.data.tanggal_terminate} onChange={(e) => form.setData('tanggal_terminate', e.target.value)} className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Alasan Pemutusan *</label>
                                <input type="text" required value={form.data.alasan} onChange={(e) => form.setData('alasan', e.target.value)} placeholder="Contoh: Koneksi Sudah Tidak Terpakai" className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">Lokasi Pemasangan *</label>
                                <input type="text" required value={form.data.lokasi_pemasangan} onChange={(e) => form.setData('lokasi_pemasangan', e.target.value)} placeholder="Alamat lengkap lokasi pemasangan" className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block text-xs font-medium text-[#374151] mb-1">SID Pelanggan</label>
                                <input type="text" value={form.data.sid_pelanggan} onChange={(e) => form.setData('sid_pelanggan', e.target.value)} placeholder="SID Layanan Pelanggan" className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 font-mono text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                            <div className="sm:col-span-2">
                                <label className="block text-xs font-medium text-[#374151] mb-1">Catatan Tambahan (Note)</label>
                                <textarea rows={2} value={form.data.note} onChange={(e) => form.setData('note', e.target.value)} placeholder="Opsional: Instruksi untuk finance/admin..." className="w-full rounded-[12px] border border-[#e5e7eb] bg-white p-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                            </div>
                        </div>
                    </div>
                </form>
            </Modal>

            {/* View Detail Modal */}
            <Modal
                open={Boolean(viewing)}
                onClose={() => setViewing(null)}
                title={viewing?.nama_pelanggan ?? 'Detail Pemutusan Layanan'}
                subtitle={viewing ? `${viewing.jenis_layanan} · ${viewing.kecepatan}` : ''}
                maxWidth="xl"
                footer={
                    viewing && (
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <a
                                href={`/print-pemutusan-layanan/${viewing.id}`}
                                target="_blank"
                                rel="noreferrer"
                                className="arcade-btn-ghost h-9 px-3.5 text-xs inline-flex items-center gap-1.5 text-emerald-700"
                            >
                                <FileText className="h-3.5 w-3.5" />
                                Cetak Surat PDF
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
                    <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                        <dl className="divide-y divide-[#e5e7eb] text-xs">
                            <div className="grid grid-cols-3 px-4 py-2.5">
                                <dt className="text-[#70747d]">Vendor Tujuan</dt>
                                <dd className="col-span-2 font-medium text-[#111827]">{viewing.vendor_tujuan?.nama_vendor ?? '-'}</dd>
                            </div>
                            <div className="grid grid-cols-3 px-4 py-2.5">
                                <dt className="text-[#70747d]">Vendor Layanan</dt>
                                <dd className="col-span-2 text-[#111827]">{viewing.vendor_layanan?.nama_vendor ?? '-'}</dd>
                            </div>
                            <div className="grid grid-cols-3 px-4 py-2.5">
                                <dt className="text-[#70747d]">Tanggal Terminate</dt>
                                <dd className="col-span-2 font-semibold text-rose-600">{formatDate(viewing.tanggal_terminate)}</dd>
                            </div>
                            <div className="grid grid-cols-3 px-4 py-2.5">
                                <dt className="text-[#70747d]">SID Pelanggan</dt>
                                <dd className="col-span-2 font-mono text-[#111827]">{viewing.sid_pelanggan || '-'}</dd>
                            </div>
                            <div className="grid grid-cols-3 px-4 py-2.5">
                                <dt className="text-[#70747d]">Lokasi Pemasangan</dt>
                                <dd className="col-span-2 text-[#111827]">{viewing.lokasi_pemasangan}</dd>
                            </div>
                            <div className="grid grid-cols-3 px-4 py-2.5">
                                <dt className="text-[#70747d]">Alasan</dt>
                                <dd className="col-span-2 text-[#111827]">{viewing.alasan}</dd>
                            </div>
                            <div className="grid grid-cols-3 px-4 py-2.5">
                                <dt className="text-[#70747d]">Catatan</dt>
                                <dd className="col-span-2 text-[#4b5563]">{viewing.note || '-'}</dd>
                            </div>
                        </dl>
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
