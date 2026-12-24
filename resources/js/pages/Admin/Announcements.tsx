import { Head, router, useForm } from '@inertiajs/react';
import {
    BellRing,
    CheckCircle2,
    Eye,
    Pencil,
    Plus,
    Search,
    Trash2,
} from '@/components/icons';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import { confirmAction } from '@/components/ConfirmDialog';
import { getAnnouncementTypeMeta } from '@/components/DashboardAnnouncementModal';
import DatePicker from '@/components/DatePicker';
import Modal from '@/components/Modal';
import Pagination from '@/components/Pagination';
import Select from '@/components/Select';
import type { Paginated } from '@/types';

interface AnnouncementRecord {
    id: number;
    title: string;
    version: string | null;
    type: 'update' | 'feature' | 'maintenance' | 'info';
    content: string;
    is_active: boolean;
    show_as_popup: boolean;
    published_at: string | null;
    expires_at: string | null;
    creator_name: string | null;
    readers_count: number;
    created_at: string;
}

interface Props {
    records: Paginated<AnnouncementRecord>;
    stats: {
        total: number;
        active: number;
        popup: number;
        inactive: number;
    };
    filters: {
        search: string;
        type: string;
        status: string;
        per_page: number;
    };
}

const TYPE_OPTIONS = [
    { value: 'update', label: 'Update Sistem' },
    { value: 'feature', label: 'Fitur Baru' },
    { value: 'maintenance', label: 'Maintenance' },
    { value: 'info', label: 'Informasi' },
];

export default function Announcements({ records, stats, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [formOpen, setFormOpen] = useState(false);
    const [editingId, setEditingId] = useState<number | null>(null);
    const [previewing, setPreviewing] = useState<AnnouncementRecord | null>(null);

    const form = useForm({
        title: '',
        version: '',
        type: 'update' as AnnouncementRecord['type'],
        content: '',
        is_active: true,
        show_as_popup: true,
        published_at: new Date().toISOString().slice(0, 10),
        expires_at: '',
    });

    const applyFilters = (next: Partial<Props['filters']>) => {
        router.get(
            '/admin/announcements',
            { ...filters, ...next },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const openCreate = () => {
        setEditingId(null);
        form.setData({
            title: '',
            version: '',
            type: 'update',
            content: '',
            is_active: true,
            show_as_popup: true,
            published_at: new Date().toISOString().slice(0, 10),
            expires_at: '',
        });
        form.clearErrors();
        setFormOpen(true);
    };

    const openEdit = (row: AnnouncementRecord) => {
        setEditingId(row.id);
        form.setData({
            title: row.title,
            version: row.version ?? '',
            type: row.type,
            content: row.content,
            is_active: row.is_active,
            show_as_popup: row.show_as_popup,
            published_at: row.published_at ?? '',
            expires_at: row.expires_at ?? '',
        });
        form.clearErrors();
        setFormOpen(true);
    };

    const submitForm = (e: FormEvent) => {
        e.preventDefault();
        if (editingId) {
            form.put(`/admin/announcements/${editingId}`, {
                preserveScroll: true,
                onSuccess: () => setFormOpen(false),
            });
        } else {
            form.post('/admin/announcements', {
                preserveScroll: true,
                onSuccess: () => setFormOpen(false),
            });
        }
    };

    const handleToggle = (row: AnnouncementRecord) => {
        router.post(`/admin/announcements/${row.id}/toggle`, {}, { preserveScroll: true });
    };

    const handleDelete = async (row: AnnouncementRecord) => {
        if (!(await confirmAction(`Hapus pengumuman "${row.title}"?`))) return;
        router.delete(`/admin/announcements/${row.id}`, { preserveScroll: true });
    };

    return (
        <AppLayout title="Pengumuman & Update">
            <Head title="Pengumuman & Update" />

            <div className="space-y-4">
                {/* Summary KPI Strip */}
                <div className="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div className="arcade-card p-4 sm:p-5">
                        <div className="text-[11px] font-medium text-[#70747d]">Total Pengumuman</div>
                        <div className="mt-1 text-2xl font-bold text-[#111827] tabular-nums">{stats.total}</div>
                    </div>
                    <div className="arcade-card p-4 sm:p-5">
                        <div className="text-[11px] font-medium text-[#70747d]">Aktif</div>
                        <div className="mt-1 text-2xl font-bold text-emerald-600 tabular-nums">{stats.active}</div>
                    </div>
                    <div className="arcade-card p-4 sm:p-5">
                        <div className="text-[11px] font-medium text-[#70747d]">Tampil Popup Dashboard</div>
                        <div className="mt-1 text-2xl font-bold text-[#2142e7] tabular-nums">{stats.popup}</div>
                    </div>
                    <div className="arcade-card p-4 sm:p-5">
                        <div className="text-[11px] font-medium text-[#70747d]">Nonaktif</div>
                        <div className="mt-1 text-2xl font-bold text-[#70747d] tabular-nums">{stats.inactive}</div>
                    </div>
                </div>

                {/* Main Card */}
                <div className="arcade-card overflow-hidden">
                    <div className="px-4 sm:px-5 py-4 border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-3">
                        <div className="flex items-center gap-3 min-w-0">
                            <div className="h-9 w-9 shrink-0 rounded-[10px] bg-[#2142e7]/10 text-[#2142e7] flex items-center justify-center">
                                <BellRing className="h-4 w-4" />
                            </div>
                            <div className="min-w-0">
                                <h2 className="text-[15px] font-semibold text-[#111827]">
                                    Daftar Notifikasi Update Dashboard
                                </h2>
                                <p className="text-xs text-[#70747d]">
                                    Tampilkan popup informasi update terbaru otomatis saat user membuka Dashboard.
                                </p>
                            </div>
                        </div>

                        <button
                            type="button"
                            onClick={openCreate}
                            className="arcade-btn-primary h-9 px-3.5 text-xs inline-flex items-center gap-1.5 shrink-0"
                        >
                            <Plus className="h-4 w-4" />
                            Buat Pengumuman
                        </button>
                    </div>

                    {/* Search & Filters */}
                    <div className="px-4 sm:px-5 py-3.5 bg-[#f9fafb]/60 border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-2.5">
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                applyFilters({ search });
                            }}
                            className="flex items-center gap-2 w-full sm:flex-1 sm:min-w-[240px] sm:max-w-md"
                        >
                            <div className="relative flex-1">
                                <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-[#70747d]" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Cari judul, versi, atau isi pengumuman..."
                                    className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <button type="submit" className="arcade-btn-dark h-9 px-4 text-xs shrink-0">
                                Cari
                            </button>
                        </form>

                        <div className="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                            <Select
                                size="sm"
                                searchable={false}
                                value={filters.type}
                                onChange={(val) => applyFilters({ type: val })}
                                options={[{ value: '', label: 'Semua Tipe' }, ...TYPE_OPTIONS]}
                                className="flex-1 sm:flex-none sm:w-40"
                            />
                            <Select
                                size="sm"
                                searchable={false}
                                value={filters.status}
                                onChange={(val) => applyFilters({ status: val })}
                                options={[
                                    { value: '', label: 'Semua Status' },
                                    { value: 'popup', label: 'Sedang Popup' },
                                    { value: 'active', label: 'Aktif' },
                                    { value: 'inactive', label: 'Nonaktif' },
                                ]}
                                className="flex-1 sm:flex-none sm:w-40"
                            />
                        </div>
                    </div>

                    {/* Table */}
                    <div className="overflow-x-auto">
                        <table className="w-full text-center text-xs">
                            <thead className="bg-[#f9fafb] text-[#4b5563] border-b border-[#e5e7eb]">
                                <tr>
                                    <th className="px-4 py-3 font-semibold text-left">Judul &amp; Versi</th>
                                    <th className="px-4 py-3 font-semibold">Tipe</th>
                                    <th className="px-4 py-3 font-semibold">Jadwal Tayang</th>
                                    <th className="px-4 py-3 font-semibold">Popup</th>
                                    <th className="px-4 py-3 font-semibold">Dibaca</th>
                                    <th className="px-4 py-3 font-semibold">Status</th>
                                    <th className="px-4 py-3 font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e5e7eb]">
                                {records.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={7} className="px-4 py-10 text-center text-xs text-[#70747d]">
                                            Belum ada pengumuman. Klik <strong>Buat Pengumuman</strong> untuk menambahkan info update terbaru.
                                        </td>
                                    </tr>
                                ) : (
                                    records.data.map((row) => {
                                        const meta = getAnnouncementTypeMeta(row.type);
                                        return (
                                            <tr key={row.id} className="hover:bg-[#f9fafb]/70 transition-colors">
                                                <td className="px-4 py-3 text-left min-w-[200px]">
                                                    <div className="flex items-center gap-2">
                                                        <span className="font-semibold text-[#111827]">{row.title}</span>
                                                        {row.version && (
                                                            <span className="rounded-full bg-[#f3f4f6] border border-[#e5e7eb] px-2 py-0.5 font-mono text-[10px] font-semibold text-[#374151]">
                                                                {row.version}
                                                            </span>
                                                        )}
                                                    </div>
                                                    <div className="mt-0.5 text-[11px] text-[#70747d] line-clamp-1">
                                                        {row.content}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3">
                                                    <span className={`inline-flex rounded-full border px-2.5 py-0.5 text-[10px] font-semibold whitespace-nowrap ${meta.badge}`}>
                                                        {meta.label}
                                                    </span>
                                                </td>
                                                <td className="px-4 py-3 font-mono text-[11px] text-[#374151] whitespace-nowrap">
                                                    <div>{row.published_at || '-'}</div>
                                                    {row.expires_at && (
                                                        <div className="text-[10px] text-[#70747d]">s/d {row.expires_at}</div>
                                                    )}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <span
                                                        className={`inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold ${
                                                            row.show_as_popup
                                                                ? 'bg-[#2142e7]/10 text-[#2142e7]'
                                                                : 'bg-[#f3f4f6] text-[#70747d]'
                                                        }`}
                                                    >
                                                        {row.show_as_popup ? 'Ya' : 'Tidak'}
                                                    </span>
                                                </td>
                                                <td className="px-4 py-3 font-mono text-[11px] text-[#374151]">
                                                    {row.readers_count} user
                                                </td>
                                                <td className="px-4 py-3">
                                                    <button
                                                        type="button"
                                                        onClick={() => handleToggle(row)}
                                                        title="Klik untuk aktif/nonaktifkan"
                                                        className={`inline-flex rounded-full border px-2.5 py-0.5 text-[10px] font-semibold transition-colors ${
                                                            row.is_active
                                                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100'
                                                                : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100'
                                                        }`}
                                                    >
                                                        {row.is_active ? 'Aktif' : 'Nonaktif'}
                                                    </button>
                                                </td>
                                                <td className="px-4 py-3">
                                                    <div className="inline-flex items-center justify-center gap-1">
                                                        <button
                                                            type="button"
                                                            onClick={() => setPreviewing(row)}
                                                            title="Pratinjau popup"
                                                            className="rounded-lg p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"
                                                        >
                                                            <Eye className="h-4 w-4" />
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => openEdit(row)}
                                                            title="Edit"
                                                            className="rounded-lg p-1.5 text-[#70747d] hover:bg-[#2142e7]/10 hover:text-[#2142e7]"
                                                        >
                                                            <Pencil className="h-4 w-4" />
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => handleDelete(row)}
                                                            title="Hapus"
                                                            className="rounded-lg p-1.5 text-[#70747d] hover:bg-rose-50 hover:text-rose-600"
                                                        >
                                                            <Trash2 className="h-4 w-4" />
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
                        onPerPageChange={(per_page) => applyFilters({ per_page })}
                    />
                </div>
            </div>

            {/* Create / Edit Modal */}
            <Modal
                open={formOpen}
                onClose={() => setFormOpen(false)}
                title={editingId ? 'Edit Pengumuman Update' : 'Buat Pengumuman Update'}
                subtitle="Notifikasi ini akan muncul otomatis sebagai popup saat user membuka Dashboard."
                maxWidth="lg"
                footer={
                    <div className="flex items-center justify-end gap-2 w-full">
                        <button
                            type="button"
                            onClick={() => setFormOpen(false)}
                            className="arcade-btn-ghost h-9 px-4 text-xs"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            form="announcement-form"
                            disabled={form.processing}
                            className="arcade-btn-primary h-9 px-4 text-xs"
                        >
                            {form.processing ? 'Menyimpan...' : editingId ? 'Simpan Perubahan' : 'Publikasikan'}
                        </button>
                    </div>
                }
            >
                <form id="announcement-form" onSubmit={submitForm} className="space-y-3.5 text-xs">
                    <div>
                        <label className="block font-medium text-[#374151] mb-1">Judul Pengumuman *</label>
                        <input
                            type="text"
                            required
                            value={form.data.title}
                            onChange={(e) => form.setData('title', e.target.value)}
                            placeholder="cth. Pembaruan Fitur Kalender & UI Mobile"
                            className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                        />
                        {form.errors.title && <p className="mt-1 text-[11px] text-rose-600">{form.errors.title}</p>}
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Tipe *</label>
                            <Select
                                searchable={false}
                                value={form.data.type}
                                onChange={(val) => form.setData('type', val as AnnouncementRecord['type'])}
                                options={TYPE_OPTIONS}
                            />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Versi (Opsional)</label>
                            <input
                                type="text"
                                value={form.data.version}
                                onChange={(e) => form.setData('version', e.target.value)}
                                placeholder="cth. v2.4"
                                className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 font-mono text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                            />
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Tanggal Mulai Tayang</label>
                            <DatePicker
                                value={form.data.published_at}
                                onChange={(val) => form.setData('published_at', val)}
                            />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Berakhir Pada (Opsional)</label>
                            <DatePicker
                                value={form.data.expires_at}
                                onChange={(val) => form.setData('expires_at', val)}
                            />
                            {form.errors.expires_at && (
                                <p className="mt-1 text-[11px] text-rose-600">{form.errors.expires_at}</p>
                            )}
                        </div>
                    </div>

                    <div>
                        <label className="block font-medium text-[#374151] mb-1">Isi Pengumuman / Daftar Perubahan *</label>
                        <textarea
                            rows={5}
                            required
                            value={form.data.content}
                            onChange={(e) => form.setData('content', e.target.value)}
                            placeholder={"• Menambahkan warna berbeda tiap kategori kalender\n• Perbaikan tampilan mobile & pagination\n• Format baru pesan reminder WhatsApp"}
                            className="w-full rounded-[12px] border border-[#e5e7eb] bg-white p-3 text-xs leading-relaxed text-[#111827] outline-none focus:border-[#2142e7]"
                        />
                        {form.errors.content && <p className="mt-1 text-[11px] text-rose-600">{form.errors.content}</p>}
                    </div>

                    <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] p-3.5 space-y-2.5">
                        <label className="flex items-center justify-between gap-3 cursor-pointer select-none">
                            <span className="font-medium text-[#111827]">Aktifkan Pengumuman</span>
                            <input
                                type="checkbox"
                                checked={form.data.is_active}
                                onChange={(e) => form.setData('is_active', e.target.checked)}
                                className="h-4 w-4 rounded border-[#d1d5db] text-[#2142e7]"
                            />
                        </label>
                        <label className="flex items-center justify-between gap-3 cursor-pointer select-none">
                            <span className="font-medium text-[#111827]">Tampilkan Popup Otomatis di Dashboard</span>
                            <input
                                type="checkbox"
                                checked={form.data.show_as_popup}
                                onChange={(e) => form.setData('show_as_popup', e.target.checked)}
                                className="h-4 w-4 rounded border-[#d1d5db] text-[#2142e7]"
                            />
                        </label>
                    </div>
                </form>
            </Modal>

            {/* Preview Modal */}
            <Modal
                open={Boolean(previewing)}
                onClose={() => setPreviewing(null)}
                title={previewing?.title ?? 'Pratinjau Pengumuman'}
                subtitle={previewing?.published_at ? `Dipublikasikan ${previewing.published_at}` : 'Pratinjau popup user'}
                headerBadge={
                    previewing ? (
                        <div className="flex items-center gap-1.5">
                            <span className={`rounded-full border px-2.5 py-0.5 text-[10px] font-semibold ${getAnnouncementTypeMeta(previewing.type).badge}`}>
                                {getAnnouncementTypeMeta(previewing.type).label}
                            </span>
                            {previewing.version && (
                                <span className="rounded-full bg-[#f3f4f6] border border-[#e5e7eb] px-2 py-0.5 font-mono text-[10px] font-semibold text-[#374151]">
                                    {previewing.version}
                                </span>
                            )}
                        </div>
                    ) : undefined
                }
                maxWidth="lg"
                footer={
                    <div className="flex items-center justify-end gap-2 w-full">
                        <button
                            type="button"
                            onClick={() => setPreviewing(null)}
                            className="arcade-btn-primary h-9 px-4 text-xs inline-flex items-center gap-1.5"
                        >
                            <CheckCircle2 className="h-3.5 w-3.5" />
                            Mengerti &amp; Tutup
                        </button>
                    </div>
                }
            >
                {previewing && (
                    <div className="flex items-start gap-3 rounded-[14px] border border-[#e5e7eb] bg-white p-4">
                        <div className="h-9 w-9 shrink-0 rounded-[10px] bg-[#2142e7]/10 text-[#2142e7] flex items-center justify-center">
                            <BellRing className="h-4 w-4" />
                        </div>
                        <div className="min-w-0 flex-1 whitespace-pre-wrap text-[13px] leading-relaxed text-[#374151]">
                            {previewing.content}
                        </div>
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
