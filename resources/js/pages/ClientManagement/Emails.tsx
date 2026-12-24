import { Head, router, useForm, usePage } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import { Eye, Pencil, Plus, Search, Send, Sparkles, Trash2 } from '@/components/icons';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Modal from '@/components/Modal';
import Pagination from '@/components/Pagination';
import Select from '@/components/Select';
import type { Paginated, SharedPageProps } from '@/types';

interface EmailRow {
    id: number;
    nama_pelanggan: string | null;
    nama_metro: string | null;
    id_metro: string | null;
    daftar_metro_id: number | null;
    email_penerima: string;
    cc_email: string[] | null;
    judul_email: string;
    deskripsi_email: string | null;
    status: string | null;
    sent_at: string | null;
    created_at: string;
    user?: { id: number; name: string } | null;
}

interface MetroCircuit {
    id: number;
    id_metro: string | null;
    nama_pelanggan: string;
    nama_metro: string | null;
}

interface Props {
    records: Paginated<EmailRow>;
    metroOptions: string[];
    metroCircuits: MetroCircuit[];
    recipientHistory: string[];
    filters: { search: string; status: string; nama_metro: string; per_page: number };
}

export default function Emails({
    records,
    metroOptions,
    metroCircuits,
    recipientHistory,
    filters,
}: Props) {
    const { props } = usePage<SharedPageProps>();
    const currentUserName = props.auth?.user?.name ?? 'NOC Team';

    const [search, setSearch] = useState(filters.search);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<EmailRow | null>(null);
    const [viewing, setViewing] = useState<EmailRow | null>(null);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);

    const form = useForm({
        nama_metro: '',
        id_metro: '',
        nama_pelanggan: '',
        daftar_metro_id: '' as string | number,
        email_penerima: '',
        cc_email: '',
        judul_email: '',
        deskripsi_email: '',
    });

    const applyFilters = (overrides: Record<string, string | number> = {}) => {
        router.get(
            '/emails',
            { search, status: filters.status, nama_metro: filters.nama_metro, ...overrides },
            { preserveState: true, replace: true }
        );
    };

    const openCreate = () => {
        setEditing(null);
        form.reset();
        setModalOpen(true);
    };

    const openEdit = (row: EmailRow) => {
        setEditing(row);
        form.setData({
            nama_metro: row.nama_metro ?? '',
            id_metro: row.id_metro ?? '',
            nama_pelanggan: row.nama_pelanggan ?? '',
            daftar_metro_id: row.daftar_metro_id ?? '',
            email_penerima: row.email_penerima ?? '',
            cc_email: Array.isArray(row.cc_email) ? row.cc_email.join(', ') : '',
            judul_email: row.judul_email ?? '',
            deskripsi_email: row.deskripsi_email ?? '',
        });
        setModalOpen(true);
    };

    const handleSelectCircuit = (idMetroValue: string) => {
        form.setData('id_metro', idMetroValue);
        const found = metroCircuits.find(
            (m) => (m.id_metro || `METRO-${m.id}`) === idMetroValue
        );
        if (found) {
            form.setData((prev) => ({
                ...prev,
                id_metro: idMetroValue,
                nama_pelanggan: found.nama_pelanggan,
                daftar_metro_id: found.id,
                nama_metro: prev.nama_metro || found.nama_metro || '',
            }));
        }
    };

    const generateSubject = () => {
        const metro = form.data.nama_metro || 'Metro';
        const idMetro = form.data.id_metro || '-';
        const pelanggan = form.data.nama_pelanggan ? ` (${form.data.nama_pelanggan})` : '';
        form.setData('judul_email', `[Laporan Gangguan] Link ${metro} - ID: ${idMetro}${pelanggan}`);
    };

    const insertSignature = () => {
        const sig = `\n\n--\nSalam hormat,\n${currentUserName}\nNetwork Operation Center (NOC)\nPT Global Solusindo Network`;
        form.setData('deskripsi_email', (form.data.deskripsi_email || '') + sig);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.put(`/emails/${editing.id}`, { onSuccess: () => setModalOpen(false) });
        } else {
            form.post('/emails', {
                onSuccess: () => {
                    form.reset();
                    setModalOpen(false);
                },
            });
        }
    };

    const handleSend = async (row: EmailRow) => {
        if (!(await confirmAction(`Kirim email ke ${row.email_penerima} dengan subjek "${row.judul_email}"?`))) return;
        router.post(`/emails/${row.id}/send`, {}, { preserveScroll: true });
    };

    const filteredCircuits = form.data.nama_metro
        ? metroCircuits.filter((m) =>
              (m.nama_metro ?? '').toLowerCase().includes(form.data.nama_metro.toLowerCase())
          )
        : metroCircuits;

    return (
        <AppLayout title="Daftar Email">
            <Head title="Email" />

            <div className="arcade-card">
                {/* Header Row */}
                <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <div>
                        <h2 className="text-[15px] font-semibold text-[#111827] tracking-[-0.015em]">
                            Arsip & Pengiriman Email Metro
                        </h2>
                        <p className="mt-0.5 text-xs text-[#70747d]">
                            Kelola draft dan kirim laporan gangguan jaringan metro ke vendor terkait.
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        {selectedIds.length > 0 && (
                            <button
                                type="button"
                                onClick={async () => {
                                    if (!(await confirmAction(`Hapus ${selectedIds.length} email?`))) return;
                                    router.post('/emails/bulk-delete', { ids: selectedIds }, { onSuccess: () => setSelectedIds([]) });
                                }}
                                className="arcade-btn-dark h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                            >
                                <Trash2 className="h-3.5 w-3.5" />
                                Hapus ({selectedIds.length})
                            </button>
                        )}
                        <button type="button" onClick={openCreate} className="arcade-btn-primary h-9 px-4 text-xs inline-flex items-center gap-1.5">
                            <Plus className="h-4 w-4" />
                            Buat Email Baru
                        </button>
                    </div>
                </div>

                {/* Search & Filter Toolbar */}
                <div className="px-5 py-3.5 bg-[#f9fafb]/60 border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-2.5">
                    <form onSubmit={(e) => { e.preventDefault(); applyFilters({ search, page: 1 }); }} className="flex items-center gap-2 w-full sm:flex-1 sm:min-w-[240px] sm:max-w-md">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-[#70747d]" />
                            <input type="text" value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Cari subjek, penerima, ID metro, pelanggan..." className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]" />
                        </div>
                        <button type="submit" className="arcade-btn-dark h-9 px-4 text-xs shrink-0">Cari</button>
                    </form>

                    <div className="flex flex-wrap items-center gap-2">
                        <Select
                            size="sm"
                            value={filters.nama_metro}
                            onChange={(val) => applyFilters({ nama_metro: val, page: 1 })}
                            options={[
                                { value: '', label: 'Semua Metro' },
                                ...metroOptions.map((m) => ({ value: m, label: m })),
                            ]}
                            className="w-44"
                        />
                        <Select
                            size="sm"
                            align="right"
                            value={filters.status}
                            onChange={(val) => applyFilters({ status: val, page: 1 })}
                            options={[
                                { value: '', label: 'Semua Status' },
                                { value: 'draft', label: 'Draft' },
                                { value: 'sent', label: 'Terkirim' },
                            ]}
                            className="w-36"
                        />
                        {(filters.nama_metro || filters.status || filters.search) && (
                            <button
                                type="button"
                                onClick={() => {
                                    setSearch('');
                                    router.get('/emails', {}, { preserveState: true, replace: true });
                                }}
                                className="h-9 px-3 rounded-[10px] text-xs font-medium text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"
                            >
                                Reset
                            </button>
                        )}
                    </div>
                </div>

                <div className="overflow-x-auto">
                    <table className="w-full text-center text-xs">
                        <thead className="bg-[#f9fafb] text-[#4b5563] border-b border-[#e5e7eb]">
                            <tr>
                                <th className="px-4 py-3 w-8">
                                    <input type="checkbox" checked={records.data.length > 0 && selectedIds.length === records.data.length} onChange={() => setSelectedIds(selectedIds.length === records.data.length ? [] : records.data.map((r) => r.id))} className="rounded border-[#d9dadc] text-[#2142e7]" />
                                </th>
                                <th className="px-4 py-3 font-semibold">Metro / ID</th>
                                <th className="px-4 py-3 font-semibold">Pelanggan</th>
                                <th className="px-4 py-3 font-semibold">Penerima & CC</th>
                                <th className="px-4 py-3 font-semibold">Subjek Email</th>
                                <th className="px-4 py-3 font-semibold">Status</th>
                                <th className="px-4 py-3 font-semibold text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[#e5e7eb]/70">
                            {records.data.length === 0 ? (
                                <tr><td colSpan={7} className="px-4 py-10 text-center text-[#70747d]">Belum ada data email.</td></tr>
                            ) : (
                                records.data.map((row) => (
                                    <tr key={row.id} className="hover:bg-[#f9fafb]/70">
                                        <td className="px-4 py-3">
                                            <input type="checkbox" checked={selectedIds.includes(row.id)} onChange={() => setSelectedIds((prev) => prev.includes(row.id) ? prev.filter((x) => x !== row.id) : [...prev, row.id])} className="rounded border-[#d9dadc] text-[#2142e7]" />
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="font-medium text-[#111827]">{row.nama_metro || '-'}</div>
                                            {row.id_metro && <div className="font-mono text-[10px] text-[#70747d]">{row.id_metro}</div>}
                                        </td>
                                        <td className="px-4 py-3 text-[#4b5563]">{row.nama_pelanggan || '-'}</td>
                                        <td className="px-4 py-3 text-[#4b5563]">
                                            <div>{row.email_penerima}</div>
                                            {Array.isArray(row.cc_email) && row.cc_email.length > 0 && (
                                                <div className="text-[10px] text-[#70747d] truncate max-w-[180px] mx-auto">
                                                    CC: {row.cc_email.join(', ')}
                                                </div>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 font-medium text-[#111827] max-w-xs truncate mx-auto">{row.judul_email}</td>
                                        <td className="px-4 py-3">
                                            <span className={`inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-medium ${row.status === 'sent' ? 'bg-[#2142e7]/10 text-[#2142e7]' : 'bg-[#f3f4f6] text-[#374151]'}`}>
                                                {row.status === 'sent' ? 'Terkirim' : 'Draft'}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-center whitespace-nowrap">
                                            <button type="button" onClick={() => handleSend(row)} title="Kirim Email Sekarang" className="rounded-md p-1.5 text-[#2142e7] hover:bg-[#2142e7]/10"><Send className="h-3.5 w-3.5" /></button>
                                            <button type="button" onClick={() => setViewing(row)} title="Lihat Detail" className="rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"><Eye className="h-3.5 w-3.5" /></button>
                                            <button type="button" onClick={() => openEdit(row)} title="Edit" className="rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"><Pencil className="h-3.5 w-3.5" /></button>
                                            <button type="button" onClick={async () => { if ((await confirmAction(`Hapus email "${row.judul_email}"?`))) router.delete(`/emails/${row.id}`, { preserveScroll: true }); }} title="Hapus" className="rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"><Trash2 className="h-3.5 w-3.5" /></button>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination data={records} />
            </div>

            <Modal open={modalOpen} onClose={() => setModalOpen(false)} title={editing ? 'Edit Email' : 'Buat Email Baru'} maxWidth="2xl">
                <form onSubmit={submit} className="space-y-4 text-xs">
                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Nama Metro *</label>
                            <Select
                                searchable
                                required
                                value={form.data.nama_metro}
                                onChange={(val) => form.setData('nama_metro', val)}
                                placeholder="Pilih Vendor Metro..."
                                options={
                                    form.data.nama_metro && !metroOptions.includes(form.data.nama_metro)
                                        ? [form.data.nama_metro, ...metroOptions]
                                        : metroOptions
                                }
                            />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">ID Metro *</label>
                            <Select
                                searchable
                                required
                                value={form.data.id_metro}
                                onChange={(val) => handleSelectCircuit(val)}
                                placeholder="Pilih ID Metro..."
                                options={[
                                    ...(form.data.id_metro &&
                                    !filteredCircuits.some((c) => (c.id_metro || `METRO-${c.id}`) === form.data.id_metro)
                                        ? [{ value: form.data.id_metro, label: form.data.id_metro }]
                                        : []),
                                    ...filteredCircuits.map((c) => {
                                        const key = c.id_metro || `METRO-${c.id}`;
                                        return { value: key, label: `${key} — ${c.nama_pelanggan}` };
                                    }),
                                ]}
                            />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Nama Pelanggan</label>
                            <input type="text" value={form.data.nama_pelanggan} onChange={(e) => form.setData('nama_pelanggan', e.target.value)} placeholder="Otomatis dari ID Metro" className="w-full rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <div className="flex items-center justify-between gap-2 mb-1">
                                <label className="block font-medium text-[#374151]">Email Penerima *</label>
                                {recipientHistory.length > 0 && (
                                    <div className="w-[165px]">
                                        <Select
                                            size="sm"
                                            value=""
                                            onChange={(val) => form.setData('email_penerima', val)}
                                            options={recipientHistory}
                                            placeholder="Pilih riwayat..."
                                        />
                                    </div>
                                )}
                            </div>
                            <input type="email" required value={form.data.email_penerima} onChange={(e) => form.setData('email_penerima', e.target.value)} placeholder="noc@fiberstar.co.id" className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">CC Email (pisahkan koma)</label>
                            <input type="text" value={form.data.cc_email} onChange={(e) => form.setData('cc_email', e.target.value)} placeholder="a@gmdp.net.id, b@gmdp.net.id" className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                    </div>

                    <div>
                        <div className="flex items-center justify-between mb-1">
                            <label className="font-medium text-[#374151]">Judul Email (Subjek) *</label>
                            <button type="button" onClick={generateSubject} className="inline-flex items-center gap-1 text-[11px] font-medium text-[#2142e7] hover:text-[#182fa5]">
                                <Sparkles className="h-3 w-3" />
                                Generate Subjek Otomatis
                            </button>
                        </div>
                        <input type="text" required value={form.data.judul_email} onChange={(e) => form.setData('judul_email', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                    </div>

                    <div>
                        <div className="flex items-center justify-between mb-1">
                            <label className="font-medium text-[#374151]">Deskripsi Email *</label>
                            <button type="button" onClick={insertSignature} className="text-[11px] font-medium text-[#2142e7] hover:text-[#182fa5]">
                                + Sisipkan Template Signature
                            </button>
                        </div>
                        <textarea rows={6} required value={form.data.deskripsi_email} onChange={(e) => form.setData('deskripsi_email', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                    </div>

                    <div className="flex justify-end gap-2 pt-3 border-t border-[#e5e7eb]">
                        <button type="button" onClick={() => setModalOpen(false)} className="arcade-btn-ghost px-4 py-2 text-xs">Batal</button>
                        <button type="submit" disabled={form.processing} className="arcade-btn-primary px-5 py-2 text-xs">Simpan</button>
                    </div>
                </form>
            </Modal>

            <Modal open={Boolean(viewing)} onClose={() => setViewing(null)} title={viewing?.judul_email ?? 'Detail Email'} subtitle={viewing ? `Kepada: ${viewing.email_penerima}` : ''} maxWidth="xl">
                {viewing && (
                    <div className="space-y-3 text-xs">
                        <div className="grid grid-cols-2 gap-2">
                            <div className="rounded-lg border border-[#e5e7eb] bg-[#f9fafb] px-3 py-2">
                                <span className="text-[#70747d]">Metro / ID:</span> <strong className="text-[#111827]">{viewing.nama_metro} ({viewing.id_metro || '-'})</strong>
                            </div>
                            <div className="rounded-lg border border-[#e5e7eb] bg-[#f9fafb] px-3 py-2">
                                <span className="text-[#70747d]">Status:</span> <strong className="text-[#111827]">{viewing.status === 'sent' ? 'Terkirim' : 'Draft'}</strong>
                            </div>
                        </div>
                        <div className="rounded-xl border border-[#e5e7eb] bg-white p-4 whitespace-pre-wrap text-[#111827]" dangerouslySetInnerHTML={{ __html: viewing.deskripsi_email || '-' }} />
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
