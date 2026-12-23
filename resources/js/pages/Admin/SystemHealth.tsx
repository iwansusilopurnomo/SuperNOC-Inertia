import { Head, router } from '@inertiajs/react';
import {
    Activity,
    AlertTriangle,
    CheckCircle2,
    Clock,
    HardDrive,
    RefreshCw,
    Server,
    Zap,
} from '@/components/icons';
import { confirmAction } from '@/components/ConfirmDialog';
import { useState } from 'react';
import AppLayout from '@/layouts/AppLayout';

interface Props {
    checkedAt: string;
    system: {
        php_version: string;
        laravel_version: string;
        app_env: string;
        app_debug: boolean;
        timezone: string;
        queue_connection: string;
        cache_store: string;
        disk_total: number | null;
        disk_free: number | null;
    };
    database: {
        connected: boolean;
        error: string | null;
        connection: string;
        latency_ms: number;
        size_bytes: number | null;
        migrations: number;
    };
    queue: {
        pending: number;
        failed_count: number;
        failed_jobs: Array<{
            id: number;
            uuid: string;
            queue: string;
            failed_at: string;
            summary: string;
        }>;
    };
    waDevices: Array<{
        id: number;
        name: string;
        phone: string | null;
        status: string;
        is_default: boolean;
        last_connected_at: string | null;
    }>;
    schedulers: Array<{
        command: string;
        schedule: string;
        last_activity: string;
    }>;
    logs: Array<{
        timestamp: string;
        level: string;
        message: string;
    }>;
}

function formatBytes(bytes: number | null): string {
    if (bytes === null || bytes <= 0) return '-';
    const units = ['B', 'KB', 'MB', 'GB', 'TB'];
    const i = Math.min(units.length - 1, Math.floor(Math.log(bytes) / Math.log(1024)));
    return `${(bytes / Math.pow(1024, i)).toFixed(i === 0 ? 0 : 1)} ${units[i]}`;
}

function levelBadge(level: string): string {
    const lv = level.toUpperCase();
    if (['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'].includes(lv)) {
        return 'bg-rose-50 text-rose-700 border-rose-200';
    }
    if (lv === 'WARNING') {
        return 'bg-amber-50 text-amber-700 border-amber-200';
    }
    return 'bg-[#f3f4f6] text-[#4b5563] border-[#e5e7eb]';
}

function waStatusBadge(status: string): string {
    const s = (status || '').toLowerCase();
    if (s.includes('connect') || s === 'open' || s === 'ready') {
        return 'bg-emerald-50 text-emerald-700 border-emerald-200';
    }
    if (s.includes('qr') || s.includes('pair') || s.includes('pending')) {
        return 'bg-amber-50 text-amber-700 border-amber-200';
    }
    return 'bg-rose-50 text-rose-700 border-rose-200';
}

export default function SystemHealth({
    checkedAt,
    system,
    database,
    queue,
    waDevices,
    schedulers,
    logs,
}: Props) {
    const [refreshing, setRefreshing] = useState(false);

    const handleRefresh = () => {
        setRefreshing(true);
        router.reload({
            onFinish: () => setRefreshing(false),
        });
    };

    const handleClearCache = async () => {
        if (!(await confirmAction('Bersihkan seluruh cache aplikasi (config, route, view, cache)?'))) return;
        router.post('/admin/system-health/clear-cache', {}, { preserveScroll: true });
    };

    const diskUsedPct =
        system.disk_total && system.disk_free !== null
            ? Math.round(((system.disk_total - system.disk_free) / system.disk_total) * 100)
            : null;

    return (
        <AppLayout title="System Health">
            <Head title="System Health" />

            <div className="space-y-4">
                {/* Header */}
                <div className="arcade-card px-5 py-4 flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-3">
                        <div className="h-10 w-10 rounded-xl bg-[#2142e7]/10 text-[#2142e7] flex items-center justify-center">
                            <Activity className="h-5 w-5" />
                        </div>
                        <div>
                            <h2 className="text-[15px] font-bold text-[#111827]">System Health & Job Monitor</h2>
                            <p className="text-xs text-[#70747d]">Terakhir dicek: {checkedAt}</p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2">
                        <button
                            type="button"
                            onClick={handleClearCache}
                            className="arcade-btn-ghost h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                        >
                            <Zap className="h-3.5 w-3.5 text-amber-600" />
                            Clear Cache
                        </button>
                        <button
                            type="button"
                            onClick={handleRefresh}
                            disabled={refreshing}
                            className="arcade-btn-primary h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                        >
                            <RefreshCw className={`h-3.5 w-3.5 ${refreshing ? 'animate-spin' : ''}`} />
                            Refresh
                        </button>
                    </div>
                </div>

                {/* KPI Cards */}
                <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div className="arcade-card p-4">
                        <div className="flex items-center justify-between text-xs text-[#70747d]">
                            <span>Database</span>
                            {database.connected ? (
                                <CheckCircle2 className="h-4 w-4 text-emerald-600" />
                            ) : (
                                <AlertTriangle className="h-4 w-4 text-rose-600" />
                            )}
                        </div>
                        <div className={`mt-1.5 text-lg font-bold ${database.connected ? 'text-emerald-700' : 'text-rose-700'}`}>
                            {database.connected ? 'Connected' : 'Error'}
                        </div>
                        <div className="mt-0.5 text-[11px] text-[#70747d] font-mono">
                            {database.connection.toUpperCase()} · {database.latency_ms} ms
                            {database.size_bytes !== null ? ` · ${formatBytes(database.size_bytes)}` : ''}
                        </div>
                    </div>

                    <div className="arcade-card p-4">
                        <div className="flex items-center justify-between text-xs text-[#70747d]">
                            <span>Disk Usage</span>
                            <HardDrive className="h-4 w-4 text-[#2142e7]" />
                        </div>
                        <div className="mt-1.5 text-lg font-bold text-[#111827] font-mono">
                            {diskUsedPct !== null ? `${diskUsedPct}%` : '-'}
                        </div>
                        <div className="mt-0.5 text-[11px] text-[#70747d]">
                            Free {formatBytes(system.disk_free)} / {formatBytes(system.disk_total)}
                        </div>
                    </div>

                    <div className="arcade-card p-4">
                        <div className="flex items-center justify-between text-xs text-[#70747d]">
                            <span>Queue Jobs</span>
                            <Clock className="h-4 w-4 text-[#2142e7]" />
                        </div>
                        <div className="mt-1.5 text-lg font-bold text-[#111827] font-mono">
                            {queue.pending} <span className="text-xs font-normal text-[#70747d]">pending</span>
                        </div>
                        <div className={`mt-0.5 text-[11px] font-semibold ${queue.failed_count > 0 ? 'text-rose-600' : 'text-emerald-700'}`}>
                            {queue.failed_count} failed jobs
                        </div>
                    </div>

                    <div className="arcade-card p-4">
                        <div className="flex items-center justify-between text-xs text-[#70747d]">
                            <span>Runtime</span>
                            <Server className="h-4 w-4 text-[#2142e7]" />
                        </div>
                        <div className="mt-1.5 text-lg font-bold text-[#111827] font-mono">
                            PHP {system.php_version}
                        </div>
                        <div className="mt-0.5 text-[11px] text-[#70747d]">
                            Laravel {system.laravel_version} · {system.app_env}
                        </div>
                    </div>
                </div>

                {/* Environment & Schedulers */}
                <div className="grid grid-cols-1 xl:grid-cols-2 gap-4">
                    <div className="arcade-card overflow-hidden">
                        <div className="px-5 py-3.5 border-b border-[#e5e7eb] text-[13px] font-semibold text-[#111827]">
                            Konfigurasi Runtime
                        </div>
                        <dl className="divide-y divide-[#e5e7eb] text-xs">
                            {[
                                ['Environment', system.app_env],
                                ['Debug Mode', system.app_debug ? 'ON (Disarankan OFF di prod)' : 'OFF'],
                                ['Timezone', system.timezone],
                                ['Queue Driver', system.queue_connection],
                                ['Cache Store', system.cache_store],
                                ['Total Migrations', String(database.migrations)],
                            ].map(([label, val]) => (
                                <div key={label} className="grid grid-cols-2 px-5 py-2.5">
                                    <dt className="text-[#70747d]">{label}</dt>
                                    <dd className="font-mono text-[#111827] text-right">{val}</dd>
                                </div>
                            ))}
                        </dl>
                    </div>

                    <div className="arcade-card overflow-hidden">
                        <div className="px-5 py-3.5 border-b border-[#e5e7eb] text-[13px] font-semibold text-[#111827]">
                            Scheduler & WhatsApp Devices
                        </div>
                        <div className="divide-y divide-[#e5e7eb] text-xs">
                            {schedulers.map((sch) => (
                                <div key={sch.command} className="px-5 py-3 flex items-center justify-between gap-2">
                                    <div>
                                        <div className="font-mono font-semibold text-[#111827]">{sch.command}</div>
                                        <div className="text-[11px] text-[#70747d]">{sch.schedule}</div>
                                    </div>
                                    <div className="text-[11px] text-[#4b5563] text-right">{sch.last_activity}</div>
                                </div>
                            ))}
                            {waDevices.length === 0 ? (
                                <div className="px-5 py-3 text-[11px] text-[#70747d]">Belum ada device WA Gateway terdaftar.</div>
                            ) : (
                                waDevices.map((d) => (
                                    <div key={d.id} className="px-5 py-3 flex items-center justify-between gap-2">
                                        <div>
                                            <div className="font-semibold text-[#111827]">
                                                {d.name} {d.is_default ? <span className="text-[10px] text-[#2142e7]">(Default)</span> : null}
                                            </div>
                                            <div className="text-[11px] text-[#70747d] font-mono">{d.phone || '-'}</div>
                                        </div>
                                        <span className={`inline-flex rounded-full border px-2.5 py-0.5 text-[10px] font-semibold capitalize ${waStatusBadge(d.status)}`}>
                                            {d.status || 'unknown'}
                                        </span>
                                    </div>
                                ))
                            )}
                        </div>
                    </div>
                </div>

                {/* Failed Jobs */}
                {queue.failed_jobs.length > 0 && (
                    <div className="arcade-card overflow-hidden">
                        <div className="px-5 py-3.5 border-b border-[#e5e7eb] text-[13px] font-semibold text-rose-700">
                            Failed Jobs Terbaru ({queue.failed_count})
                        </div>
                        <div className="overflow-x-auto">
                            <table className="w-full text-xs">
                                <thead className="bg-[#f9fafb] border-b border-[#e5e7eb] text-[#4b5563]">
                                    <tr>
                                        <th className="px-4 py-2.5 text-left font-semibold">Queue</th>
                                        <th className="px-4 py-2.5 text-left font-semibold">Waktu Gagal</th>
                                        <th className="px-4 py-2.5 text-left font-semibold">Ringkasan Error</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#e5e7eb]">
                                    {queue.failed_jobs.map((job) => (
                                        <tr key={job.id}>
                                            <td className="px-4 py-2.5 font-mono text-[#111827]">{job.queue}</td>
                                            <td className="px-4 py-2.5 font-mono text-[#4b5563] whitespace-nowrap">{job.failed_at}</td>
                                            <td className="px-4 py-2.5 font-mono text-[11px] text-rose-700">{job.summary}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}

                {/* Recent Logs */}
                <div className="arcade-card overflow-hidden">
                    <div className="px-5 py-3.5 border-b border-[#e5e7eb] flex items-center justify-between">
                        <span className="text-[13px] font-semibold text-[#111827]">Log Aplikasi Terbaru (`laravel.log`)</span>
                        <span className="text-[11px] text-[#70747d]">{logs.length} entri terakhir</span>
                    </div>
                    {logs.length === 0 ? (
                        <p className="px-5 py-8 text-center text-xs text-[#70747d]">Tidak ada entri log terbaru.</p>
                    ) : (
                        <div className="divide-y divide-[#e5e7eb] text-xs">
                            {logs.map((entry, idx) => (
                                <div key={`${entry.timestamp}-${idx}`} className="px-5 py-2.5 flex flex-col sm:flex-row sm:items-start gap-2">
                                    <div className="flex items-center gap-2 shrink-0">
                                        <span className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${levelBadge(entry.level)}`}>
                                            {entry.level}
                                        </span>
                                        <span className="font-mono text-[11px] text-[#70747d]">{entry.timestamp}</span>
                                    </div>
                                    <p className="font-mono text-[11px] text-[#374151] break-all">{entry.message}</p>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
