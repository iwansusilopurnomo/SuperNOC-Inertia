import { Head, router, useForm } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import {
    Building2,
    Eye,
    MessageSquare,
    Monitor,
    Pencil,
    Plus,
    Search,
    ShieldCheck,
    Trash2,
    User,
} from '@/components/icons';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Modal from '@/components/Modal';
import Pagination from '@/components/Pagination';
import type { Paginated } from '@/types';

interface AktivasiRow {
    id: number;
    slug: string;
    nama_pelanggan: string;
    nama_layanan: string | null;
    kapasitas_layanan: string | null;
    vlan_id: string | null;
    nama_metro: string | null;
    site_metro: string | null;
    kapasitas_metro: string | null;
    use_firewall_drop_port_scan: boolean;
    screenshot_drop_port_scan: string | null;
    use_mac_telnet_config: boolean;
    screenshot_mac_telnet: string | null;
    use_ip_service: boolean;
    ip_service: string | null;
    screenshot_ip_service: string | null;
    use_backup_router: boolean;
    screenshot_backup_router: string | null;
    use_port_knocking: boolean;
    screenshot_port_knocking: string | null;
    port_knocking: string | null;
    use_romon: boolean;
    router_gateway_romon: string | null;
    password_romon: string | null;
    username_router: string | null;
    password_router: string | null;
    username_mrtg: string | null;
    password_mrtg: string | null;
    screenshot_the_dude: string | null;
    screenshot_mrtg: string | null;
    activation_date: string | null;
    keterangan_lainnya: string | null;
}

interface Props {
    records: Paginated<AktivasiRow>;
    filters: { search: string; per_page: number };
}

function nowLocal(): string {
    const d = new Date();
    const p = (n: number) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}T${p(d.getHours())}:${p(d.getMinutes())}`;
}

export default function AktivasiClients({ records, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<AktivasiRow | null>(null);
    const [viewing, setViewing] = useState<AktivasiRow | null>(null);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);

    const form = useForm({
        nama_pelanggan: '',
        nama_layanan: '',
        kapasitas_layanan: '',
        vlan_id: '',
        nama_metro: '',
        site_metro: '',
        kapasitas_metro: '',
        use_firewall_drop_port_scan: false,
        screenshot_drop_port_scan: null as File | null,
        use_mac_telnet_config: false,
        screenshot_mac_telnet: null as File | null,
        use_ip_service: false,
        ip_service: '',
        screenshot_ip_service: null as File | null,
        use_backup_router: false,
        screenshot_backup_router: null as File | null,
        use_port_knocking: false,
        screenshot_port_knocking: null as File | null,
        port_knocking: '',
        use_romon: false,
        router_gateway_romon: '',
        password_romon: '',
        username_router: '',
        password_router: '',
        username_mrtg: '',
        password_mrtg: '',
        screenshot_the_dude: null as File | null,
        screenshot_mrtg: null as File | null,
        activation_date: '',
        keterangan_lainnya: '',
    });

    const applySearch = (e: FormEvent) => {
        e.preventDefault();
        router.get('/aktivasi-client', { search }, { preserveState: true, replace: true });
    };

    const openCreate = () => {
        setEditing(null);
        form.reset();
        form.setData('activation_date', nowLocal());
        setModalOpen(true);
    };

    const openEdit = (row: AktivasiRow) => {
        setEditing(row);
        form.setData({
            nama_pelanggan: row.nama_pelanggan ?? '',
            nama_layanan: row.nama_layanan ?? '',
            kapasitas_layanan: row.kapasitas_layanan ?? '',
            vlan_id: row.vlan_id ?? '',
            nama_metro: row.nama_metro ?? '',
            site_metro: row.site_metro ?? '',
            kapasitas_metro: row.kapasitas_metro ?? '',
            use_firewall_drop_port_scan: Boolean(row.use_firewall_drop_port_scan),
            screenshot_drop_port_scan: null,
            use_mac_telnet_config: Boolean(row.use_mac_telnet_config),
            screenshot_mac_telnet: null,
            use_ip_service: Boolean(row.use_ip_service),
            ip_service: row.ip_service ?? '',
            screenshot_ip_service: null,
            use_backup_router: Boolean(row.use_backup_router),
            screenshot_backup_router: null,
            use_port_knocking: Boolean(row.use_port_knocking),
            screenshot_port_knocking: null,
            port_knocking: row.port_knocking ?? '',
            use_romon: Boolean(row.use_romon),
            router_gateway_romon: row.router_gateway_romon ?? '',
            password_romon: row.password_romon ?? '',
            username_router: row.username_router ?? '',
            password_router: row.password_router ?? '',
            username_mrtg: row.username_mrtg ?? '',
            password_mrtg: row.password_mrtg ?? '',
            screenshot_the_dude: null,
            screenshot_mrtg: null,
            activation_date: row.activation_date ? row.activation_date.replace(' ', 'T').slice(0, 16) : '',
            keterangan_lainnya: row.keterangan_lainnya ?? '',
        });
        setModalOpen(true);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.post(`/aktivasi-client/${editing.slug}`, {
                forceFormData: true,
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post('/aktivasi-client', {
                forceFormData: true,
                onSuccess: () => setModalOpen(false),
            });
        }
    };

    const toggleSelectAll = () => {
        setSelectedIds(selectedIds.length === records.data.length ? [] : records.data.map((r) => r.id));
    };

    const handleBulkDelete = async () => {
        if (!selectedIds.length || !(await confirmAction(`Hapus ${selectedIds.length} data aktivasi client?`))) return;
        router.post('/aktivasi-client/bulk-delete', { ids: selectedIds }, { onSuccess: () => setSelectedIds([]) });
    };

    return (
        <AppLayout title="Aktivasi Client">
            <Head title="Aktivasi Reseller" />

            <div className="arcade-card">
                {/* Header Row */}
                <div className="px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb] flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <div>
                        <h2 className="text-[15px] font-semibold text-[#111827] tracking-[-0.015em]">
                            Aktivasi Client
                        </h2>
                        <p className="mt-0.5 text-xs text-[#70747d]">
                            Daftar client yang sudah atau sedang diaktivasi layanan beserta checklist hardening router & monitoring.
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        {selectedIds.length > 0 && (
                            <button type="button" onClick={handleBulkDelete} className="arcade-btn-dark h-9 px-3.5 text-xs inline-flex items-center gap-1.5">
                                <Trash2 className="h-3.5 w-3.5" />
                                Hapus ({selectedIds.length})
                            </button>
                        )}
                        <button
                            type="button"
                            onClick={openCreate}
                            className="inline-flex items-center gap-1.5 arcade-btn-primary h-9 px-4 text-xs"
                        >
                            <Plus className="h-4 w-4" />
                            Tambah Aktivasi Client
                        </button>
                    </div>
                </div>

                {/* Search Toolbar */}
                <div className="px-5 py-3.5 bg-[#f9fafb]/60 border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-2.5">
                    <form onSubmit={applySearch} className="flex items-center gap-2 flex-1 min-w-[240px] max-w-md">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-[#70747d]" />
                            <input
                                type="text"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Cari pelanggan, layanan, VLAN, metro..."
                                className="h-9 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-9 pr-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                            />
                        </div>
                        <button type="submit" className="arcade-btn-dark h-9 px-4 text-xs shrink-0">
                            Cari
                        </button>
                    </form>
                    {filters.search && (
                        <button
                            type="button"
                            onClick={() => {
                                setSearch('');
                                router.get('/aktivasi-client', {}, { preserveState: true, replace: true });
                            }}
                            className="h-9 px-3 rounded-[10px] text-xs font-medium text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"
                        >
                            Reset
                        </button>
                    )}
                </div>

                <div className="overflow-x-auto">
                    <table className="w-full text-center text-xs">
                        <thead className="bg-[#f9fafb] text-[#4b5563] border-b border-[#e5e7eb]">
                            <tr>
                                <th className="px-4 py-3 w-8">
                                    <input
                                        type="checkbox"
                                        checked={records.data.length > 0 && selectedIds.length === records.data.length}
                                        onChange={toggleSelectAll}
                                        className="rounded border-[#d9dadc] text-[#2142e7]"
                                    />
                                </th>
                                <th className="px-4 py-3 font-semibold">Nama Pelanggan</th>
                                <th className="px-4 py-3 font-semibold">Layanan & Kapasitas</th>
                                <th className="px-4 py-3 font-semibold">VLAN ID</th>
                                <th className="px-4 py-3 font-semibold">Metro / Site</th>
                                <th className="px-4 py-3 font-semibold">Kapasitas Metro</th>
                                <th className="px-4 py-3 font-semibold">Hardening</th>
                                <th className="px-4 py-3 font-semibold text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[#e5e7eb]/70">
                            {records.data.length === 0 ? (
                                <tr>
                                    <td colSpan={8} className="px-4 py-10 text-center text-[#70747d]">
                                        Belum ada data aktivasi client.
                                    </td>
                                </tr>
                            ) : (
                                records.data.map((row) => {
                                    const checks = [
                                        row.use_firewall_drop_port_scan,
                                        row.use_mac_telnet_config,
                                        row.use_ip_service,
                                        row.use_backup_router,
                                        row.use_port_knocking,
                                        row.use_romon,
                                    ].filter(Boolean).length;

                                    return (
                                        <tr key={row.id} className="hover:bg-[#f9fafb]/70">
                                            <td className="px-4 py-3">
                                                <input
                                                    type="checkbox"
                                                    checked={selectedIds.includes(row.id)}
                                                    onChange={() =>
                                                        setSelectedIds((prev) =>
                                                            prev.includes(row.id)
                                                                ? prev.filter((x) => x !== row.id)
                                                                : [...prev, row.id]
                                                        )
                                                    }
                                                    className="rounded border-[#d9dadc] text-[#2142e7]"
                                                />
                                            </td>
                                            <td className="px-4 py-3 font-medium text-[#111827]">
                                                {row.nama_pelanggan}
                                            </td>
                                            <td className="px-4 py-3 text-[#4b5563]">
                                                <div>{row.nama_layanan || '-'}</div>
                                                {row.kapasitas_layanan && (
                                                    <div className="text-[11px] text-[#70747d]">
                                                        {row.kapasitas_layanan}
                                                    </div>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 font-mono text-[11px] text-[#4b5563]">
                                                {row.vlan_id || '-'}
                                            </td>
                                            <td className="px-4 py-3 text-[#4b5563]">
                                                <div>{row.nama_metro || '-'}</div>
                                                {row.site_metro && (
                                                    <div className="text-[11px] text-[#70747d]">
                                                        {row.site_metro}
                                                    </div>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-[#4b5563]">
                                                {row.kapasitas_metro || '-'}
                                            </td>
                                            <td className="px-4 py-3">
                                                <span className="inline-flex items-center gap-1 rounded-full bg-[#2142e7]/10 px-2.5 py-0.5 text-[11px] font-medium text-[#2142e7]">
                                                    <ShieldCheck className="h-3 w-3" />
                                                    {checks}/6
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-center whitespace-nowrap">
                                                <button
                                                    type="button"
                                                    onClick={() => setViewing(row)}
                                                    title="Lihat Detail"
                                                    className="rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"
                                                >
                                                    <Eye className="h-3.5 w-3.5" />
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => openEdit(row)}
                                                    title="Edit"
                                                    className="rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"
                                                >
                                                    <Pencil className="h-3.5 w-3.5" />
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={async () => {
                                                        if ((await confirmAction(`Hapus aktivasi "${row.nama_pelanggan}"?`))) {
                                                            router.delete(`/aktivasi-client/${row.slug}`, {
                                                                preserveScroll: true,
                                                            });
                                                        }
                                                    }}
                                                    title="Hapus"
                                                    className="rounded-md p-1.5 text-[#70747d] hover:bg-[#f3f4f6] hover:text-[#111827]"
                                                >
                                                    <Trash2 className="h-3.5 w-3.5" />
                                                </button>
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

            {/* 1:1 Filament DaftarAktivasiClientForm Modal */}
            <Modal
                open={modalOpen}
                onClose={() => setModalOpen(false)}
                title={editing ? 'Edit Aktivasi Client' : 'Tambah Aktivasi Client'}
                maxWidth="2xl"
            >
                <form onSubmit={submit} className="space-y-5 text-xs">
                    {/* 1. Data Pelanggan & Layanan */}
                    <section className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3">
                        <div className="flex items-center gap-2 text-[13px] font-semibold text-[#111827]">
                            <User className="h-4 w-4 text-[#2142e7]" />
                            <span>Data Pelanggan & Layanan</span>
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Nama Pelanggan *</label>
                                <input type="text" required value={form.data.nama_pelanggan} onChange={(e) => form.setData('nama_pelanggan', e.target.value)} placeholder="Masukkan nama pelanggan" className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Nama Layanan *</label>
                                <input type="text" required value={form.data.nama_layanan} onChange={(e) => form.setData('nama_layanan', e.target.value)} placeholder="Masukkan layanan pelanggan" className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Kapasitas Layanan *</label>
                                <input type="text" required value={form.data.kapasitas_layanan} onChange={(e) => form.setData('kapasitas_layanan', e.target.value)} placeholder="Masukkan kapasitas layanan pelanggan" className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">VLAN ID *</label>
                                <input type="text" required value={form.data.vlan_id} onChange={(e) => form.setData('vlan_id', e.target.value)} placeholder="Masukkan vlan-id layanan pelanggan" className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                            </div>
                        </div>
                    </section>

                    {/* 2. Informasi Metro */}
                    <section className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3">
                        <div className="flex items-center gap-2 text-[13px] font-semibold text-[#111827]">
                            <Building2 className="h-4 w-4 text-[#2142e7]" />
                            <span>Informasi Metro</span>
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Nama Vendor Metro *</label>
                                <input type="text" required value={form.data.nama_metro} onChange={(e) => form.setData('nama_metro', e.target.value)} placeholder="Masukkan nama vendor metro" className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Nama Site Metro *</label>
                                <input type="text" required value={form.data.site_metro} onChange={(e) => form.setData('site_metro', e.target.value)} placeholder="Masukkan nama site metro" className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Kapasitas Metro *</label>
                                <input type="text" required value={form.data.kapasitas_metro} onChange={(e) => form.setData('kapasitas_metro', e.target.value)} placeholder="Masukkan kapasitas metro" className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                            </div>
                        </div>
                    </section>

                    {/* 3. Konfigurasi Router & Monitoring */}
                    <section className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-4">
                        <div className="flex items-center gap-2 text-[13px] font-semibold text-[#111827]">
                            <ShieldCheck className="h-4 w-4 text-[#2142e7]" />
                            <span>Konfigurasi Router & Monitoring</span>
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div className="space-y-2 rounded-xl border border-[#e5e7eb] bg-white p-3">
                                <label className="flex items-center gap-2 font-medium text-[#111827]">
                                    <input type="checkbox" checked={form.data.use_firewall_drop_port_scan} onChange={(e) => form.setData('use_firewall_drop_port_scan', e.target.checked)} className="rounded border-[#d9dadc] text-[#2142e7]" />
                                    Menggunakan Firewall Drop Port Scan?
                                </label>
                                {form.data.use_firewall_drop_port_scan && (
                                    <input type="file" accept="image/*" onChange={(e) => form.setData('screenshot_drop_port_scan', e.target.files?.[0] ?? null)} className="w-full text-[11px]" />
                                )}
                            </div>

                            <div className="space-y-2 rounded-xl border border-[#e5e7eb] bg-white p-3">
                                <label className="flex items-center gap-2 font-medium text-[#111827]">
                                    <input type="checkbox" checked={form.data.use_mac_telnet_config} onChange={(e) => form.setData('use_mac_telnet_config', e.target.checked)} className="rounded border-[#d9dadc] text-[#2142e7]" />
                                    Mac Telnet Configuration
                                </label>
                                {form.data.use_mac_telnet_config && (
                                    <input type="file" accept="image/*" onChange={(e) => form.setData('screenshot_mac_telnet', e.target.files?.[0] ?? null)} className="w-full text-[11px]" />
                                )}
                            </div>

                            <div className="space-y-2 rounded-xl border border-[#e5e7eb] bg-white p-3">
                                <label className="flex items-center gap-2 font-medium text-[#111827]">
                                    <input type="checkbox" checked={form.data.use_ip_service} onChange={(e) => form.setData('use_ip_service', e.target.checked)} className="rounded border-[#d9dadc] text-[#2142e7]" />
                                    Menggunakan IP Service
                                </label>
                                {form.data.use_ip_service && (
                                    <div className="space-y-2">
                                        <input type="text" value={form.data.ip_service} onChange={(e) => form.setData('ip_service', e.target.value)} placeholder="Contoh: 10.10.10.1/24" className="w-full rounded-lg border border-[#e5e7eb] px-2.5 py-1.5" />
                                        <input type="file" accept="image/*" onChange={(e) => form.setData('screenshot_ip_service', e.target.files?.[0] ?? null)} className="w-full text-[11px]" />
                                    </div>
                                )}
                            </div>

                            <div className="space-y-2 rounded-xl border border-[#e5e7eb] bg-white p-3">
                                <label className="flex items-center gap-2 font-medium text-[#111827]">
                                    <input type="checkbox" checked={form.data.use_backup_router} onChange={(e) => form.setData('use_backup_router', e.target.checked)} className="rounded border-[#d9dadc] text-[#2142e7]" />
                                    Menggunakan Backup Router (Opsional)
                                </label>
                                {form.data.use_backup_router && (
                                    <input type="file" accept="image/*" onChange={(e) => form.setData('screenshot_backup_router', e.target.files?.[0] ?? null)} className="w-full text-[11px]" />
                                )}
                            </div>

                            <div className="space-y-2 rounded-xl border border-[#e5e7eb] bg-white p-3">
                                <label className="flex items-center gap-2 font-medium text-[#111827]">
                                    <input type="checkbox" checked={form.data.use_port_knocking} onChange={(e) => form.setData('use_port_knocking', e.target.checked)} className="rounded border-[#d9dadc] text-[#2142e7]" />
                                    Menggunakan Port Knocking (Opsional)
                                </label>
                                {form.data.use_port_knocking && (
                                    <div className="space-y-2">
                                        <input type="text" value={form.data.port_knocking} onChange={(e) => form.setData('port_knocking', e.target.value)} placeholder="Contoh: 7000,8000" className="w-full rounded-lg border border-[#e5e7eb] px-2.5 py-1.5" />
                                        <input type="file" accept="image/*" onChange={(e) => form.setData('screenshot_port_knocking', e.target.files?.[0] ?? null)} className="w-full text-[11px]" />
                                    </div>
                                )}
                            </div>

                            <div className="space-y-2 rounded-xl border border-[#e5e7eb] bg-white p-3">
                                <label className="flex items-center gap-2 font-medium text-[#111827]">
                                    <input type="checkbox" checked={form.data.use_romon} onChange={(e) => form.setData('use_romon', e.target.checked)} className="rounded border-[#d9dadc] text-[#2142e7]" />
                                    Menggunakan RoMon
                                </label>
                                {form.data.use_romon && (
                                    <div className="space-y-2">
                                        <input type="text" value={form.data.router_gateway_romon} onChange={(e) => form.setData('router_gateway_romon', e.target.value)} placeholder="Router Gateway RoMon" className="w-full rounded-lg border border-[#e5e7eb] px-2.5 py-1.5" />
                                        <input type="text" value={form.data.password_romon} onChange={(e) => form.setData('password_romon', e.target.value)} placeholder="Password RoMon" className="w-full rounded-lg border border-[#e5e7eb] px-2.5 py-1.5" />
                                    </div>
                                )}
                            </div>

                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Username Router</label>
                                <input type="text" value={form.data.username_router} onChange={(e) => form.setData('username_router', e.target.value)} placeholder="Masukkan username router" className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Password Router</label>
                                <input type="text" value={form.data.password_router} onChange={(e) => form.setData('password_router', e.target.value)} placeholder="Masukkan password router" className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                            </div>
                        </div>
                    </section>

                    {/* 4. Monitoring */}
                    <section className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3">
                        <div className="flex items-center gap-2 text-[13px] font-semibold text-[#111827]">
                            <Monitor className="h-4 w-4 text-[#2142e7]" />
                            <span>Monitoring</span>
                        </div>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Username MRTG *</label>
                                <input type="text" required value={form.data.username_mrtg} onChange={(e) => form.setData('username_mrtg', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Password MRTG *</label>
                                <input type="text" required value={form.data.password_mrtg} onChange={(e) => form.setData('password_mrtg', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Screenshot Monitoring The Dude</label>
                                <input type="file" accept="image/*" onChange={(e) => form.setData('screenshot_the_dude', e.target.files?.[0] ?? null)} className="w-full text-[11px]" />
                            </div>
                            <div>
                                <label className="block font-medium text-[#374151] mb-1">Screenshot Traffic MRTG</label>
                                <input type="file" accept="image/*" onChange={(e) => form.setData('screenshot_mrtg', e.target.files?.[0] ?? null)} className="w-full text-[11px]" />
                            </div>
                        </div>
                    </section>

                    {/* 5. Lainnya */}
                    <section className="rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4 space-y-3">
                        <div className="flex items-center gap-2 text-[13px] font-semibold text-[#111827]">
                            <MessageSquare className="h-4 w-4 text-[#2142e7]" />
                            <span>Lainnya</span>
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Tanggal Aktivasi atau Layanan Aktif *</label>
                            <input type="datetime-local" required value={form.data.activation_date} onChange={(e) => form.setData('activation_date', e.target.value)} className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Keterangan Lainnya</label>
                            <textarea rows={3} value={form.data.keterangan_lainnya} onChange={(e) => form.setData('keterangan_lainnya', e.target.value)} placeholder="Catatan tambahan, troubleshooting, dsb." className="w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 py-2 outline-none focus:border-[#2142e7]" />
                        </div>
                    </section>

                    <div className="flex justify-end gap-2 pt-3 border-t border-[#e5e7eb]">
                        <button type="button" onClick={() => setModalOpen(false)} className="arcade-btn-ghost px-4 py-2 text-xs">
                            Batal
                        </button>
                        <button type="submit" disabled={form.processing} className="arcade-btn-primary px-5 py-2 text-xs">
                            {form.processing ? 'Menyimpan...' : 'Simpan'}
                        </button>
                    </div>
                </form>
            </Modal>

            {/* Upgraded Arcade View Detail Modal */}
            <Modal
                open={Boolean(viewing)}
                onClose={() => setViewing(null)}
                title={viewing?.nama_pelanggan ?? 'Detail Aktivasi Client'}
                subtitle={viewing ? `${viewing.nama_layanan || '-'} · ${viewing.kapasitas_layanan || '-'}` : ''}
                headerBadge={
                    viewing && (
                        <span className="inline-flex items-center gap-1 rounded-full bg-[#2142e7]/10 px-2.5 py-0.5 text-[11px] font-semibold text-[#2142e7]">
                            VLAN {viewing.vlan_id || '-'}
                        </span>
                    )
                }
                footer={
                    viewing && (
                        <>
                            <span className="text-xs text-[#70747d]">
                                Aktivasi: <strong className="text-[#111827]">{viewing.activation_date || '-'}</strong>
                            </span>
                            <div className="flex items-center gap-2">
                                <button
                                    type="button"
                                    onClick={() => {
                                        const t = viewing;
                                        setViewing(null);
                                        openEdit(t);
                                    }}
                                    className="arcade-btn-primary h-9 px-4 text-xs inline-flex items-center gap-1.5"
                                >
                                    <Pencil className="h-3.5 w-3.5" />
                                    Edit Aktivasi
                                </button>
                                <button type="button" onClick={() => setViewing(null)} className="arcade-btn-ghost h-9 px-4 text-xs">
                                    Tutup
                                </button>
                            </div>
                        </>
                    )
                }
                maxWidth="2xl"
            >
                {viewing && (
                    <div className="space-y-4 text-xs">
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                                <div className="px-4 py-2.5 border-b border-[#e5e7eb] bg-[#f9fafb] font-semibold text-[#111827]">
                                    Layanan & Metro
                                </div>
                                <dl className="divide-y divide-[#e5e7eb]/70 px-4">
                                    {[
                                        ['Nama Layanan', viewing.nama_layanan || '-'],
                                        ['Kapasitas Layanan', viewing.kapasitas_layanan || '-'],
                                        ['Vendor Metro', viewing.nama_metro || '-'],
                                        ['Site Metro', viewing.site_metro || '-'],
                                        ['Kapasitas Metro', viewing.kapasitas_metro || '-'],
                                    ].map(([k, v]) => (
                                        <div key={k} className="py-2 flex justify-between gap-3">
                                            <dt className="text-[#70747d]">{k}</dt>
                                            <dd className="font-medium text-[#111827] text-right">{v}</dd>
                                        </div>
                                    ))}
                                </dl>
                            </div>

                            <div className="rounded-[14px] border border-[#e5e7eb] bg-white overflow-hidden">
                                <div className="px-4 py-2.5 border-b border-[#e5e7eb] bg-[#f9fafb] font-semibold text-[#111827]">
                                    Kredensial & Akses
                                </div>
                                <dl className="divide-y divide-[#e5e7eb]/70 px-4">
                                    {[
                                        ['Router User / Pass', `${viewing.username_router || '-'} / ${viewing.password_router || '-'}`],
                                        ['MRTG User / Pass', `${viewing.username_mrtg || '-'} / ${viewing.password_mrtg || '-'}`],
                                        ['IP Service', viewing.ip_service || '-'],
                                        ['Port Knocking', viewing.port_knocking || '-'],
                                        ['RoMon GW / Pass', `${viewing.router_gateway_romon || '-'} / ${viewing.password_romon || '-'}`],
                                    ].map(([k, v]) => (
                                        <div key={k} className="py-2 flex justify-between gap-3">
                                            <dt className="text-[#70747d]">{k}</dt>
                                            <dd className="font-mono text-[11px] font-medium text-[#111827] text-right">{v}</dd>
                                        </div>
                                    ))}
                                </dl>
                            </div>
                        </div>

                        <div className="rounded-[14px] border border-[#e5e7eb] bg-white p-4">
                            <div className="text-[11px] font-semibold uppercase tracking-wider text-[#70747d] mb-2.5">
                                Checklist Hardening Router
                            </div>
                            <div className="flex flex-wrap gap-2">
                                {([
                                    ['Drop Port Scan', viewing.use_firewall_drop_port_scan],
                                    ['MAC Telnet', viewing.use_mac_telnet_config],
                                    ['IP Service', viewing.use_ip_service],
                                    ['Backup Router', viewing.use_backup_router],
                                    ['Port Knocking', viewing.use_port_knocking],
                                    ['RoMon', viewing.use_romon],
                                ] as const).map(([label, enabled]) => (
                                    <span
                                        key={label}
                                        className={`inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[11px] font-medium border ${
                                            enabled
                                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                : 'bg-[#f3f4f6] text-[#70747d] border-[#e5e7eb]'
                                        }`}
                                    >
                                        <span className={`h-1.5 w-1.5 rounded-full ${enabled ? 'bg-emerald-500' : 'bg-[#d9dadc]'}`} />
                                        {label}
                                    </span>
                                ))}
                            </div>
                        </div>

                        {viewing.keterangan_lainnya && (
                            <div className="rounded-[14px] border border-[#e5e7eb] bg-white p-4">
                                <div className="text-[11px] font-semibold uppercase tracking-wider text-[#70747d] mb-1">
                                    Keterangan Lainnya
                                </div>
                                <div className="text-[#111827] whitespace-pre-wrap leading-relaxed">
                                    {viewing.keterangan_lainnya}
                                </div>
                            </div>
                        )}

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            {(
                                [
                                    ['Drop Port Scan', viewing.screenshot_drop_port_scan],
                                    ['MAC Telnet', viewing.screenshot_mac_telnet],
                                    ['IP Service', viewing.screenshot_ip_service],
                                    ['Backup Router', viewing.screenshot_backup_router],
                                    ['Port Knocking', viewing.screenshot_port_knocking],
                                    ['The Dude', viewing.screenshot_the_dude],
                                    ['Traffic MRTG', viewing.screenshot_mrtg],
                                ] as const
                            )
                                .filter(([, src]) => Boolean(src))
                                .map(([label, src]) => (
                                    <a
                                        key={label}
                                        href={`/storage/${src}`}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="rounded-[14px] border border-[#e5e7eb] overflow-hidden bg-white hover:border-[#2142e7] transition-colors block"
                                    >
                                        <div className="px-3.5 py-2 bg-[#f9fafb] border-b border-[#e5e7eb] font-medium text-[#374151]">
                                            {label}
                                        </div>
                                        <img src={`/storage/${src}`} alt={label} className="w-full max-h-52 object-contain bg-[#f9fafb]" />
                                    </a>
                                ))}
                        </div>
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
