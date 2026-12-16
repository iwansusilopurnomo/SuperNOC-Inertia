import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowUpRight,
    Check,
    CheckCircle2,
    Copy,
    Key,
    LogOut,
    MessageSquare,
    Network,
    RefreshCw,
    Send,
    Server,
} from '@/components/icons';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';

interface DeviceInfo {
    name: string;
    device: string;
}

interface IncomingItem {
    id: number;
    from: string | null;
    sender_name: string;
    body: string | null;
    created_at: string | null;
}

interface OutgoingItem {
    id: number;
    to: string | null;
    body: string | null;
    status: string;
    created_at: string | null;
}

interface Props {
    gateway: {
        endpoint: string;
        auth_mode: string;
        webhook_url: string;
        default_to: string;
        metro_recipients: string;
        online: boolean;
        connected: boolean;
        devices: DeviceInfo[];
        error: string | null;
    };
    stats: {
        total_messages: number;
        today_messages: number;
    };
    recentIncoming: IncomingItem[];
    recentOutgoing: OutgoingItem[];
}

const TEMPLATES = [
    {
        label: 'Test Koneksi',
        text: '✅ *Test Koneksi WhatsApp Gateway SuperNOC*\nSistem pengiriman pesan otomatis PT GMDP berjalan normal.',
    },
    {
        label: 'Info Gangguan',
        text: '⚠️ *INFORMASI GANGGUAN JARINGAN*\n\nPelanggan: -\nKendala: -\nStatus: Sedang dalam penanganan tim NOC.\n\n_SuperNOC PT GMDP_',
    },
    {
        label: 'Info Maintenance',
        text: '🔧 *PEMBERITAHUAN MAINTENANCE*\n\nAkan dilakukan pemeliharaan jaringan terjadwal.\nEstimasi: -\nDampak: -\n\n_SuperNOC PT GMDP_',
    },
];

const formatDateTime = (val?: string | null) => {
    if (!val) return '-';
    const d = new Date(val);
    if (Number.isNaN(d.getTime())) return val;
    return d.toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    });
};

export default function WhatsappGateway({ gateway, stats, recentIncoming, recentOutgoing }: Props) {
    const [refreshing, setRefreshing] = useState(false);
    const [copiedWebhook, setCopiedWebhook] = useState(false);
    const [activeTab, setActiveTab] = useState<'outgoing' | 'incoming'>('outgoing');

    // QR & Pairing state
    const [qrLoading, setQrLoading] = useState(false);
    const [qrLink, setQrLink] = useState<string | null>(null);
    const [qrMessage, setQrMessage] = useState<string | null>(null);

    const [pairPhone, setPairPhone] = useState('');
    const [pairLoading, setPairLoading] = useState(false);
    const [pairCode, setPairCode] = useState<string | null>(null);
    const [pairMessage, setPairMessage] = useState<string | null>(null);

    const sendForm = useForm({
        to: gateway.default_to || '',
        message: '',
    });

    const getCsrf = () =>
        document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '';

    const handleRefresh = () => {
        setRefreshing(true);
        router.reload({
            onFinish: () => setRefreshing(false),
        });
    };

    const handleCopyWebhook = async () => {
        try {
            await navigator.clipboard.writeText(gateway.webhook_url);
            setCopiedWebhook(true);
            setTimeout(() => setCopiedWebhook(false), 1800);
        } catch {
            // ignore
        }
    };

    const requestQr = async () => {
        setQrLoading(true);
        setQrMessage(null);
        setQrLink(null);
        try {
            const res = await fetch('/whatsapp-gateway/qr', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrf(),
                },
            });
            const data = await res.json();
            if (data.ok && data.qr_link) {
                setQrLink(data.qr_link);
                setQrMessage(data.message || 'Scan QR menggunakan WhatsApp di HP Anda.');
            } else {
                setQrMessage(data.message || 'Gagal memuat QR Code.');
            }
        } catch {
            setQrMessage('Gagal menghubungi server.');
        } finally {
            setQrLoading(false);
        }
    };

    const requestPairCode = async (e: FormEvent) => {
        e.preventDefault();
        if (!pairPhone.trim()) return;
        setPairLoading(true);
        setPairMessage(null);
        setPairCode(null);
        try {
            const res = await fetch('/whatsapp-gateway/pair-code', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrf(),
                },
                body: JSON.stringify({ phone: pairPhone }),
            });
            const data = await res.json();
            if (data.ok && data.pair_code) {
                setPairCode(data.pair_code);
                setPairMessage('Masukkan kode di atas pada menu Linked Devices → Link with phone number.');
            } else {
                setPairMessage(data.message || 'Gagal membuat pairing code.');
            }
        } catch {
            setPairMessage('Gagal menghubungi server.');
        } finally {
            setPairLoading(false);
        }
    };

    const handleReconnect = () => {
        router.post('/whatsapp-gateway/reconnect', {}, { preserveScroll: true });
    };

    const handleLogoutDevice = () => {
        if (!confirm('Putuskan (logout) sesi WhatsApp yang sedang terhubung di GoWA?')) return;
        router.post('/whatsapp-gateway/logout', {}, { preserveScroll: true });
    };

    const submitSend = (e: FormEvent) => {
        e.preventDefault();
        sendForm.post('/whatsapp-gateway/send', {
            preserveScroll: true,
            onSuccess: () => sendForm.setData('message', ''),
        });
    };

    return (
        <AppLayout title="WhatsApp Gateway">
            <Head title="WhatsApp Gateway (GoWA)" />

            <div className="space-y-4">
                {/* Page Header */}
                <div className="arcade-card px-5 py-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 className="text-[15px] font-semibold text-[#111827]">
                            WhatsApp Gateway (GoWA)
                        </h2>
                        <p className="mt-0.5 text-xs text-[#70747d]">
                            Pantau status koneksi device, tautkan sesi WhatsApp via QR / Pairing Code, dan kirim pesan cepat.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <Link
                            href="/whatsapp-messages"
                            className="arcade-btn-ghost h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                        >
                            <MessageSquare className="h-3.5 w-3.5" />
                            Semua Pesan Masuk
                            <ArrowUpRight className="h-3.5 w-3.5" />
                        </Link>
                        <button
                            type="button"
                            onClick={handleRefresh}
                            disabled={refreshing}
                            className="arcade-btn-primary h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                        >
                            <RefreshCw className={`h-3.5 w-3.5 ${refreshing ? 'animate-spin' : ''}`} />
                            Cek Status
                        </button>
                    </div>
                </div>

                {/* Status KPI Row */}
                <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
                    <div className="arcade-card p-4 space-y-2">
                        <div className="flex items-center justify-between">
                            <span className="text-xs text-[#70747d]">Status Gateway</span>
                            <Server className="h-4 w-4 text-[#2142e7]" />
                        </div>
                        <div className="flex items-center gap-2">
                            <span
                                className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                                    gateway.connected
                                        ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                        : gateway.online
                                        ? 'bg-amber-50 text-amber-700 border border-amber-200'
                                        : 'bg-rose-50 text-rose-700 border border-rose-200'
                                }`}
                            >
                                <span
                                    className={`h-1.5 w-1.5 rounded-full ${
                                        gateway.connected
                                            ? 'bg-emerald-500'
                                            : gateway.online
                                            ? 'bg-amber-500'
                                            : 'bg-rose-500'
                                    }`}
                                />
                                {gateway.connected
                                    ? 'Terhubung'
                                    : gateway.online
                                    ? 'Belum Login'
                                    : 'Offline'}
                            </span>
                        </div>
                        <p className="text-[11px] text-[#70747d] truncate">
                            {gateway.error || (gateway.connected ? 'Siap mengirim & menerima pesan' : 'Silakan scan QR / pairing')}
                        </p>
                    </div>

                    <div className="arcade-card p-4 space-y-2">
                        <div className="flex items-center justify-between">
                            <span className="text-xs text-[#70747d]">Device Aktif</span>
                            <CheckCircle2 className="h-4 w-4 text-emerald-600" />
                        </div>
                        <div className="text-sm font-bold text-[#111827] truncate">
                            {gateway.devices.length > 0 ? gateway.devices[0].name : 'Tidak ada device'}
                        </div>
                        <p className="font-mono text-[11px] text-[#70747d] truncate">
                            {gateway.devices.length > 0 ? gateway.devices[0].device : '-'}
                        </p>
                    </div>

                    <div className="arcade-card p-4 space-y-2">
                        <div className="flex items-center justify-between">
                            <span className="text-xs text-[#70747d]">Endpoint GoWA</span>
                            <Network className="h-4 w-4 text-[#2142e7]" />
                        </div>
                        <div className="font-mono text-xs font-semibold text-[#111827] truncate" title={gateway.endpoint}>
                            {gateway.endpoint}
                        </div>
                        <p className="text-[11px] text-[#70747d]">Auth: {gateway.auth_mode}</p>
                    </div>

                    <div className="arcade-card p-4 space-y-2">
                        <div className="flex items-center justify-between">
                            <span className="text-xs text-[#70747d]">Webhook &amp; Trafik</span>
                            <MessageSquare className="h-4 w-4 text-[#2142e7]" />
                        </div>
                        <div className="flex items-center gap-1.5">
                            <span className="font-mono text-[11px] text-[#111827] truncate flex-1" title={gateway.webhook_url}>
                                {gateway.webhook_url}
                            </span>
                            <button
                                type="button"
                                onClick={handleCopyWebhook}
                                title="Salin Webhook URL"
                                className="rounded-lg p-1 text-[#4b5563] hover:bg-[#f3f4f6] hover:text-[#111827] shrink-0"
                            >
                                {copiedWebhook ? <Check className="h-3.5 w-3.5 text-emerald-600" /> : <Copy className="h-3.5 w-3.5" />}
                            </button>
                        </div>
                        <p className="text-[11px] text-[#70747d]">
                            Hari ini: <strong className="text-[#111827]">{stats.today_messages}</strong> · Total:{' '}
                            <strong className="text-[#111827]">{stats.total_messages}</strong>
                        </p>
                    </div>
                </div>

                {/* Main 2-Column Workspace */}
                <div className="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                    {/* Left: Send Message Form */}
                    <div className="lg:col-span-7 arcade-card p-5 space-y-4">
                        <div className="flex items-center justify-between gap-2 pb-3 border-b border-[#e5e7eb]">
                            <div className="flex items-center gap-2">
                                <Send className="h-4 w-4 text-[#2142e7]" />
                                <div>
                                    <h3 className="text-sm font-semibold text-[#111827]">Kirim Pesan WhatsApp</h3>
                                    <p className="text-[11px] text-[#70747d]">
                                        Kirim pesan langsung ke satu atau beberapa nomor (pisahkan dengan koma).
                                    </p>
                                </div>
                            </div>
                        </div>

                        <form onSubmit={submitSend} className="space-y-3.5">
                            <div>
                                <div className="flex flex-wrap items-center justify-between gap-1 mb-1">
                                    <label className="text-xs font-medium text-[#374151]">Nomor Tujuan *</label>
                                    <div className="flex items-center gap-1.5">
                                        {gateway.default_to && (
                                            <button
                                                type="button"
                                                onClick={() => sendForm.setData('to', gateway.default_to)}
                                                className="rounded-md bg-[#f3f4f6] px-2 py-0.5 text-[10px] font-medium text-[#374151] hover:text-[#2142e7]"
                                            >
                                                Default Approval
                                            </button>
                                        )}
                                        {gateway.metro_recipients && (
                                            <button
                                                type="button"
                                                onClick={() => sendForm.setData('to', gateway.metro_recipients)}
                                                className="rounded-md bg-[#f3f4f6] px-2 py-0.5 text-[10px] font-medium text-[#374151] hover:text-[#2142e7]"
                                            >
                                                Tim Reminder Metro
                                            </button>
                                        )}
                                    </div>
                                </div>
                                <input
                                    type="text"
                                    required
                                    value={sendForm.data.to}
                                    onChange={(e) => sendForm.setData('to', e.target.value)}
                                    placeholder="081234567890 atau 6281234567890, 62857xxxx"
                                    className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 font-mono text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                                {sendForm.errors.to && (
                                    <p className="mt-1 text-[11px] text-rose-600">{sendForm.errors.to}</p>
                                )}
                            </div>

                            <div>
                                <div className="flex flex-wrap items-center justify-between gap-1 mb-1">
                                    <label className="text-xs font-medium text-[#374151]">Isi Pesan *</label>
                                    <div className="flex flex-wrap items-center gap-1">
                                        {TEMPLATES.map((tpl) => (
                                            <button
                                                key={tpl.label}
                                                type="button"
                                                onClick={() => sendForm.setData('message', tpl.text)}
                                                className="rounded-md bg-[#2142e7]/[0.07] px-2 py-0.5 text-[10px] font-semibold text-[#2142e7] hover:bg-[#2142e7]/15"
                                            >
                                                + {tpl.label}
                                            </button>
                                        ))}
                                    </div>
                                </div>
                                <textarea
                                    rows={6}
                                    required
                                    value={sendForm.data.message}
                                    onChange={(e) => sendForm.setData('message', e.target.value)}
                                    placeholder="Tulis pesan WhatsApp... (mendukung *tebal* dan _miring_)"
                                    className="w-full rounded-[12px] border border-[#e5e7eb] bg-white p-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]"
                                />
                                {sendForm.errors.message && (
                                    <p className="mt-1 text-[11px] text-rose-600">{sendForm.errors.message}</p>
                                )}
                            </div>

                            <div className="flex items-center justify-end">
                                <button
                                    type="submit"
                                    disabled={sendForm.processing}
                                    className="arcade-btn-primary h-10 px-5 text-xs inline-flex items-center gap-2"
                                >
                                    <Send className="h-3.5 w-3.5" />
                                    {sendForm.processing ? 'Mengirim...' : 'Kirim Pesan Sekarang'}
                                </button>
                            </div>
                        </form>
                    </div>

                    {/* Right: Device Pairing & Session Control */}
                    <div className="lg:col-span-5 space-y-4">
                        <div className="arcade-card p-5 space-y-4">
                            <div className="flex items-center justify-between gap-2 pb-3 border-b border-[#e5e7eb]">
                                <div className="flex items-center gap-2">
                                    <Key className="h-4 w-4 text-[#2142e7]" />
                                    <div>
                                        <h3 className="text-sm font-semibold text-[#111827]">Koneksi &amp; Pairing Device</h3>
                                        <p className="text-[11px] text-[#70747d]">
                                            Tautkan nomor WhatsApp ke GoWA via QR Code atau Pairing Code.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            {/* Action Buttons */}
                            <div className="flex flex-wrap items-center gap-2">
                                <button
                                    type="button"
                                    onClick={requestQr}
                                    disabled={qrLoading}
                                    className="arcade-btn-primary h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                                >
                                    <RefreshCw className={`h-3.5 w-3.5 ${qrLoading ? 'animate-spin' : ''}`} />
                                    {qrLoading ? 'Memuat QR...' : 'Tampilkan QR Login'}
                                </button>
                                <button
                                    type="button"
                                    onClick={handleReconnect}
                                    className="arcade-btn-ghost h-9 px-3 text-xs inline-flex items-center gap-1.5"
                                >
                                    <RefreshCw className="h-3.5 w-3.5" />
                                    Reconnect
                                </button>
                                <button
                                    type="button"
                                    onClick={handleLogoutDevice}
                                    className="h-9 px-3 rounded-[10px] border border-rose-200 bg-rose-50 text-rose-700 text-xs font-semibold inline-flex items-center gap-1.5 hover:bg-rose-100"
                                >
                                    <LogOut className="h-3.5 w-3.5" />
                                    Logout
                                </button>
                            </div>

                            {qrLink && (
                                <div className="rounded-[12px] border border-[#e5e7eb] bg-white p-4 text-center space-y-2">
                                    <img
                                        src={qrLink}
                                        alt="GoWA QR Code"
                                        className="mx-auto h-48 w-48 object-contain rounded-lg"
                                    />
                                    <p className="text-[11px] text-[#4b5563]">{qrMessage}</p>
                                </div>
                            )}

                            {!qrLink && qrMessage && (
                                <div className="rounded-[10px] border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800 flex items-center gap-2">
                                    <AlertCircle className="h-4 w-4 shrink-0" />
                                    <span>{qrMessage}</span>
                                </div>
                            )}

                            {/* Pairing Code Form */}
                            <form onSubmit={requestPairCode} className="pt-3 border-t border-[#e5e7eb] space-y-2.5">
                                <label className="block text-xs font-medium text-[#374151]">
                                    Alternatif: Login dengan Pairing Code
                                </label>
                                <div className="flex items-center gap-2">
                                    <input
                                        type="text"
                                        value={pairPhone}
                                        onChange={(e) => setPairPhone(e.target.value)}
                                        placeholder="6281234567890"
                                        className="h-9 flex-1 rounded-[10px] border border-[#e5e7eb] bg-white px-3 font-mono text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                    />
                                    <button
                                        type="submit"
                                        disabled={pairLoading}
                                        className="arcade-btn-dark h-9 px-3.5 rounded-[10px] text-xs shrink-0"
                                    >
                                        {pairLoading ? 'Memproses...' : 'Minta Kode'}
                                    </button>
                                </div>

                                {pairCode && (
                                    <div className="rounded-[12px] border border-[#2142e7]/30 bg-[#2142e7]/[0.06] p-3 text-center">
                                        <div className="font-mono text-xl font-bold tracking-[0.2em] text-[#2142e7]">
                                            {pairCode}
                                        </div>
                                        {pairMessage && (
                                            <p className="mt-1 text-[11px] text-[#4b5563]">{pairMessage}</p>
                                        )}
                                    </div>
                                )}

                                {!pairCode && pairMessage && (
                                    <p className="text-[11px] text-rose-600">{pairMessage}</p>
                                )}
                            </form>
                        </div>
                    </div>
                </div>

                {/* Recent Activity Tabs */}
                <div className="arcade-card">
                    <div className="px-5 py-3.5 border-b border-[#e5e7eb] flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 className="text-sm font-semibold text-[#111827]">Riwayat Pesan Gateway Terbaru</h3>
                            <p className="text-[11px] text-[#70747d]">
                                8 pesan terakhir yang dikirim lewat gateway atau masuk lewat webhook GoWA.
                            </p>
                        </div>
                        <div className="inline-flex rounded-[10px] bg-[#f3f4f6] p-1">
                            <button
                                type="button"
                                onClick={() => setActiveTab('outgoing')}
                                className={`h-8 px-3 rounded-[8px] text-xs font-semibold transition-all ${
                                    activeTab === 'outgoing'
                                        ? 'bg-white text-[#111827] shadow-xs'
                                        : 'text-[#4b5563]'
                                }`}
                            >
                                Pesan Keluar ({recentOutgoing.length})
                            </button>
                            <button
                                type="button"
                                onClick={() => setActiveTab('incoming')}
                                className={`h-8 px-3 rounded-[8px] text-xs font-semibold transition-all ${
                                    activeTab === 'incoming'
                                        ? 'bg-white text-[#111827] shadow-xs'
                                        : 'text-[#4b5563]'
                                }`}
                            >
                                Pesan Masuk ({recentIncoming.length})
                            </button>
                        </div>
                    </div>

                    <div className="overflow-x-auto">
                        {activeTab === 'outgoing' ? (
                            <table className="w-full text-xs">
                                <thead className="bg-[#f9fafb] border-b border-[#e5e7eb] text-[#4b5563]">
                                    <tr>
                                        <th className="px-4 py-3 text-center font-semibold">Waktu</th>
                                        <th className="px-3 py-3 text-center font-semibold">Tujuan</th>
                                        <th className="px-3 py-3 text-center font-semibold">Isi Pesan</th>
                                        <th className="px-4 py-3 text-center font-semibold">Status</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#e5e7eb]">
                                    {recentOutgoing.length === 0 ? (
                                        <tr>
                                            <td colSpan={4} className="px-4 py-10 text-center text-[#70747d]">
                                                Belum ada riwayat pesan keluar dari halaman ini.
                                            </td>
                                        </tr>
                                    ) : (
                                        recentOutgoing.map((row) => (
                                            <tr key={row.id} className="hover:bg-[#f9fafb]">
                                                <td className="px-4 py-3 text-center font-mono text-[11px] text-[#4b5563] whitespace-nowrap">
                                                    {formatDateTime(row.created_at)}
                                                </td>
                                                <td className="px-3 py-3 text-center font-mono text-[11px] text-[#111827]">
                                                    {row.to || '-'}
                                                </td>
                                                <td className="px-3 py-3 text-center text-[#4b5563] max-w-md">
                                                    <span className="block mx-auto truncate">{row.body || '-'}</span>
                                                </td>
                                                <td className="px-4 py-3 text-center">
                                                    <span
                                                        className={`inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-semibold ${
                                                            row.status === 'sent'
                                                                ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                                                : 'bg-rose-50 text-rose-700 border border-rose-200'
                                                        }`}
                                                    >
                                                        {row.status === 'sent' ? 'Terkirim' : 'Gagal'}
                                                    </span>
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        ) : (
                            <table className="w-full text-xs">
                                <thead className="bg-[#f9fafb] border-b border-[#e5e7eb] text-[#4b5563]">
                                    <tr>
                                        <th className="px-4 py-3 text-center font-semibold">Waktu</th>
                                        <th className="px-3 py-3 text-center font-semibold">Pengirim</th>
                                        <th className="px-3 py-3 text-center font-semibold">Nomor</th>
                                        <th className="px-4 py-3 text-center font-semibold">Isi Pesan</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#e5e7eb]">
                                    {recentIncoming.length === 0 ? (
                                        <tr>
                                            <td colSpan={4} className="px-4 py-10 text-center text-[#70747d]">
                                                Belum ada pesan masuk tercatat.
                                            </td>
                                        </tr>
                                    ) : (
                                        recentIncoming.map((row) => (
                                            <tr key={row.id} className="hover:bg-[#f9fafb]">
                                                <td className="px-4 py-3 text-center font-mono text-[11px] text-[#4b5563] whitespace-nowrap">
                                                    {formatDateTime(row.created_at)}
                                                </td>
                                                <td className="px-3 py-3 text-center font-medium text-[#111827]">
                                                    {row.sender_name}
                                                </td>
                                                <td className="px-3 py-3 text-center font-mono text-[11px] text-[#4b5563]">
                                                    {row.from || '-'}
                                                </td>
                                                <td className="px-4 py-3 text-center text-[#4b5563] max-w-md">
                                                    <span className="block mx-auto truncate">{row.body || '-'}</span>
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        )}
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
