import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowRight,
    CableLink,
    ChevronLeft,
    LayoutDashboard,
    Search,
    Server,
    Trash2,
} from '@/components/icons';
import { confirmAction } from '@/components/ConfirmDialog';
import { useEffect, useMemo, useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';

type PortStatus = 'kosong' | 'terpakai' | 'progress' | 'bad_core' | 'reserved';

interface LinkedInterkoneksi {
    id: number;
    label_interkoneksi: string;
    tenant_interkoneksi: string;
    nama_pelanggan: string | null;
    dest_interkoneksi: string;
    arah_interkoneksi: string | null;
    port_label: string;
    port_switch: string | null;
    kabel_interkoneksi: string | null;
    sfp_interkoneksi: string | null;
    tipe_sfp: string | null;
    kapasitas_interkoneksi: string | null;
    status_interkoneksi: string | null;
    keterangan_interkoneksi: string | null;
}

interface PortItem {
    port_number: number;
    status: PortStatus;
    deskripsi: string;
    keterangan: string;
    has_manual: boolean;
    interkoneksi: LinkedInterkoneksi | null;
}

interface OtbInfo {
    id: number;
    nama_otb: string;
    nama_rack: string[];
    lokasi_otb: string | null;
    jenis_perangkat: string | null;
    tipe_perangkat: string | null;
    vendor_perangkat: string | null;
    kabel_otb: string | null;
    sn_perangkat: string | null;
    kapasitas_otb: number;
    terpakai_otb: number;
    sisa_otb: number;
}

interface Props {
    otb: OtbInfo;
    ports: PortItem[];
}

const STATUS_META: Record<
    PortStatus,
    { label: string; tile: string; dot: string; badge: string; bar: string }
> = {
    kosong: {
        label: 'Kosong',
        tile: 'border-[#e5e7eb] bg-white hover:border-[#2142e7]/50 text-[#4b5563]',
        dot: 'bg-[#d1d5db]',
        badge: 'bg-[#f3f4f6] text-[#4b5563] border-[#e5e7eb]',
        bar: 'bg-[#e5e7eb]',
    },
    terpakai: {
        label: 'Terpakai',
        tile: 'border-emerald-300 bg-emerald-50/80 hover:border-emerald-500 text-emerald-900',
        dot: 'bg-emerald-500',
        badge: 'bg-emerald-50 text-emerald-700 border-emerald-200',
        bar: 'bg-emerald-500',
    },
    progress: {
        label: 'Progress',
        tile: 'border-amber-300 bg-amber-50/80 hover:border-amber-500 text-amber-900',
        dot: 'bg-amber-500',
        badge: 'bg-amber-50 text-amber-700 border-amber-200',
        bar: 'bg-amber-500',
    },
    bad_core: {
        label: 'Bad Core',
        tile: 'border-rose-300 bg-rose-50/80 hover:border-rose-500 text-rose-900',
        dot: 'bg-rose-500',
        badge: 'bg-rose-50 text-rose-700 border-rose-200',
        bar: 'bg-rose-500',
    },
    reserved: {
        label: 'Reserved',
        tile: 'border-indigo-300 bg-indigo-50/80 hover:border-indigo-500 text-indigo-900',
        dot: 'bg-indigo-500',
        badge: 'bg-indigo-50 text-indigo-700 border-indigo-200',
        bar: 'bg-indigo-500',
    },
};

const STATUS_LIST: PortStatus[] = ['kosong', 'terpakai', 'progress', 'bad_core', 'reserved'];

function displayPortSummary(port: PortItem): string {
    if (port.deskripsi.trim() !== '') return port.deskripsi;
    if (port.interkoneksi) {
        return port.interkoneksi.nama_pelanggan || port.interkoneksi.dest_interkoneksi || port.interkoneksi.label_interkoneksi;
    }
    return '';
}

export default function DataOtbPorts({ otb, ports }: Props) {
    const [selectedPortNumber, setSelectedPortNumber] = useState<number | null>(
        ports.length > 0 ? ports[0].port_number : null
    );
    const [statusFilter, setStatusFilter] = useState<'all' | PortStatus>('all');
    const [query, setQuery] = useState('');
    const [viewMode, setViewMode] = useState<'grid' | 'table'>('grid');

    const selectedPort = useMemo(
        () => ports.find((p) => p.port_number === selectedPortNumber) ?? null,
        [ports, selectedPortNumber]
    );

    const form = useForm({
        status: 'kosong' as PortStatus,
        deskripsi: '',
        keterangan: '',
    });

    useEffect(() => {
        if (!selectedPort) return;
        form.setData({
            status: selectedPort.status,
            deskripsi: selectedPort.deskripsi,
            keterangan: selectedPort.keterangan,
        });
        form.clearErrors();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [selectedPortNumber, selectedPort?.status, selectedPort?.deskripsi, selectedPort?.keterangan]);

    const counts = useMemo(() => {
        const result: Record<PortStatus, number> = {
            kosong: 0,
            terpakai: 0,
            progress: 0,
            bad_core: 0,
            reserved: 0,
        };
        for (const p of ports) {
            result[p.status] = (result[p.status] ?? 0) + 1;
        }
        return result;
    }, [ports]);

    const usedTotal = otb.kapasitas_otb - counts.kosong;
    const utilizationPct = otb.kapasitas_otb > 0 ? Math.round((usedTotal / otb.kapasitas_otb) * 100) : 0;

    const filteredPorts = useMemo(() => {
        const q = query.trim().toLowerCase();
        return ports.filter((p) => {
            if (statusFilter !== 'all' && p.status !== statusFilter) return false;
            if (!q) return true;
            const hay = [
                `port ${p.port_number}`,
                String(p.port_number),
                p.deskripsi,
                p.keterangan,
                p.interkoneksi?.label_interkoneksi ?? '',
                p.interkoneksi?.nama_pelanggan ?? '',
                p.interkoneksi?.tenant_interkoneksi ?? '',
                p.interkoneksi?.dest_interkoneksi ?? '',
            ]
                .join(' ')
                .toLowerCase();
            return hay.includes(q);
        });
    }, [ports, statusFilter, query]);

    const handleSave = (e: FormEvent) => {
        e.preventDefault();
        if (!selectedPort) return;
        form.put(`/data-otb/${otb.id}/ports/${selectedPort.port_number}`, {
            preserveScroll: true,
        });
    };

    const handleReset = async () => {
        if (!selectedPort) return;
        if (!(await confirmAction(`Kosongkan data manual pada Port ${selectedPort.port_number}?`))) return;
        router.delete(`/data-otb/${otb.id}/ports/${selectedPort.port_number}`, {
            preserveScroll: true,
        });
    };

    return (
        <AppLayout title={`Visualisasi Port · ${otb.nama_otb}`}>
            <Head title={`Port ${otb.nama_otb}`} />

            <div className="space-y-4">
                <div>
                    <Link
                        href="/data-otb"
                        className="inline-flex items-center gap-1 text-xs font-medium text-[#4b5563] hover:text-[#111827]"
                    >
                        <ChevronLeft className="h-3.5 w-3.5" /> Kembali ke Data OTB
                    </Link>
                </div>

                {/* Device Header & Utilization */}
                <div className="arcade-card p-4 sm:p-5 space-y-4">
                    <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                        <div className="flex items-start gap-3">
                            <div className="h-11 w-11 shrink-0 rounded-xl bg-[#2142e7]/10 text-[#2142e7] flex items-center justify-center">
                                <Server className="h-5 w-5" />
                            </div>
                            <div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <h2 className="text-[16px] font-bold text-[#111827]">{otb.nama_otb}</h2>
                                    {otb.jenis_perangkat && (
                                        <span className="rounded-full bg-[#2142e7]/10 px-2.5 py-0.5 text-[10px] font-semibold text-[#2142e7]">
                                            {otb.jenis_perangkat}
                                        </span>
                                    )}
                                    {otb.lokasi_otb && (
                                        <span className="rounded-full bg-[#f3f4f6] px-2.5 py-0.5 text-[10px] font-semibold text-[#4b5563]">
                                            {otb.lokasi_otb}
                                        </span>
                                    )}
                                </div>
                                <div className="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-[#70747d]">
                                    {otb.nama_rack.length > 0 && <span>Rack: {otb.nama_rack.join(', ')}</span>}
                                    {otb.vendor_perangkat && <span>Vendor: {otb.vendor_perangkat}</span>}
                                    {otb.tipe_perangkat && <span>Tipe: {otb.tipe_perangkat}</span>}
                                    {otb.sn_perangkat && <span className="font-mono">SN: {otb.sn_perangkat}</span>}
                                </div>
                            </div>
                        </div>

                        <div className="text-left lg:text-right">
                            <div className="text-[11px] text-[#70747d]">Utilisasi Port</div>
                            <div className="text-lg font-bold font-mono text-[#111827]">
                                {usedTotal} / {otb.kapasitas_otb}{' '}
                                <span className="text-xs font-semibold text-[#2142e7]">({utilizationPct}%)</span>
                            </div>
                        </div>
                    </div>

                    {/* Stacked Utilization Bar */}
                    {otb.kapasitas_otb > 0 && (
                        <div className="h-2.5 w-full overflow-hidden rounded-full bg-[#f3f4f6] flex">
                            {(['terpakai', 'progress', 'reserved', 'bad_core'] as PortStatus[]).map((st) => {
                                const pct = (counts[st] / otb.kapasitas_otb) * 100;
                                if (pct <= 0) return null;
                                return (
                                    <div
                                        key={st}
                                        style={{ width: `${pct}%` }}
                                        title={`${STATUS_META[st].label}: ${counts[st]} port`}
                                        className={`${STATUS_META[st].bar} transition-all`}
                                    />
                                );
                            })}
                        </div>
                    )}

                    {/* Status Filter Pills */}
                    <div className="flex flex-wrap items-center justify-between gap-2.5 pt-1">
                        <div className="flex flex-wrap items-center gap-1.5">
                            <button
                                type="button"
                                onClick={() => setStatusFilter('all')}
                                className={`h-8 rounded-full px-3 text-[11px] font-semibold transition-colors border ${
                                    statusFilter === 'all'
                                        ? 'bg-[#111827] text-white border-[#111827]'
                                        : 'bg-white text-[#4b5563] border-[#e5e7eb] hover:bg-[#f9fafb]'
                                }`}
                            >
                                Semua ({otb.kapasitas_otb})
                            </button>
                            {STATUS_LIST.map((st) => (
                                <button
                                    key={st}
                                    type="button"
                                    onClick={() => setStatusFilter(statusFilter === st ? 'all' : st)}
                                    className={`h-8 rounded-full px-3 text-[11px] font-semibold transition-colors border inline-flex items-center gap-1.5 ${
                                        statusFilter === st
                                            ? 'ring-2 ring-[#2142e7]/25 ' + STATUS_META[st].badge
                                            : 'bg-white text-[#4b5563] border-[#e5e7eb] hover:bg-[#f9fafb]'
                                    }`}
                                >
                                    <span className={`h-2 w-2 rounded-full ${STATUS_META[st].dot}`} />
                                    {STATUS_META[st].label} ({counts[st]})
                                </button>
                            ))}
                        </div>

                        <div className="flex items-center gap-2">
                            <div className="relative w-56">
                                <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-[#70747d]" />
                                <input
                                    type="text"
                                    value={query}
                                    onChange={(e) => setQuery(e.target.value)}
                                    placeholder="Cari port, arah, pelanggan..."
                                    className="h-8 w-full rounded-[10px] border border-[#e5e7eb] bg-white pl-8 pr-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                />
                            </div>
                            <div className="grid grid-cols-2 rounded-[10px] bg-[#f3f4f6] p-0.5">
                                <button
                                    type="button"
                                    onClick={() => setViewMode('grid')}
                                    className={`h-7 px-2.5 rounded-[8px] text-[11px] font-semibold inline-flex items-center gap-1 ${
                                        viewMode === 'grid' ? 'bg-white text-[#111827] shadow-xs' : 'text-[#4b5563]'
                                    }`}
                                >
                                    <LayoutDashboard className="h-3 w-3" /> Grid
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setViewMode('table')}
                                    className={`h-7 px-2.5 rounded-[8px] text-[11px] font-semibold ${
                                        viewMode === 'table' ? 'bg-white text-[#111827] shadow-xs' : 'text-[#4b5563]'
                                    }`}
                                >
                                    Tabel
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {/* Main Workspace: Visual Grid/Table + Editor Panel */}
                <div className="grid grid-cols-1 xl:grid-cols-3 gap-4 items-start">
                    <div className="xl:col-span-2 arcade-card overflow-hidden">
                        <div className="px-5 py-3 border-b border-[#e5e7eb] flex items-center justify-between">
                            <span className="text-xs font-semibold text-[#111827]">
                                Visualisasi Port ({filteredPorts.length} port ditampilkan)
                            </span>
                            <span className="text-[11px] text-[#70747d]">Klik port untuk melihat / edit deskripsi</span>
                        </div>

                        {otb.kapasitas_otb === 0 ? (
                            <div className="px-5 py-12 text-center text-xs text-[#70747d]">
                                Kapasitas OTB masih 0. Edit data OTB terlebih dahulu untuk menentukan jumlah port.
                            </div>
                        ) : filteredPorts.length === 0 ? (
                            <div className="px-5 py-12 text-center text-xs text-[#70747d]">
                                Tidak ada port yang cocok dengan filter pencarian.
                            </div>
                        ) : viewMode === 'grid' ? (
                            <div className="p-4 grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-2.5">
                                {filteredPorts.map((port) => {
                                    const meta = STATUS_META[port.status];
                                    const selected = port.port_number === selectedPortNumber;
                                    const summary = displayPortSummary(port);
                                    return (
                                        <button
                                            key={port.port_number}
                                            type="button"
                                            onClick={() => setSelectedPortNumber(port.port_number)}
                                            className={`group rounded-[12px] border p-2.5 text-left transition-all flex flex-col justify-between min-h-[76px] ${meta.tile} ${
                                                selected ? 'ring-2 ring-[#2142e7] border-[#2142e7] shadow-sm' : ''
                                            }`}
                                        >
                                            <div className="flex items-center justify-between gap-1">
                                                <span className="font-mono text-xs font-bold">
                                                    P{String(port.port_number).padStart(2, '0')}
                                                </span>
                                                <div className="flex items-center gap-1">
                                                    {port.interkoneksi && (
                                                        <span className="rounded bg-[#2142e7]/10 px-1 py-0.5 text-[8px] font-bold text-[#2142e7]">
                                                            IKN
                                                        </span>
                                                    )}
                                                    <span className={`h-2 w-2 rounded-full ${meta.dot}`} />
                                                </div>
                                            </div>
                                            <p className="mt-1.5 text-[10px] leading-tight line-clamp-2 opacity-90">
                                                {summary || <span className="opacity-50 italic">Kosong</span>}
                                            </p>
                                        </button>
                                    );
                                })}
                            </div>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-xs">
                                    <thead className="bg-[#f9fafb] border-b border-[#e5e7eb] text-[#4b5563]">
                                        <tr>
                                            <th className="px-4 py-2.5 text-center font-semibold w-20">Port</th>
                                            <th className="px-3 py-2.5 text-left font-semibold">Arah / Deskripsi</th>
                                            <th className="px-3 py-2.5 text-left font-semibold">Keterangan</th>
                                            <th className="px-3 py-2.5 text-center font-semibold w-28">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-[#e5e7eb]">
                                        {filteredPorts.map((port) => {
                                            const meta = STATUS_META[port.status];
                                            const selected = port.port_number === selectedPortNumber;
                                            return (
                                                <tr
                                                    key={port.port_number}
                                                    onClick={() => setSelectedPortNumber(port.port_number)}
                                                    className={`cursor-pointer transition-colors ${
                                                        selected ? 'bg-[#2142e7]/[0.06]' : 'hover:bg-[#f9fafb]'
                                                    }`}
                                                >
                                                    <td className="px-4 py-2.5 text-center font-mono font-semibold text-[#111827]">
                                                        Port {port.port_number}
                                                    </td>
                                                    <td className="px-3 py-2.5 text-[#111827]">
                                                        <div className="flex items-center gap-1.5">
                                                            <span>{displayPortSummary(port) || '-'}</span>
                                                            {port.interkoneksi && (
                                                                <span className="rounded bg-[#2142e7]/10 px-1.5 py-0.5 text-[9px] font-bold text-[#2142e7]">
                                                                    IKN
                                                                </span>
                                                            )}
                                                        </div>
                                                    </td>
                                                    <td className="px-3 py-2.5 text-[#4b5563]">
                                                        {port.keterangan || port.interkoneksi?.keterangan_interkoneksi || '-'}
                                                    </td>
                                                    <td className="px-3 py-2.5 text-center">
                                                        <span
                                                            className={`inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-semibold ${meta.badge}`}
                                                        >
                                                            <span className={`h-1.5 w-1.5 rounded-full ${meta.dot}`} />
                                                            {meta.label}
                                                        </span>
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </div>

                    {/* Sticky Port Editor Panel */}
                    <div className="arcade-card p-4 sm:p-5 xl:sticky xl:top-20 space-y-4">
                        {!selectedPort ? (
                            <p className="text-xs text-[#70747d] text-center py-6">
                                Pilih salah satu port pada visualisasi untuk mengedit detailnya.
                            </p>
                        ) : (
                            <>
                                <div className="flex items-center justify-between gap-2 pb-3 border-b border-[#e5e7eb]">
                                    <div>
                                        <h3 className="text-sm font-bold text-[#111827] font-mono">
                                            Port {selectedPort.port_number}
                                        </h3>
                                        <p className="text-[11px] text-[#70747d]">{otb.nama_otb}</p>
                                    </div>
                                    <span
                                        className={`inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ${STATUS_META[selectedPort.status].badge}`}
                                    >
                                        <span className={`h-1.5 w-1.5 rounded-full ${STATUS_META[selectedPort.status].dot}`} />
                                        {STATUS_META[selectedPort.status].label}
                                    </span>
                                </div>

                                <form onSubmit={handleSave} className="space-y-3.5">
                                    <div>
                                        <label className="block text-xs font-medium text-[#374151] mb-1.5">
                                            Status Port
                                        </label>
                                        <div className="grid grid-cols-2 gap-1.5">
                                            {STATUS_LIST.map((st) => (
                                                <button
                                                    key={st}
                                                    type="button"
                                                    onClick={() => form.setData('status', st)}
                                                    className={`h-8 rounded-[9px] border px-2.5 text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 transition-all ${
                                                        form.data.status === st
                                                            ? 'border-[#2142e7] bg-[#2142e7]/10 text-[#2142e7]'
                                                            : 'border-[#e5e7eb] bg-white text-[#4b5563] hover:bg-[#f9fafb]'
                                                    }`}
                                                >
                                                    <span className={`h-2 w-2 rounded-full ${STATUS_META[st].dot}`} />
                                                    {STATUS_META[st].label}
                                                </button>
                                            ))}
                                        </div>
                                    </div>

                                    <div>
                                        <label className="block text-xs font-medium text-[#374151] mb-1">
                                            Deskripsi / Arah Interkoneksi
                                        </label>
                                        <input
                                            type="text"
                                            value={form.data.deskripsi}
                                            onChange={(e) => form.setData('deskripsi', e.target.value)}
                                            placeholder="cth. iForte 100G SAC, TO MMR IDC7 Port 11"
                                            className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                        />
                                        {form.errors.deskripsi && (
                                            <p className="mt-1 text-[11px] text-rose-600">{form.errors.deskripsi}</p>
                                        )}
                                    </div>

                                    <div>
                                        <label className="block text-xs font-medium text-[#374151] mb-1">
                                            Keterangan / Catatan
                                        </label>
                                        <textarea
                                            rows={3}
                                            value={form.data.keterangan}
                                            onChange={(e) => form.setData('keterangan', e.target.value)}
                                            placeholder="cth. Bad core, ON form, relokasi 271026..."
                                            className="w-full rounded-[12px] border border-[#e5e7eb] bg-white p-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                        />
                                        {form.errors.keterangan && (
                                            <p className="mt-1 text-[11px] text-rose-600">{form.errors.keterangan}</p>
                                        )}
                                    </div>

                                    <div className="flex items-center gap-2 pt-1">
                                        <button
                                            type="submit"
                                            disabled={form.processing}
                                            className="arcade-btn-primary h-9 px-4 text-xs flex-1"
                                        >
                                            {form.processing ? 'Menyimpan...' : 'Simpan Port'}
                                        </button>
                                        {selectedPort.has_manual && (
                                            <button
                                                type="button"
                                                onClick={handleReset}
                                                title="Kosongkan data manual"
                                                className="h-9 px-3 rounded-[10px] border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 inline-flex items-center gap-1 text-xs font-semibold"
                                            >
                                                <Trash2 className="h-3.5 w-3.5" />
                                            </button>
                                        )}
                                    </div>
                                </form>

                                {selectedPort.interkoneksi && (
                                    <div className="rounded-[12px] border border-[#2142e7]/20 bg-[#2142e7]/[0.04] p-3.5 space-y-2 text-xs">
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="inline-flex items-center gap-1.5 font-semibold text-[#2142e7]">
                                                <CableLink className="h-3.5 w-3.5" />
                                                Terhubung Data Interkoneksi
                                            </span>
                                            <Link
                                                href={`/data-interkoneksi?search=${encodeURIComponent(selectedPort.interkoneksi.label_interkoneksi)}`}
                                                className="inline-flex items-center gap-0.5 text-[11px] font-medium text-[#2142e7] hover:underline"
                                            >
                                                Buka <ArrowRight className="h-3 w-3" />
                                            </Link>
                                        </div>
                                        <dl className="space-y-1 text-[11px]">
                                            <div className="flex justify-between gap-2">
                                                <dt className="text-[#70747d]">Label</dt>
                                                <dd className="font-mono font-semibold text-[#111827]">
                                                    {selectedPort.interkoneksi.label_interkoneksi}
                                                </dd>
                                            </div>
                                            <div className="flex justify-between gap-2">
                                                <dt className="text-[#70747d]">Pelanggan</dt>
                                                <dd className="font-medium text-[#111827] text-right">
                                                    {selectedPort.interkoneksi.nama_pelanggan || '-'}
                                                </dd>
                                            </div>
                                            <div className="flex justify-between gap-2">
                                                <dt className="text-[#70747d]">Destinasi</dt>
                                                <dd className="text-[#111827] text-right">
                                                    {selectedPort.interkoneksi.dest_interkoneksi}
                                                </dd>
                                            </div>
                                            <div className="flex justify-between gap-2">
                                                <dt className="text-[#70747d]">Kabel / SFP</dt>
                                                <dd className="text-[#111827] text-right">
                                                    {[selectedPort.interkoneksi.kabel_interkoneksi, selectedPort.interkoneksi.tipe_sfp]
                                                        .filter(Boolean)
                                                        .join(' · ') || '-'}
                                                </dd>
                                            </div>
                                        </dl>
                                    </div>
                                )}
                            </>
                        )}
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
