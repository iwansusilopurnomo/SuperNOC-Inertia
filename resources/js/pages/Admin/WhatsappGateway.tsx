import { useEffect, useState, type FormEvent } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import Modal from '@/components/Modal';
import { confirmAction } from '@/components/ConfirmDialog';
import Select from '@/components/Select';
import {
    AlertCircle,
    CheckCircle2,
    Clock,
    Key,
    LogOut,
    MessageSquare,
    Plus,
    RefreshCw,
    Send,
    Server,
    Shield,
    Trash2,
} from '@/components/icons';

interface DeviceItem {
    id: number;
    session_id: string;
    name: string;
    phone: string | null;
    jid: string | null;
    push_name: string | null;
    status: 'disconnected' | 'connecting' | 'qr' | 'connected' | string;
    qr: string | null;
    last_error: string | null;
    is_default: boolean;
    last_connected_at: string | null;
}

interface EngineInfo {
    online: boolean;
    url: string;
    uptime_seconds: number | null;
    error: string | null;
    connected_count: number;
    total_devices: number;
    default_device_name: string | null;
    default_device_status: string | null;
}

interface OutgoingLog {
    id: number;
    to: string;
    body: string;
    status: string;
    device_name: string | null;
    device_phone: string | null;
    sent_by: string;
    time: string;
}

interface IncomingLog {
    id: number;
    from: string;
    push_name: string | null;
    device_name: string | null;
    body: string;
    time: string;
}

interface Props {
    engine: EngineInfo;
    devices: DeviceItem[];
    presets: {
        default_to: string;
        metro_recipients: string;
    };
    stats: {
        total_messages: number;
        today_messages: number;
        outgoing_count: number;
        incoming_count: number;
    };
    recentOutgoing: OutgoingLog[];
    recentIncoming: IncomingLog[];
}

function getCsrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '';
}

function formatUptime(sec: number | null): string {
    if (sec === null || sec < 0) return '-';
    const h = Math.floor(sec / 3600);
    const m = Math.floor((sec % 3600) / 60);
    const s = sec % 60;
    if (h > 0) return `${h}j ${m}m`;
    if (m > 0) return `${m}m ${s}d`;
    return `${s}d`;
}

export default function WhatsappGateway({
    engine,
    devices,
    presets,
    stats,
    recentOutgoing,
    recentIncoming,
}: Props) {
    const [refreshing, setRefreshing] = useState(false);
    const [activityTab, setActivityTab] = useState<'outgoing' | 'incoming'>('outgoing');

    // Add device modal
    const [showAddModal, setShowAddModal] = useState(false);
    const addForm = useForm({
        name: '',
        is_default: devices.length === 0,
    });

    // Connect / QR / Pairing modal
    const [connectDevice, setConnectDevice] = useState<DeviceItem | null>(null);
    const [connectMode, setConnectMode] = useState<'qr' | 'pair'>('qr');
    const [qrDataUrl, setQrDataUrl] = useState<string | null>(null);
    const [liveStatus, setLiveStatus] = useState<string>('disconnected');
    const [connectLoading, setConnectLoading] = useState(false);
    const [connectError, setConnectError] = useState<string | null>(null);

    const [pairPhone, setPairPhone] = useState('');
    const [pairCode, setPairCode] = useState<string | null>(null);
    const [pairLoading, setPairLoading] = useState(false);

    // Send message form
    const connectedDevices = devices.filter((d) => d.status === 'connected');
    const defaultConnected =
        connectedDevices.find((d) => d.is_default) || connectedDevices[0] || null;

    const sendForm = useForm({
        session_id: defaultConnected?.session_id || '',
        to: presets.default_to || '',
        message: '',
    });

    useEffect(() => {
        if (!sendForm.data.session_id && defaultConnected?.session_id) {
            sendForm.setData('session_id', defaultConnected.session_id);
        }
    }, [defaultConnected?.session_id]);

    // Poll QR & connection status ONLY while the connect modal is open and not yet connected
    useEffect(() => {
        if (!connectDevice || liveStatus === 'connected') return;

        const timer = window.setInterval(async () => {
            try {
                const res = await fetch(`/whatsapp-gateway/devices/${connectDevice.id}/status`, {
                    headers: { Accept: 'application/json' },
                });
                const json = await res.json();
                if (json.ok && json.session) {
                    const st = json.session.status || 'disconnected';
                    setLiveStatus(st);
                    if (json.session.qr) {
                        setQrDataUrl(json.session.qr);
                    }
                    if (st === 'connected') {
                        setQrDataUrl(null);
                        router.reload({ only: ['engine', 'devices'] });
                    }
                }
            } catch {
                // ignore transient poll errors
            }
        }, 3000);

        return () => window.clearInterval(timer);
    }, [connectDevice?.id, liveStatus]);

    const handleRefresh = () => {
        setRefreshing(true);
        router.reload({
            only: ['engine', 'devices', 'stats', 'recentOutgoing', 'recentIncoming'],
            onFinish: () => setRefreshing(false),
        });
    };

    const handleAddDevice = (e: FormEvent) => {
        e.preventDefault();
        addForm.post('/whatsapp-gateway/devices', {
            preserveScroll: true,
            onSuccess: () => {
                setShowAddModal(false);
                addForm.reset();
            },
        });
    };

    const openConnectModal = async (device: DeviceItem) => {
        setConnectDevice(device);
        setConnectMode('qr');
        setQrDataUrl(device.qr || null);
        setLiveStatus(device.status);
        setPairCode(null);
        setPairPhone('');
        setConnectError(null);

        if (device.status !== 'connected') {
            await triggerConnectQr(device);
        }
    };

    const triggerConnectQr = async (device: DeviceItem) => {
        setConnectLoading(true);
        setConnectError(null);
        try {
            const res = await fetch(`/whatsapp-gateway/devices/${device.id}/connect`, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            });
            const json = await res.json();
            if (!res.ok || !json.ok) {
                setConnectError(json.message || 'Gagal memulai sesi QR.');
            } else {
                const st = json.session?.status || 'connecting';
                setLiveStatus(st);
                setQrDataUrl(json.session?.qr || null);
                if (st === 'connected') {
                    router.reload({ only: ['engine', 'devices'] });
                }
            }
        } catch {
            setConnectError('Tidak dapat menghubungi engine WA Gateway lokal.');
        } finally {
            setConnectLoading(false);
        }
    };

    const handleRequestPairCode = async (e: FormEvent) => {
        e.preventDefault();
        if (!connectDevice || !pairPhone.trim()) return;
        setPairLoading(true);
        setConnectError(null);
        setPairCode(null);
        try {
            const res = await fetch(`/whatsapp-gateway/devices/${connectDevice.id}/pair-code`, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ phone: pairPhone.trim() }),
            });
            const json = await res.json();
            if (!res.ok || !json.ok) {
                setConnectError(json.message || 'Gagal mendapatkan pairing code.');
            } else if (json.already_connected) {
                setLiveStatus('connected');
                router.reload({ only: ['engine', 'devices'] });
            } else {
                setPairCode(json.pair_code || null);
                setLiveStatus('connecting');
            }
        } catch {
            setConnectError('Gagal menghubungi server WA Gateway.');
        } finally {
            setPairLoading(false);
        }
    };

    const handleSetDefault = (device: DeviceItem) => {
        router.post(`/whatsapp-gateway/devices/${device.id}/default`, {}, { preserveScroll: true });
    };

    const handleLogoutDevice = async (device: DeviceItem) => {
        if (!(await confirmAction(`Putus sesi WhatsApp untuk device "${device.name}"? Anda harus scan QR ulang untuk menghubungkan kembali.`))) {
            return;
        }
        router.post(`/whatsapp-gateway/devices/${device.id}/logout`, {}, { preserveScroll: true });
    };

    const handleDeleteDevice = async (device: DeviceItem) => {
        if (!(await confirmAction(`Hapus device "${device.name}" secara permanen beserta sesi login-nya?`))) {
            return;
        }
        router.delete(`/whatsapp-gateway/devices/${device.id}`, { preserveScroll: true });
    };

    const handleSendMessage = (e: FormEvent) => {
        e.preventDefault();
        sendForm.post('/whatsapp-gateway/send', {
            preserveScroll: true,
            onSuccess: () => {
                sendForm.setData('message', '');
            },
        });
    };

    const applyQuickTemplate = (type: 'test' | 'metro' | 'maintenance') => {
        if (type === 'test') {
            sendForm.setData(
                'message',
                `[SuperNOC Test]\nPengujian koneksi WhatsApp Gateway berhasil pada ${new Date().toLocaleString('id-ID')}.`
            );
        } else if (type === 'metro') {
            sendForm.setData(
                'message',
                `[REMINDER METRO-E]\nMohon update progres follow-up tiket gangguan Metro-E kepada vendor terkait. Terima kasih.`
            );
        } else {
            sendForm.setData(
                'message',
                `[INFO MAINTENANCE NOC]\nAkan dilakukan kegiatan maintenance jaringan terjadwal. Mohon pantau status link selama window berlangsung.`
            );
        }
    };

    const statusBadge = (status: string) => {
        if (status === 'connected') {
            return (
                <span className="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-400 dark:border-emerald-500/30">
                    <span className="w-1.5 h-1.5 rounded-full bg-emerald-500" />
                    Terhubung
                </span>
            );
        }
        if (status === 'qr' || status === 'connecting') {
            return (
                <span className="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-500/15 dark:text-amber-400 dark:border-amber-500/30">
                    <span className="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse" />
                    {status === 'qr' ? 'Menunggu Scan QR' : 'Menghubungkan...'}
                </span>
            );
        }
        return (
            <span className="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-red-50 text-red-700 border border-red-200 dark:bg-red-500/15 dark:text-red-400 dark:border-red-500/30">
                <span className="w-1.5 h-1.5 rounded-full bg-red-500" />
                Terputus
            </span>
        );
    };

    const deviceSelectOptions = connectedDevices.map((d) => ({
        value: d.session_id,
        label: `${d.name}${d.phone ? ` (+${d.phone})` : ''}${d.is_default ? ' — Default' : ''}`,
    }));

    return (
        <AppLayout title="WhatsApp Gateway">
            <Head title="WhatsApp Gateway" />

            {/* Header */}
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                <div>
                    <h1 className="text-[24px] font-bold tracking-[-0.01em] text-[#111827] dark:text-white">
                        WhatsApp Gateway
                    </h1>
                    <p className="text-[14px] text-[#4b5563] dark:text-[#a1a1aa] mt-1">
                        Kelola perangkat WhatsApp langsung di SuperNOC. Seluruh notifikasi otomatis sistem (Reminder Metro, Approval Order & Visit DC) dikirim melalui device yang terhubung di sini.
                    </p>
                </div>
                <div className="flex items-center gap-2.5 shrink-0">
                    <button
                        type="button"
                        onClick={handleRefresh}
                        disabled={refreshing}
                        className="inline-flex items-center gap-2 px-4 h-10 rounded-[12px] text-[13px] font-semibold bg-white text-[#111827] border border-[#e5e7eb] hover:bg-[#f9fafb] transition disabled:opacity-60 dark:bg-[#18181b] dark:text-white dark:border-white/10 dark:hover:bg-white/5"
                    >
                        <RefreshCw className={`w-4 h-4 ${refreshing ? 'animate-spin' : ''}`} />
                        Refresh
                    </button>
                    <button
                        type="button"
                        onClick={() => setShowAddModal(true)}
                        className="inline-flex items-center gap-2 px-4 h-10 rounded-[12px] text-[13px] font-semibold bg-[#2142e7] text-white hover:bg-[#182fa5] transition shadow-[0_1px_2px_rgba(17,24,39,0.08)]"
                    >
                        <Plus className="w-4 h-4" />
                        Tambah Device
                    </button>
                </div>
            </div>

            {/* Engine offline warning */}
            {!engine.online && (
                <div className="mb-6 rounded-[16px] border border-red-200 bg-red-50 px-5 py-4 flex items-start gap-3 dark:bg-red-950/30 dark:border-red-900/50">
                    <AlertCircle className="w-5 h-5 text-red-600 dark:text-red-400 shrink-0 mt-0.5" />
                    <div className="text-[13px] text-red-800 dark:text-red-200">
                        <p className="font-semibold">Engine WA Gateway lokal sedang offline</p>
                        <p className="mt-0.5 opacity-90">
                            {engine.error || `Tidak dapat terhubung ke ${engine.url}.`} Jalankan <code className="px-1.5 py-0.5 rounded bg-red-100 dark:bg-red-900/50 font-mono text-[12px]">npm start</code> di folder <code className="px-1.5 py-0.5 rounded bg-red-100 dark:bg-red-900/50 font-mono text-[12px]">wa-gateway/</code>.
                        </p>
                    </div>
                </div>
            )}

            {/* KPI Cards */}
            <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
                {/* Engine Status */}
                <div className="rounded-[16px] bg-white border border-[#e5e7eb] p-5 dark:bg-[#111113] dark:border-white/10">
                    <div className="flex items-center justify-between mb-3">
                        <span className="text-[12px] font-semibold uppercase tracking-wider text-[#70747d] dark:text-[#a1a1aa]">
                            Engine Gateway
                        </span>
                        <span
                            className={`inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold ${
                                engine.online
                                    ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-400 dark:border-emerald-500/30'
                                    : 'bg-red-50 text-red-700 border border-red-200 dark:bg-red-500/15 dark:text-red-400 dark:border-red-500/30'
                            }`}
                        >
                            <span className={`w-1.5 h-1.5 rounded-full ${engine.online ? 'bg-emerald-500' : 'bg-red-500'}`} />
                            {engine.online ? 'Online' : 'Offline'}
                        </span>
                    </div>
                    <p className="text-[18px] font-bold text-[#111827] dark:text-white">
                        {engine.online ? 'Built-in Aktif' : 'Tidak Aktif'}
                    </p>
                    <p className="text-[12px] text-[#70747d] dark:text-[#a1a1aa] mt-1 font-mono truncate">
                        {engine.online ? `Uptime: ${formatUptime(engine.uptime_seconds)}` : engine.url}
                    </p>
                </div>

                {/* Connected Devices */}
                <div className="rounded-[16px] bg-white border border-[#e5e7eb] p-5 dark:bg-[#111113] dark:border-white/10">
                    <div className="flex items-center justify-between mb-3">
                        <span className="text-[12px] font-semibold uppercase tracking-wider text-[#70747d] dark:text-[#a1a1aa]">
                            Device Terhubung
                        </span>
                        <Server className="w-4 h-4 text-[#2142e7]" />
                    </div>
                    <p className="text-[22px] font-bold text-[#111827] dark:text-white">
                        {engine.connected_count}{' '}
                        <span className="text-[14px] font-medium text-[#70747d] dark:text-[#a1a1aa]">
                            / {engine.total_devices} device
                        </span>
                    </p>
                    <p className="text-[12px] text-[#70747d] dark:text-[#a1a1aa] mt-1">
                        {engine.connected_count > 0
                            ? 'Siap mengirim notifikasi otomatis'
                            : 'Hubungkan minimal 1 device via QR'}
                    </p>
                </div>

                {/* Default System Device */}
                <div className="rounded-[16px] bg-white border border-[#e5e7eb] p-5 dark:bg-[#111113] dark:border-white/10">
                    <div className="flex items-center justify-between mb-3">
                        <span className="text-[12px] font-semibold uppercase tracking-wider text-[#70747d] dark:text-[#a1a1aa]">
                            Device Utama Sistem
                        </span>
                        <Shield className="w-4 h-4 text-[#2142e7]" />
                    </div>
                    <p className="text-[16px] font-bold text-[#111827] dark:text-white truncate">
                        {engine.default_device_name || 'Belum diatur'}
                    </p>
                    <div className="mt-1.5">
                        {engine.default_device_status
                            ? statusBadge(engine.default_device_status)
                            : <span className="text-[12px] text-[#70747d] dark:text-[#a1a1aa]">Tambahkan device terlebih dahulu</span>}
                    </div>
                </div>

                {/* Message Stats */}
                <div className="rounded-[16px] bg-white border border-[#e5e7eb] p-5 dark:bg-[#111113] dark:border-white/10">
                    <div className="flex items-center justify-between mb-3">
                        <span className="text-[12px] font-semibold uppercase tracking-wider text-[#70747d] dark:text-[#a1a1aa]">
                            Trafik Pesan
                        </span>
                        <MessageSquare className="w-4 h-4 text-[#2142e7]" />
                    </div>
                    <p className="text-[22px] font-bold text-[#111827] dark:text-white">
                        {stats.total_messages.toLocaleString('id-ID')}
                    </p>
                    <p className="text-[12px] text-[#70747d] dark:text-[#a1a1aa] mt-1">
                        Hari ini: <strong className="text-[#111827] dark:text-white">{stats.today_messages}</strong> · Keluar: {stats.outgoing_count} · Masuk: {stats.incoming_count}
                    </p>
                </div>
            </div>

            {/* Devices List */}
            <div className="rounded-[16px] bg-white border border-[#e5e7eb] p-6 mb-6 dark:bg-[#111113] dark:border-white/10">
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                    <div>
                        <h2 className="text-[16px] font-bold text-[#111827] dark:text-white">
                            Daftar Device WhatsApp
                        </h2>
                        <p className="text-[13px] text-[#70747d] dark:text-[#a1a1aa]">
                            Device bertanda <strong>Utama</strong> otomatis dipakai oleh fitur Reminder FU Metro, Approval Order Barang, dan Approval Visit Data Center.
                        </p>
                    </div>
                </div>

                {devices.length === 0 ? (
                    <div className="rounded-[14px] border border-dashed border-[#e5e7eb] dark:border-white/10 py-10 px-4 text-center">
                        <div className="w-12 h-12 rounded-2xl bg-[#f3f4f6] dark:bg-white/5 flex items-center justify-center mx-auto mb-3">
                            <MessageSquare className="w-6 h-6 text-[#70747d] dark:text-[#a1a1aa]" />
                        </div>
                        <p className="text-[14px] font-semibold text-[#111827] dark:text-white">
                            Belum ada device WhatsApp terdaftar
                        </p>
                        <p className="text-[13px] text-[#70747d] dark:text-[#a1a1aa] mt-1 max-w-md mx-auto">
                            Tambahkan device pertama Anda (misal: &ldquo;NOC Utama&rdquo;) lalu scan QR Code dari WhatsApp HP Anda untuk mulai mengirim pesan.
                        </p>
                        <button
                            type="button"
                            onClick={() => setShowAddModal(true)}
                            className="mt-4 inline-flex items-center gap-2 px-4 h-10 rounded-[12px] text-[13px] font-semibold bg-[#2142e7] text-white hover:bg-[#182fa5] transition"
                        >
                            <Plus className="w-4 h-4" />
                            Tambah Device Pertama
                        </button>
                    </div>
                ) : (
                    <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                        {devices.map((device) => (
                            <div
                                key={device.id}
                                className={`rounded-[14px] border p-4 flex flex-col justify-between gap-4 transition ${
                                    device.is_default
                                        ? 'border-[#2142e7]/40 bg-[#2142e7]/[0.02] dark:border-[#2142e7]/50 dark:bg-[#2142e7]/[0.06]'
                                        : 'border-[#e5e7eb] bg-[#f9fafb]/60 dark:border-white/10 dark:bg-white/[0.02]'
                                }`}
                            >
                                <div>
                                    <div className="flex items-start justify-between gap-2">
                                        <div className="min-w-0">
                                            <div className="flex items-center gap-2 flex-wrap">
                                                <h3 className="text-[15px] font-bold text-[#111827] dark:text-white truncate">
                                                    {device.name}
                                                </h3>
                                                {device.is_default && (
                                                    <span className="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#2142e7] text-white">
                                                        Utama
                                                    </span>
                                                )}
                                            </div>
                                            <p className="text-[12px] font-mono text-[#70747d] dark:text-[#a1a1aa] mt-0.5">
                                                {device.phone ? `+${device.phone}` : 'Nomor belum terhubung'}
                                                {device.push_name ? ` · ${device.push_name}` : ''}
                                            </p>
                                        </div>
                                        {statusBadge(device.status)}
                                    </div>

                                    {device.last_connected_at && (
                                        <p className="text-[11px] text-[#70747d] dark:text-[#a1a1aa] mt-2.5 flex items-center gap-1">
                                            <Clock className="w-3.5 h-3.5" />
                                            Terakhir terhubung: {device.last_connected_at}
                                        </p>
                                    )}
                                </div>

                                <div className="flex flex-wrap items-center gap-2 pt-3 border-t border-[#e5e7eb] dark:border-white/10">
                                    {device.status !== 'connected' ? (
                                        <button
                                            type="button"
                                            disabled={!engine.online}
                                            onClick={() => openConnectModal(device)}
                                            className="flex-1 inline-flex items-center justify-center gap-1.5 px-3 h-9 rounded-[10px] text-[12px] font-semibold bg-[#2142e7] text-white hover:bg-[#182fa5] transition disabled:opacity-50"
                                        >
                                            <Key className="w-3.5 h-3.5" />
                                            Hubungkan / Scan QR
                                        </button>
                                    ) : (
                                        <button
                                            type="button"
                                            onClick={() => handleLogoutDevice(device)}
                                            className="flex-1 inline-flex items-center justify-center gap-1.5 px-3 h-9 rounded-[10px] text-[12px] font-semibold bg-white text-red-600 border border-red-200 hover:bg-red-50 transition dark:bg-red-950/30 dark:text-red-400 dark:border-red-900/50 dark:hover:bg-red-950/50"
                                        >
                                            <LogOut className="w-3.5 h-3.5" />
                                            Putus Sesi
                                        </button>
                                    )}

                                    {!device.is_default && (
                                        <button
                                            type="button"
                                            onClick={() => handleSetDefault(device)}
                                            title="Jadikan device utama sistem"
                                            className="px-3 h-9 rounded-[10px] text-[12px] font-semibold bg-white text-[#111827] border border-[#e5e7eb] hover:bg-[#f3f4f6] transition dark:bg-[#18181b] dark:text-white dark:border-white/10 dark:hover:bg-white/10"
                                        >
                                            Set Utama
                                        </button>
                                    )}

                                    <button
                                        type="button"
                                        onClick={() => handleDeleteDevice(device)}
                                        title="Hapus device"
                                        className="w-9 h-9 inline-flex items-center justify-center rounded-[10px] bg-white text-[#70747d] border border-[#e5e7eb] hover:text-red-600 hover:border-red-200 hover:bg-red-50 transition dark:bg-[#18181b] dark:text-[#a1a1aa] dark:border-white/10 dark:hover:text-red-400"
                                    >
                                        <Trash2 className="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>

            {/* Main Workspace: Send Message + Recent Activity */}
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
                {/* Send WhatsApp Message */}
                <div className="lg:col-span-5 rounded-[16px] bg-white border border-[#e5e7eb] p-6 dark:bg-[#111113] dark:border-white/10">
                    <div className="flex items-center gap-2.5 mb-5">
                        <div className="w-9 h-9 rounded-[10px] bg-[#2142e7]/10 text-[#2142e7] flex items-center justify-center">
                            <Send className="w-4 h-4" />
                        </div>
                        <div>
                            <h2 className="text-[16px] font-bold text-[#111827] dark:text-white">
                                Kirim Pesan WhatsApp
                            </h2>
                            <p className="text-[12px] text-[#70747d] dark:text-[#a1a1aa]">
                                Kirim pesan langsung dari device yang sedang terhubung
                            </p>
                        </div>
                    </div>

                    <form onSubmit={handleSendMessage} className="space-y-4">
                        <div>
                            <label className="block text-[13px] font-semibold text-[#111827] dark:text-white mb-1.5">
                                Pilih Device Pengirim
                            </label>
                            {connectedDevices.length > 0 ? (
                                <Select
                                    value={sendForm.data.session_id}
                                    onChange={(val) => sendForm.setData('session_id', val)}
                                    options={deviceSelectOptions}
                                    placeholder="Pilih device terhubung..."
                                />
                            ) : (
                                <div className="rounded-[12px] border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-[12px] text-amber-800 dark:bg-amber-950/30 dark:border-amber-900/50 dark:text-amber-300">
                                    Belum ada device yang berstatus <strong>Terhubung</strong>. Hubungkan device terlebih dahulu di atas.
                                </div>
                            )}
                        </div>

                        <div>
                            <div className="flex items-center justify-between mb-1.5">
                                <label className="block text-[13px] font-semibold text-[#111827] dark:text-white">
                                    Nomor Tujuan / Group JID
                                </label>
                                <div className="flex items-center gap-1.5">
                                    {presets.default_to && (
                                        <button
                                            type="button"
                                            onClick={() => sendForm.setData('to', presets.default_to)}
                                            className="px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#f3f4f6] text-[#374151] hover:bg-[#e5e7eb] transition dark:bg-white/10 dark:text-[#d4d4d8] dark:hover:bg-white/15"
                                        >
                                            Default
                                        </button>
                                    )}
                                    {presets.metro_recipients && (
                                        <button
                                            type="button"
                                            onClick={() => sendForm.setData('to', presets.metro_recipients)}
                                            className="px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#f3f4f6] text-[#374151] hover:bg-[#e5e7eb] transition dark:bg-white/10 dark:text-[#d4d4d8] dark:hover:bg-white/15"
                                        >
                                            Grup Metro
                                        </button>
                                    )}
                                </div>
                            </div>
                            <input
                                type="text"
                                value={sendForm.data.to}
                                onChange={(e) => sendForm.setData('to', e.target.value)}
                                placeholder="081234567890, 62856xxxx atau 120363xxxx@g.us"
                                className="w-full h-11 px-3.5 rounded-[12px] text-[14px] bg-white text-[#111827] border border-[#e5e7eb] focus:border-[#2142e7] focus:outline-none dark:bg-[#18181b] dark:text-white dark:border-white/10"
                            />
                            {sendForm.errors.to && (
                                <p className="text-[12px] text-red-600 mt-1">{sendForm.errors.to}</p>
                            )}
                        </div>

                        <div>
                            <div className="flex items-center justify-between mb-1.5">
                                <label className="block text-[13px] font-semibold text-[#111827] dark:text-white">
                                    Isi Pesan
                                </label>
                                <div className="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        onClick={() => applyQuickTemplate('test')}
                                        className="px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#f3f4f6] text-[#374151] hover:bg-[#e5e7eb] transition dark:bg-white/10 dark:text-[#d4d4d8]"
                                    >
                                        Test Ping
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => applyQuickTemplate('metro')}
                                        className="px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#f3f4f6] text-[#374151] hover:bg-[#e5e7eb] transition dark:bg-white/10 dark:text-[#d4d4d8]"
                                    >
                                        Metro FU
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => applyQuickTemplate('maintenance')}
                                        className="px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#f3f4f6] text-[#374151] hover:bg-[#e5e7eb] transition dark:bg-white/10 dark:text-[#d4d4d8]"
                                    >
                                        Maintenance
                                    </button>
                                </div>
                            </div>
                            <textarea
                                rows={5}
                                value={sendForm.data.message}
                                onChange={(e) => sendForm.setData('message', e.target.value)}
                                placeholder="Tulis pesan WhatsApp di sini..."
                                className="w-full p-3.5 rounded-[12px] text-[14px] bg-white text-[#111827] border border-[#e5e7eb] focus:border-[#2142e7] focus:outline-none resize-y dark:bg-[#18181b] dark:text-white dark:border-white/10"
                            />
                            {sendForm.errors.message && (
                                <p className="text-[12px] text-red-600 mt-1">{sendForm.errors.message}</p>
                            )}
                        </div>

                        <div className="flex items-center justify-end pt-1">
                            <button
                                type="submit"
                                disabled={sendForm.processing || connectedDevices.length === 0}
                                className="inline-flex items-center gap-2 px-5 h-10 rounded-[12px] text-[14px] font-semibold bg-[#2142e7] text-white hover:bg-[#182fa5] transition disabled:opacity-50"
                            >
                                <Send className="w-4 h-4" />
                                {sendForm.processing ? 'Mengirim...' : 'Kirim Pesan'}
                            </button>
                        </div>
                    </form>
                </div>

                {/* Recent Activity */}
                <div className="lg:col-span-7 rounded-[16px] bg-white border border-[#e5e7eb] p-6 dark:bg-[#111113] dark:border-white/10">
                    <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                        <div>
                            <h2 className="text-[16px] font-bold text-[#111827] dark:text-white">
                                Riwayat Pesan Terbaru
                            </h2>
                            <p className="text-[12px] text-[#70747d] dark:text-[#a1a1aa]">
                                Log pesan keluar (manual & otomatis sistem) serta pesan masuk dari device terhubung
                            </p>
                        </div>
                        <div className="inline-flex p-1 rounded-[10px] bg-[#f3f4f6] dark:bg-white/5 self-start">
                            <button
                                type="button"
                                onClick={() => setActivityTab('outgoing')}
                                className={`px-3 py-1.5 rounded-[8px] text-[12px] font-semibold transition ${
                                    activityTab === 'outgoing'
                                        ? 'bg-white text-[#111827] shadow-sm dark:bg-[#18181b] dark:text-white'
                                        : 'text-[#4b5563] dark:text-[#a1a1aa]'
                                }`}
                            >
                                Pesan Keluar ({recentOutgoing.length})
                            </button>
                            <button
                                type="button"
                                onClick={() => setActivityTab('incoming')}
                                className={`px-3 py-1.5 rounded-[8px] text-[12px] font-semibold transition ${
                                    activityTab === 'incoming'
                                        ? 'bg-white text-[#111827] shadow-sm dark:bg-[#18181b] dark:text-white'
                                        : 'text-[#4b5563] dark:text-[#a1a1aa]'
                                }`}
                            >
                                Pesan Masuk ({recentIncoming.length})
                            </button>
                        </div>
                    </div>

                    {activityTab === 'outgoing' ? (
                        recentOutgoing.length === 0 ? (
                            <div className="py-12 text-center text-[13px] text-[#70747d] dark:text-[#a1a1aa]">
                                Belum ada pesan keluar yang tercatat.
                            </div>
                        ) : (
                            <div className="divide-y divide-[#e5e7eb] dark:divide-white/10">
                                {recentOutgoing.map((item) => (
                                    <div key={item.id} className="py-3.5 flex items-start justify-between gap-4">
                                        <div className="min-w-0">
                                            <div className="flex items-center gap-2 flex-wrap">
                                                <span className="text-[13px] font-semibold font-mono text-[#111827] dark:text-white">
                                                    {item.to}
                                                </span>
                                                <span className="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-400 dark:border-emerald-500/30">
                                                    Terkirim
                                                </span>
                                                {item.device_name && (
                                                    <span className="text-[11px] px-2 py-0.5 rounded-full bg-[#f3f4f6] text-[#4b5563] dark:bg-white/10 dark:text-[#d4d4d8]">
                                                        via {item.device_name}
                                                    </span>
                                                )}
                                                <span className="text-[11px] text-[#70747d] dark:text-[#a1a1aa]">
                                                    oleh {item.sent_by}
                                                </span>
                                            </div>
                                            <p className="text-[13px] text-[#4b5563] dark:text-[#d4d4d8] mt-1 whitespace-pre-line line-clamp-3">
                                                {item.body}
                                            </p>
                                        </div>
                                        <span className="text-[11px] text-[#70747d] dark:text-[#a1a1aa] shrink-0 flex items-center gap-1">
                                            <Clock className="w-3.5 h-3.5" />
                                            {item.time}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        )
                    ) : recentIncoming.length === 0 ? (
                        <div className="py-12 text-center text-[13px] text-[#70747d] dark:text-[#a1a1aa]">
                            Belum ada pesan masuk yang diterima.
                        </div>
                    ) : (
                        <div className="divide-y divide-[#e5e7eb] dark:divide-white/10">
                            {recentIncoming.map((item) => (
                                <div key={item.id} className="py-3.5 flex items-start justify-between gap-4">
                                    <div className="min-w-0">
                                        <div className="flex items-center gap-2 flex-wrap">
                                            <span className="text-[13px] font-semibold font-mono text-[#111827] dark:text-white">
                                                {item.from}
                                            </span>
                                            {item.push_name && (
                                                <span className="text-[12px] text-[#4b5563] dark:text-[#d4d4d8]">
                                                    ({item.push_name})
                                                </span>
                                            )}
                                            {item.device_name && (
                                                <span className="text-[11px] px-2 py-0.5 rounded-full bg-[#f3f4f6] text-[#4b5563] dark:bg-white/10 dark:text-[#d4d4d8]">
                                                    ke {item.device_name}
                                                </span>
                                            )}
                                        </div>
                                        <p className="text-[13px] text-[#4b5563] dark:text-[#d4d4d8] mt-1 whitespace-pre-line line-clamp-3">
                                            {item.body}
                                        </p>
                                    </div>
                                    <span className="text-[11px] text-[#70747d] dark:text-[#a1a1aa] shrink-0 flex items-center gap-1">
                                        <Clock className="w-3.5 h-3.5" />
                                        {item.time}
                                    </span>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </div>

            {/* Modal: Tambah Device */}
            <Modal
                open={showAddModal}
                onClose={() => setShowAddModal(false)}
                title="Tambah Device WhatsApp"
                maxWidth="md"
            >
                <form onSubmit={handleAddDevice} className="space-y-4">
                    <div>
                        <label className="block text-[13px] font-semibold text-[#111827] dark:text-white mb-1.5">
                            Nama Device / Label *
                        </label>
                        <input
                            type="text"
                            value={addForm.data.name}
                            onChange={(e) => addForm.setData('name', e.target.value)}
                            placeholder="Contoh: NOC Utama, Admin Finance, CS GMDP"
                            required
                            className="w-full h-11 px-3.5 rounded-[12px] text-[14px] bg-white text-[#111827] border border-[#e5e7eb] focus:border-[#2142e7] focus:outline-none dark:bg-[#18181b] dark:text-white dark:border-white/10"
                        />
                        {addForm.errors.name && (
                            <p className="text-[12px] text-red-600 mt-1">{addForm.errors.name}</p>
                        )}
                    </div>

                    <label className="flex items-center gap-2.5 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            checked={addForm.data.is_default}
                            onChange={(e) => addForm.setData('is_default', e.target.checked)}
                            className="w-4 h-4 rounded border-[#d9dadc] text-[#2142e7] focus:ring-[#2142e7]"
                        />
                        <span className="text-[13px] text-[#374151] dark:text-[#d4d4d8]">
                            Jadikan device utama untuk seluruh notifikasi otomatis SuperNOC
                        </span>
                    </label>

                    <div className="flex justify-end gap-2.5 pt-2">
                        <button
                            type="button"
                            onClick={() => setShowAddModal(false)}
                            className="px-4 h-10 rounded-[12px] text-[13px] font-semibold bg-white text-[#374151] border border-[#e5e7eb] hover:bg-[#f9fafb] dark:bg-[#18181b] dark:text-white dark:border-white/10"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={addForm.processing}
                            className="px-5 h-10 rounded-[12px] text-[13px] font-semibold bg-[#2142e7] text-white hover:bg-[#182fa5] transition disabled:opacity-50"
                        >
                            {addForm.processing ? 'Menyimpan...' : 'Simpan Device'}
                        </button>
                    </div>
                </form>
            </Modal>

            {/* Modal: Hubungkan Device (QR Code & Pairing Code) */}
            <Modal
                open={connectDevice !== null}
                onClose={() => setConnectDevice(null)}
                title={connectDevice ? `Hubungkan: ${connectDevice.name}` : 'Hubungkan Device'}
                maxWidth="md"
            >
                {connectDevice && (
                    <div className="space-y-4">
                        <div className="flex items-center justify-between">
                            <span className="text-[13px] text-[#4b5563] dark:text-[#a1a1aa]">Status Koneksi</span>
                            {statusBadge(liveStatus)}
                        </div>

                        {liveStatus === 'connected' ? (
                            <div className="rounded-[14px] border border-emerald-200 bg-emerald-50 p-6 text-center dark:bg-emerald-950/30 dark:border-emerald-900/50">
                                <CheckCircle2 className="w-10 h-10 text-emerald-600 dark:text-emerald-400 mx-auto mb-2" />
                                <p className="text-[15px] font-bold text-emerald-900 dark:text-emerald-200">
                                    Perangkat Berhasil Terhubung!
                                </p>
                                <p className="text-[13px] text-emerald-700 dark:text-emerald-300 mt-1">
                                    Device &ldquo;{connectDevice.name}&rdquo; siap digunakan untuk mengirim dan menerima pesan WhatsApp.
                                </p>
                                <button
                                    type="button"
                                    onClick={() => setConnectDevice(null)}
                                    className="mt-4 px-5 h-10 rounded-[12px] text-[13px] font-semibold bg-emerald-600 text-white hover:bg-emerald-700 transition"
                                >
                                    Selesai
                                </button>
                            </div>
                        ) : (
                            <>
                                {/* Mode Switcher */}
                                <div className="grid grid-cols-2 p-1 rounded-[10px] bg-[#f3f4f6] dark:bg-white/5">
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setConnectMode('qr');
                                            setConnectError(null);
                                        }}
                                        className={`py-2 rounded-[8px] text-[13px] font-semibold transition ${
                                            connectMode === 'qr'
                                                ? 'bg-white text-[#111827] shadow-sm dark:bg-[#18181b] dark:text-white'
                                                : 'text-[#4b5563] dark:text-[#a1a1aa]'
                                        }`}
                                    >
                                        Scan QR Code
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setConnectMode('pair');
                                            setConnectError(null);
                                        }}
                                        className={`py-2 rounded-[8px] text-[13px] font-semibold transition ${
                                            connectMode === 'pair'
                                                ? 'bg-white text-[#111827] shadow-sm dark:bg-[#18181b] dark:text-white'
                                                : 'text-[#4b5563] dark:text-[#a1a1aa]'
                                        }`}
                                    >
                                        Pairing Code
                                    </button>
                                </div>

                                {connectError && (
                                    <div className="rounded-[12px] border border-red-200 bg-red-50 px-3.5 py-2.5 text-[12px] text-red-700 dark:bg-red-950/30 dark:border-red-900/50 dark:text-red-300">
                                        {connectError}
                                    </div>
                                )}

                                {connectMode === 'qr' ? (
                                    <div className="flex flex-col items-center text-center">
                                        {qrDataUrl ? (
                                            <div className="p-3 bg-white rounded-[16px] border border-[#e5e7eb] shadow-sm">
                                                <img
                                                    src={qrDataUrl}
                                                    alt="QR Code WhatsApp"
                                                    className="w-60 h-60 object-contain"
                                                />
                                            </div>
                                        ) : (
                                            <div className="w-60 h-60 rounded-[16px] border border-dashed border-[#d9dadc] dark:border-white/15 flex flex-col items-center justify-center p-4 text-[#70747d] dark:text-[#a1a1aa]">
                                                <RefreshCw className={`w-7 h-7 mb-2 ${connectLoading ? 'animate-spin' : ''}`} />
                                                <span className="text-[12px]">
                                                    {connectLoading
                                                        ? 'Membuat QR Code dari WhatsApp...'
                                                        : 'Menunggu QR Code...'}
                                                </span>
                                            </div>
                                        )}

                                        <p className="text-[12px] text-[#70747d] dark:text-[#a1a1aa] mt-3 max-w-xs">
                                            Buka <strong>WhatsApp</strong> di HP &rarr; <strong>Perangkat Tertaut</strong> &rarr; <strong>Tautkan Perangkat</strong>, lalu arahkan kamera ke QR di atas.
                                        </p>

                                        <button
                                            type="button"
                                            disabled={connectLoading}
                                            onClick={() => triggerConnectQr(connectDevice)}
                                            className="mt-4 inline-flex items-center gap-1.5 px-4 h-9 rounded-[10px] text-[12px] font-semibold bg-white text-[#111827] border border-[#e5e7eb] hover:bg-[#f9fafb] transition dark:bg-[#18181b] dark:text-white dark:border-white/10"
                                        >
                                            <RefreshCw className={`w-3.5 h-3.5 ${connectLoading ? 'animate-spin' : ''}`} />
                                            Muat Ulang QR
                                        </button>
                                    </div>
                                ) : (
                                    <form onSubmit={handleRequestPairCode} className="space-y-3">
                                        <div>
                                            <label className="block text-[12px] font-semibold text-[#111827] dark:text-white mb-1.5">
                                                Nomor WhatsApp (Format 628xxx)
                                            </label>
                                            <input
                                                type="text"
                                                value={pairPhone}
                                                onChange={(e) => setPairPhone(e.target.value)}
                                                placeholder="6281234567890"
                                                className="w-full h-11 px-3.5 rounded-[12px] text-[14px] bg-white text-[#111827] border border-[#e5e7eb] focus:border-[#2142e7] focus:outline-none dark:bg-[#18181b] dark:text-white dark:border-white/10"
                                            />
                                        </div>

                                        <button
                                            type="submit"
                                            disabled={pairLoading || !pairPhone.trim()}
                                            className="w-full h-10 rounded-[12px] text-[13px] font-semibold bg-[#2142e7] text-white hover:bg-[#182fa5] transition disabled:opacity-50"
                                        >
                                            {pairLoading ? 'Meminta Pairing Code...' : 'Dapatkan Kode Tautan (8 Digit)'}
                                        </button>

                                        {pairCode && (
                                            <div className="rounded-[12px] border border-[#2142e7]/30 bg-[#2142e7]/5 p-4 text-center">
                                                <span className="text-[11px] uppercase tracking-wider font-semibold text-[#2142e7]">
                                                    Kode Tautan WhatsApp
                                                </span>
                                                <p className="text-[26px] font-bold font-mono tracking-[0.22em] text-[#111827] dark:text-white mt-1">
                                                    {pairCode}
                                                </p>
                                                <p className="text-[11px] text-[#70747d] dark:text-[#a1a1aa] mt-1">
                                                    Masukkan kode ini di WhatsApp &rarr; Perangkat Tertaut &rarr; Tautkan dengan nomor telepon.
                                                </p>
                                            </div>
                                        )}
                                    </form>
                                )}
                            </>
                        )}
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
