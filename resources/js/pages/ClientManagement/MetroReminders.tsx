import { Head, router, useForm, usePage } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import {
    CheckCircle2,
    Eye,
    MessageSquarePlus,
    Pencil,
    Plus,
    RefreshCw,
    Search,
    Send,
    Trash2,
} from '@/components/icons';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Modal from '@/components/Modal';
import Pagination from '@/components/Pagination';
import Select from '@/components/Select';
import type { Paginated, SharedPageProps } from '@/types';

interface FollowUpLog {
    id: number;
    action_type: string;
    user_name: string;
    notes: string;
    created_at: string;
}

interface ReminderRow {
    id: number;
    nama_pelanggan: string;
    nama_metro: string;
    id_metro: string | null;
    site_metro: string | null;
    nomor_tiket: string | null;
    deskripsi_kendala: string | null;
    status: string;
    is_followed_up: boolean;
    last_follow_up_note: string | null;
    last_follow_up_by: string | null;
    notification_count: number;
    interval_minutes: number;
    wa_recipients: string | null;
    started_at: string | null;
    duration_string?: string;
    logs?: FollowUpLog[];
}

interface MetroCircuit {
    id: number;
    id_metro: string | null;
    nama_pelanggan: string;
    nama_metro: string | null;
    site_metro: string | null;
}

interface Props {
    records: Paginated<ReminderRow>;
    metroOptions: string[];
    metroCircuits: MetroCircuit[];
    defaultRecipients: string;
    filters: {
        search: string;
        status: string;
        is_followed_up: string;
        nama_metro: string;
        per_page: number;
    };
}

function nowLocal(): string {
    const d = new Date();
    const p = (n: number) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}T${p(d.getHours())}:${p(d.getMinutes())}`;
}

export default function MetroReminders({
    records,
    metroOptions,
    metroCircuits,
    defaultRecipients,
    filters,
}: Props) {
    const { props } = usePage<SharedPageProps>();
    const currentUser = props.auth?.user?.name ?? 'NOC';

    const [search, setSearch] = useState(filters.search);
    const [formOpen, setFormOpen] = useState(false);
    const [editing, setEditing] = useState<ReminderRow | null>(null);
    const [viewing, setViewing] = useState<ReminderRow | null>(null);
    const [fuTarget, setFuTarget] = useState<ReminderRow | null>(null);
    const [closeTarget, setCloseTarget] = useState<ReminderRow | null>(null);

    const form = useForm({
        nama_pelanggan: '',
        nama_metro: '',
        id_metro: '',
        site_metro: '',
        nomor_tiket: '',
        started_at: '',
        deskripsi_kendala: '',
        interval_minutes: 30,
        status: 'open' as 'open' | 'closed',
        wa_recipients: defaultRecipients,
    });

    const fuForm = useForm({ user_name: currentUser, note: '' });
    const closeForm = useForm({ user_name: currentUser, closing_notes: '' });

    const applyFilters = (overrides: Record<string, string | number> = {}) => {
        router.get(
            '/metro-reminders',
            {
                search,
                status: filters.status,
                is_followed_up: filters.is_followed_up,
                nama_metro: filters.nama_metro,
                per_page: filters.per_page,
                ...overrides,
            },
            { preserveState: true, replace: true }
        );
    };

    const openCreate = () => {
        setEditing(null);
        form.reset();
        form.setData({
            nama_pelanggan: '',
            nama_metro: '',
            id_metro: '',
            site_metro: '',
            nomor_tiket: '',
            started_at: nowLocal(),
            deskripsi_kendala: '',
            interval_minutes: 30,
            status: 'open',
            wa_recipients: defaultRecipients,
        });
        setFormOpen(true);
    };

    const openEdit = (row: ReminderRow) => {
        setEditing(row);
        form.setData({
            nama_pelanggan: row.nama_pelanggan ?? '',
            nama_metro: row.nama_metro ?? '',
            id_metro: row.id_metro ?? '',
            site_metro: row.site_metro ?? '',
            nomor_tiket: row.nomor_tiket ?? '',
            started_at: row.started_at ? row.started_at.replace(' ', 'T').slice(0, 16) : '',
            deskripsi_kendala: row.deskripsi_kendala ?? '',
            interval_minutes: row.interval_minutes || 30,
            status: row.status.toLowerCase() === 'closed' ? 'closed' : 'open',
            wa_recipients: row.wa_recipients || defaultRecipients,
        });
        setFormOpen(true);
    };

    const handleSelectCircuit = (idMetroVal: string) => {
        form.setData('id_metro', idMetroVal);
        const found = metroCircuits.find((c) => c.id_metro === idMetroVal);
        if (found) {
            form.setData((prev) => ({
                ...prev,
                id_metro: idMetroVal,
                nama_pelanggan: found.nama_pelanggan || prev.nama_pelanggan,
                nama_metro: found.nama_metro || prev.nama_metro,
                site_metro: found.site_metro || prev.site_metro,
            }));
        }
    };

    const submitForm = (e: FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.put(`/metro-reminders/${editing.id}`, { onSuccess: () => setFormOpen(false) });
        } else {
            form.post('/metro-reminders', { onSuccess: () => setFormOpen(false) });
        }
    };

    const submitFu = (e: FormEvent) => {
        e.preventDefault();
        if (!fuTarget) return;
        fuForm.post(`/metro-reminders/${fuTarget.id}/follow-up`, {
            onSuccess: () => {
                fuForm.reset('note');
                setFuTarget(null);
            },
        });
    };

    const submitClose = (e: FormEvent) => {
        e.preventDefault();
        if (!closeTarget) return;
        closeForm.post(`/metro-reminders/${closeTarget.id}/close`, {
            onSuccess: () => {
                closeForm.reset('closing_notes');
                setCloseTarget(null);
            },
        });
    };

    return (
        <AppLayout title="Reminder Follow Up Metro">
            <Head title="Reminder FU Metro" />

            <div className="arcade-card">
                {/* Header Row */}
                <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <div>
                        <h2 className="text-[15px] font-semibold text-[#111827] tracking-[-0.015em]">
                            Monitoring Reminder Follow-Up Metro
                        </h2>
                        <p className="mt-0.5 text-xs text-[#70747d]">
                            Pengingat WhatsApp otomatis berkala setiap 30 menit untuk gangguan sirkuit metro aktif.
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            onClick={async () => {
                                if (!(await confirmAction('Periksa semua tiket gangguan aktif dan kirim WA jika interval tercapai?'))) return;
                                router.post('/metro-reminders/check-schedule', {}, { preserveScroll: true });
                            }}
                            className="arcade-btn-ghost h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                        >
                            <RefreshCw className="h-3.5 w-3.5 text-[#2142e7]" />
                            Periksa Jadwal WA
                        </button>
                        <button type="button" onClick={openCreate} className="arcade-btn-primary h-9 px-4 text-xs inline-flex items-center gap-1.5">
                            <Plus className="h-4 w-4" />
                            Tambah Gangguan
                        </button>
                    </div>
                </div>

                {/* Search & Filter Toolbar */}
                <div className="px-5 py-3.5 bg-[#f9fafb]/60 border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-2.5">
                    <form onSubmit={(e) => { e.preventDefault(); applyFilters({ search, page: 1 }); }} className="flex items-center gap-2 flex-1 min-w-[240px] max-w-md">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-[#70747d]" />
                            <input type="text" value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Cari pelanggan, metro, tiket, kendala..." className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]" />
                        </div>
                        <button type="submit" className="arcade-btn-dark h-9 px-4 text-xs shrink-0">Cari</button>
                    </form>

                    <div className="flex flex-wrap items-center gap-2">
                        <Select
                            size="sm"
                            value={filters.status}
                            onChange={(val) => applyFilters({ status: val, page: 1 })}
                            options={[
                                { value: '', label: 'Semua Status' },
                                { value: 'open', label: 'Open (Aktif)' },
                                { value: 'closed', label: 'Closed (Selesai)' },
                            ]}
                            className="w-40"
                        />
                        <Select
                            size="sm"
                            value={filters.is_followed_up}
                            onChange={(val) => applyFilters({ is_followed_up: val, page: 1 })}
                            options={[
                                { value: '', label: 'Semua Progress FU' },
                                { value: '1', label: 'Sudah di-Follow Up' },
                                { value: '0', label: 'Belum di-Follow Up' },
                            ]}
                            className="w-44"
                        />
                        <Select
                            size="sm"
                            align="right"
                            value={filters.nama_metro}
                            onChange={(val) => applyFilters({ nama_metro: val, page: 1 })}
                            options={[
                                { value: '', label: 'Semua Vendor Metro' },
                                ...metroOptions.map((m) => ({ value: m, label: m })),
                            ]}
                            className="w-48"
                        />
                        {(filters.status || filters.is_followed_up || filters.nama_metro || filters.search) && (
                            <button
                                type="button"
                                onClick={() => {
                                    setSearch('');
                                    router.get('/metro-reminders', {}, { preserveState: true, replace: true });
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
                                <th className="px-4 py-3 font-semibold">Status & FU</th>
                                <th className="px-4 py-3 font-semibold">Pelanggan / Tiket</th>
                                <th className="px-4 py-3 font-semibold">Vendor Metro</th>
                                <th className="px-4 py-3 font-semibold">Kendala & Update</th>
                                <th className="px-4 py-3 font-semibold">Durasi / Notif</th>
                                <th className="px-4 py-3 font-semibold text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[#e5e7eb]/70">
                            {records.data.length === 0 ? (
                                <tr><td colSpan={6} className="px-4 py-10 text-center text-[#70747d]">Belum ada reminder FU Metro.</td></tr>
                            ) : (
                                records.data.map((row) => {
                                    const isOpen = row.status.toLowerCase() === 'open';
                                    return (
                                        <tr key={row.id} className="hover:bg-[#f9fafb]/70">
                                            <td className="px-4 py-3 whitespace-nowrap space-y-1">
                                                <div>
                                                    <span className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[10px] font-semibold uppercase border ${isOpen ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200'}`}>
                                                        <span className={`h-1.5 w-1.5 rounded-full ${isOpen ? 'bg-rose-500' : 'bg-emerald-500'}`} />
                                                        {isOpen ? 'OPEN' : 'CLOSED'}
                                                    </span>
                                                </div>
                                                <div className="text-[11px] text-[#70747d]">
                                                    {isOpen ? (row.is_followed_up ? 'Sudah di-FU' : 'Belum di-FU') : 'Normal'}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="font-medium text-[#111827]">{row.nama_pelanggan}</div>
                                                {row.nomor_tiket && <div className="font-mono text-[10px] text-[#70747d]">#{row.nomor_tiket}</div>}
                                            </td>
                                            <td className="px-4 py-3 text-[#374151]">
                                                <div className="font-medium">{row.nama_metro}</div>
                                                {row.site_metro && <div className="text-[11px] text-[#70747d]">{row.site_metro}</div>}
                                            </td>
                                            <td className="px-4 py-3 max-w-xs">
                                                <div className="text-[#374151] truncate">{row.deskripsi_kendala || '-'}</div>
                                                {row.last_follow_up_note && <div className="text-[11px] text-[#2142e7] truncate">FU: {row.last_follow_up_note}</div>}
                                            </td>
                                            <td className="px-4 py-3 whitespace-nowrap text-[#4b5563]">
                                                <div>{row.duration_string || '-'}</div>
                                                <div className="text-[11px] text-[#70747d]">{row.notification_count}x · {row.interval_minutes}m</div>
                                            </td>
                                            <td className="px-4 py-3 text-center whitespace-nowrap">
                                                <div className="inline-flex items-center gap-1">
                                                    <button type="button" onClick={() => setViewing(row)} title="Periksa Progress" className="rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"><Eye className="h-3.5 w-3.5" /></button>
                                                    {isOpen && (
                                                        <>
                                                            <button type="button" onClick={() => setFuTarget(row)} title="Tandai Sudah FU" className="rounded-md p-1.5 text-[#2142e7] hover:bg-[#2142e7]/10"><MessageSquarePlus className="h-3.5 w-3.5" /></button>
                                                            <button type="button" onClick={() => setCloseTarget(row)} title="Close Gangguan" className="rounded-md p-1.5 text-[#111827] hover:bg-[#f3f4f6]"><CheckCircle2 className="h-3.5 w-3.5" /></button>
                                                            <button
                                                                type="button"
                                                                onClick={async () => {
                                                                    if ((await confirmAction(`Kirim notifikasi WhatsApp sekarang untuk "${row.nama_pelanggan}"?`))) {
                                                                        router.post(`/metro-reminders/${row.id}/send-wa`, {}, { preserveScroll: true });
                                                                    }
                                                                }}
                                                                title="Kirim Notifikasi WA Sekarang"
                                                                className="rounded-md p-1.5 text-[#2142e7] hover:bg-[#2142e7]/10"
                                                            >
                                                                <Send className="h-3.5 w-3.5" />
                                                            </button>
                                                        </>
                                                    )}
                                                    <button type="button" onClick={() => openEdit(row)} title="Edit" className="rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"><Pencil className="h-3.5 w-3.5" /></button>
                                                    <button type="button" onClick={async () => { if ((await confirmAction(`Hapus reminder "${row.nama_pelanggan}"?`))) router.delete(`/metro-reminders/${row.id}`, { preserveScroll: true }); }} title="Hapus" className="rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"><Trash2 className="h-3.5 w-3.5" /></button>
                                                </div>
                                            </td>
                                        </tr>
                                    );
                                })
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination data={records} />
            </div>

            {/* Create / Edit Modal */}
            <Modal open={formOpen} onClose={() => setFormOpen(false)} title={editing ? 'Edit Reminder FU Metro' : 'Tambah Gangguan Metro'} maxWidth="2xl">
                <form onSubmit={submitForm} className="space-y-4 text-xs">
                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Vendor Metro *</label>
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
                            <label className="block font-medium text-[#374151] mb-1">ID Metro / Circuit ID</label>
                            <Select
                                searchable
                                clearable
                                value={form.data.id_metro}
                                onChange={(val) => handleSelectCircuit(val)}
                                placeholder="Pilih ID Metro..."
                                options={[
                                    ...(form.data.id_metro &&
                                    !metroCircuits.some((c) => c.id_metro === form.data.id_metro)
                                        ? [{ value: form.data.id_metro, label: form.data.id_metro }]
                                        : []),
                                    ...metroCircuits
                                        .filter((c) => c.id_metro)
                                        .map((c) => ({
                                            value: c.id_metro!,
                                            label: `${c.id_metro} — ${c.nama_pelanggan}`,
                                        })),
                                ]}
                            />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Nama Pelanggan *</label>
                            <input type="text" required value={form.data.nama_pelanggan} onChange={(e) => form.setData('nama_pelanggan', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Nomor Tiket</label>
                            <input type="text" value={form.data.nomor_tiket} onChange={(e) => form.setData('nomor_tiket', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Site / Lokasi Metro</label>
                            <input type="text" value={form.data.site_metro} onChange={(e) => form.setData('site_metro', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Waktu Mulai Gangguan</label>
                            <input type="datetime-local" value={form.data.started_at} onChange={(e) => form.setData('started_at', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                    </div>

                    <div>
                        <label className="block font-medium text-[#374151] mb-1">Deskripsi Kendala Gangguan *</label>
                        <textarea rows={2} required value={form.data.deskripsi_kendala} onChange={(e) => form.setData('deskripsi_kendala', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Interval Pengingat (Menit)</label>
                            <input type="number" min={5} max={1440} value={form.data.interval_minutes} onChange={(e) => form.setData('interval_minutes', Number(e.target.value))} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2" />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Status Tiket</label>
                            <Select
                                value={form.data.status}
                                onChange={(val) => form.setData('status', val as 'open' | 'closed')}
                                options={[
                                    { value: 'open', label: 'Open (Pengingat Aktif)' },
                                    { value: 'closed', label: 'Closed (Pengingat Berhenti)' },
                                ]}
                            />
                        </div>
                    </div>

                    <div>
                        <label className="block font-medium text-[#374151] mb-1">Nomor Tujuan WhatsApp (pisahkan koma)</label>
                        <textarea rows={2} value={form.data.wa_recipients} onChange={(e) => form.setData('wa_recipients', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                    </div>

                    <div className="flex justify-end gap-2 pt-3 border-t border-[#e5e7eb]">
                        <button type="button" onClick={() => setFormOpen(false)} className="arcade-btn-ghost px-4 py-2 text-xs">Batal</button>
                        <button type="submit" disabled={form.processing} className="arcade-btn-primary px-5 py-2 text-xs">Simpan</button>
                    </div>
                </form>
            </Modal>

            {/* Upgraded Progress Timeline Modal */}
            <Modal
                open={Boolean(viewing)}
                onClose={() => setViewing(null)}
                title={viewing?.nama_pelanggan ?? 'Progress Follow-Up Metro'}
                subtitle={viewing ? `${viewing.nama_metro}${viewing.nomor_tiket ? ` · Tiket #${viewing.nomor_tiket}` : ''}` : ''}
                headerBadge={
                    viewing && (
                        <span
                            className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[10px] font-semibold uppercase border ${
                                viewing.status.toLowerCase() === 'open'
                                    ? 'bg-rose-50 text-rose-700 border-rose-200'
                                    : 'bg-emerald-50 text-emerald-700 border-emerald-200'
                            }`}
                        >
                            <span className={`h-1.5 w-1.5 rounded-full ${viewing.status.toLowerCase() === 'open' ? 'bg-rose-500' : 'bg-emerald-500'}`} />
                            {viewing.status}
                        </span>
                    )
                }
                footer={
                    viewing && (
                        <>
                            <div className="flex flex-wrap items-center gap-2">
                                {viewing.status.toLowerCase() === 'open' && (
                                    <>
                                        <button
                                            type="button"
                                            onClick={() => {
                                                const t = viewing;
                                                setViewing(null);
                                                setFuTarget(t);
                                            }}
                                            className="arcade-btn-primary h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                                        >
                                            <MessageSquarePlus className="h-3.5 w-3.5" />
                                            Tandai Sudah FU
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => {
                                                const t = viewing;
                                                setViewing(null);
                                                setCloseTarget(t);
                                            }}
                                            className="arcade-btn-ghost h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                                        >
                                            <CheckCircle2 className="h-3.5 w-3.5 text-emerald-600" />
                                            Close Gangguan
                                        </button>
                                    </>
                                )}
                            </div>
                            <button type="button" onClick={() => setViewing(null)} className="arcade-btn-ghost h-9 px-4 text-xs">
                                Tutup
                            </button>
                        </>
                    )
                }
                maxWidth="xl"
            >
                {viewing && (
                    <div className="space-y-4 text-xs">
                        <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            {[
                                ['Durasi', viewing.duration_string || '-'],
                                ['Notif WA', `${viewing.notification_count}x`],
                                ['ID Metro', viewing.id_metro || '-'],
                                ['Site', viewing.site_metro || '-'],
                            ].map(([k, v]) => (
                                <div key={k} className="rounded-[12px] border border-[#e5e7eb] bg-white px-3.5 py-2.5">
                                    <div className="text-[11px] text-[#70747d]">{k}</div>
                                    <div className="mt-0.5 font-semibold text-[#111827] truncate">{v}</div>
                                </div>
                            ))}
                        </div>
                        <div className="rounded-[14px] border border-[#e5e7eb] bg-white p-4">
                            <div className="text-[11px] font-semibold uppercase tracking-wider text-[#70747d] mb-1">
                                Deskripsi Kendala
                            </div>
                            <div className="text-[#111827] leading-relaxed">{viewing.deskripsi_kendala || '-'}</div>
                        </div>
                        <div className="rounded-[14px] border border-[#e5e7eb] bg-white p-4">
                            <div className="text-[11px] font-semibold uppercase tracking-wider text-[#70747d] mb-3">
                                Timeline Follow-Up & Notifikasi
                            </div>
                            {!viewing.logs || viewing.logs.length === 0 ? (
                                <div className="text-[#70747d] py-3 text-center">Belum ada riwayat log.</div>
                            ) : (
                                <div className="relative pl-5 space-y-4 before:absolute before:left-1.5 before:top-2 before:bottom-2 before:w-px before:bg-[#e5e7eb]">
                                    {viewing.logs.map((l) => (
                                        <div key={l.id} className="relative">
                                            <span className="absolute -left-5 top-1 h-3 w-3 rounded-full bg-[#2142e7]/15 border-2 border-[#2142e7]" />
                                            <div className="rounded-[10px] border border-[#e5e7eb] bg-[#f9fafb] p-3">
                                                <div className="flex items-center justify-between gap-2 text-[11px]">
                                                    <span className="font-semibold text-[#111827]">{l.user_name}</span>
                                                    <span className="text-[#70747d] font-mono text-[10px]">
                                                        {l.created_at?.slice(0, 16).replace('T', ' ')}
                                                    </span>
                                                </div>
                                                <div className="mt-1 text-[#374151] leading-relaxed">{l.notes}</div>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                )}
            </Modal>

            {/* Follow-up Modal */}
            <Modal open={Boolean(fuTarget)} onClose={() => setFuTarget(null)} title="Update Progress Follow Up" subtitle={fuTarget ? `${fuTarget.nama_pelanggan} · ${fuTarget.nama_metro}` : ''} maxWidth="md">
                <form onSubmit={submitFu} className="space-y-3 text-xs">
                    <div>
                        <label className="block font-medium text-[#374151] mb-1">Nama PIC / NOC *</label>
                        <input type="text" required value={fuForm.data.user_name} onChange={(e) => fuForm.setData('user_name', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2" />
                    </div>
                    <div>
                        <label className="block font-medium text-[#374151] mb-1">Catatan Perkembangan / Estimasi Terkini *</label>
                        <textarea rows={3} required value={fuForm.data.note} onChange={(e) => fuForm.setData('note', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                    </div>
                    <div className="flex justify-end gap-2">
                        <button type="button" onClick={() => setFuTarget(null)} className="arcade-btn-ghost px-4 py-2 text-xs">Batal</button>
                        <button type="submit" disabled={fuForm.processing} className="arcade-btn-primary px-4 py-2 text-xs">Simpan & Tandai FU</button>
                    </div>
                </form>
            </Modal>

            {/* Close Modal */}
            <Modal open={Boolean(closeTarget)} onClose={() => setCloseTarget(null)} title="Close Gangguan & Hentikan WA" subtitle={closeTarget ? `${closeTarget.nama_pelanggan} · ${closeTarget.nama_metro}` : ''} maxWidth="md">
                <form onSubmit={submitClose} className="space-y-3 text-xs">
                    <div>
                        <label className="block font-medium text-[#374151] mb-1">Nama PIC / Penutup Tiket *</label>
                        <input type="text" required value={closeForm.data.user_name} onChange={(e) => closeForm.setData('user_name', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2" />
                    </div>
                    <div>
                        <label className="block font-medium text-[#374151] mb-1">Catatan RFO / Solusi Penyelesaian</label>
                        <textarea rows={3} value={closeForm.data.closing_notes} onChange={(e) => closeForm.setData('closing_notes', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] px-3 py-2 outline-none focus:border-[#2142e7]" />
                    </div>
                    <div className="flex justify-end gap-2">
                        <button type="button" onClick={() => setCloseTarget(null)} className="arcade-btn-ghost px-4 py-2 text-xs">Batal</button>
                        <button type="submit" disabled={closeForm.processing} className="arcade-btn-primary px-4 py-2 text-xs">Ya, Close Gangguan</button>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
