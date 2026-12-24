import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowSwapHorizontal,
    BellRing,
    CableLink,
    Cpu,
    CpuBolt,
    Global,
    Network,
    RefreshCw,
    Server,
    Wrench,
    Zap,
} from '@/components/icons';
import {
    Bar,
    BarChart,
    CartesianGrid,
    Cell,
    Legend,
    Pie,
    PieChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import AppLayout from '@/layouts/AppLayout';
import DashboardAnnouncementModal, {
    type DashboardAnnouncement,
} from '@/components/DashboardAnnouncementModal';
import Select from '@/components/Select';
import type { SharedPageProps } from '@/types';
import { useState } from 'react';

interface InventoryCard {
    key: string;
    label: string;
    value: number;
    unit: string;
    description: string;
    color: string;
}

interface MetroOutagePoint {
    name: string;
    total: number;
}

interface LogDistPoint {
    name: string;
    value: number;
    color: string;
}

interface DashboardProps {
    inventory: InventoryCard[];
    metroOutageChart: MetroOutagePoint[];
    logDistribution: LogDistPoint[];
    period: string;
    periodOptions: { value: string; label: string }[];
    summary: {
        open_reseller_logs: number;
        open_enduser_logs: number;
        open_metro_reminders: number;
        total_metro_links: number;
    };
    currentYear: string;
    refreshedAt: string;
    unreadAnnouncements?: DashboardAnnouncement[];
}

const inventoryIconMap: Record<string, React.ComponentType<{ className?: string }>> = {
    juniper: Server,
    sfp10g: CpuBolt,
    qsfp40g: Zap,
    qsfp100g_lr4: Global,
    qsfp100g_cwdm4: ArrowSwapHorizontal,
    patch_core: CableLink,
};

// Arcade cohesive tonal ramp: Voltage Blue + Midnight Ink + Cool Neutrals
const arcadeBarRamp = [
    '#2142e7',
    '#3b5cf0',
    '#5c78f5',
    '#8299f8',
    '#a5b6fb',
    '#182fa5',
    '#414652',
    '#70747d',
];

const arcadeDonutRamp = ['#2142e7', '#111827', '#9ca3af', '#70747d'];

export default function Dashboard({
    inventory,
    metroOutageChart,
    logDistribution,
    period,
    periodOptions,
    summary,
    currentYear,
    refreshedAt,
    unreadAnnouncements = [],
}: DashboardProps) {
    const { props } = usePage<SharedPageProps>();
    const user = props.auth?.user;
    const [refreshing, setRefreshing] = useState(false);

    const handlePeriodChange = (newPeriod: string) => {
        router.get('/', { period: newPeriod }, { preserveState: true, preserveScroll: true });
    };

    const handleRefresh = () => {
        setRefreshing(true);
        router.get(
            '/',
            { period, refresh: 1 },
            {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => setRefreshing(false),
            }
        );
    };

    return (
        <AppLayout title="Dashboard">
            <Head title="Dashboard" />

            <div className="space-y-8">
                {/* Arcade Signature Hero Gradient Banner */}
                <div className="arcade-hero-gradient p-7 sm:p-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-5">
                    <div>
                        <div className="inline-flex items-center gap-2 rounded-full bg-white border border-[#e5e7eb] px-3 py-1 text-[12px] mb-3">
                            <span className="h-1.5 w-1.5 rounded-full bg-[#2142e7]" />
                            <span className="font-semibold text-[#111827]">SuperNOC</span>
                            <span className="text-[#d9dadc]">|</span>
                            <span className="text-[#4b5563]">Diperbarui {refreshedAt}</span>
                        </div>
                        <h2 className="text-[26px] sm:text-[30px] font-bold text-[#111827] tracking-[-0.02em] leading-tight">
                            Selamat Datang, {user?.name ?? 'NOC'}
                        </h2>
                        <p className="mt-1.5 text-[14px] text-[#4b5563] max-w-xl">
                            Ringkasan operasional jaringan, inventaris data center, dan status gangguan Metro-E secara cepat tanpa polling berat.
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={handleRefresh}
                        disabled={refreshing}
                        className="arcade-btn-ghost inline-flex items-center gap-2 self-start sm:self-auto px-4 py-2.5 text-[13px]"
                    >
                        <RefreshCw className={`h-3.5 w-3.5 text-[#2142e7] ${refreshing ? 'animate-spin' : ''}`} />
                        Refresh Data
                    </button>
                </div>

                {/* Operational Quick Stats */}
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    {[
                        {
                            href: '/activity-logs?status=Open',
                            label: 'Reseller Logs Open',
                            value: summary.open_reseller_logs,
                            icon: AlertTriangle,
                            highlight: summary.open_reseller_logs > 0,
                        },
                        {
                            href: '/end-user-logs?status=Open',
                            label: 'End User Logs Open',
                            value: summary.open_enduser_logs,
                            icon: Wrench,
                            highlight: false,
                        },
                        {
                            href: '/metro-reminders?status=open',
                            label: 'Reminder FU Metro Aktif',
                            value: summary.open_metro_reminders,
                            icon: BellRing,
                            highlight: summary.open_metro_reminders > 0,
                        },
                        {
                            href: '/daftar-metro',
                            label: 'Total Link Metro',
                            value: summary.total_metro_links,
                            icon: Network,
                            highlight: false,
                        },
                    ].map((stat) => {
                        const Icon = stat.icon;
                        return (
                            <Link
                                key={stat.label}
                                href={stat.href}
                                    className="arcade-card p-4 sm:p-5 group hover:-translate-y-0.5 transition-all flex items-start justify-between gap-3"
                            >
                                <div>
                                    <p className="text-[12px] font-medium text-[#70747d]">
                                        {stat.label}
                                    </p>
                                    <p className="mt-2 text-[28px] font-bold text-[#111827] tracking-[-0.02em] leading-none">
                                        {stat.value.toLocaleString('id-ID')}
                                    </p>
                                </div>
                                <div
                                    className={`h-9 w-9 rounded-[12px] flex items-center justify-center transition-colors ${
                                        stat.highlight
                                            ? 'bg-[#2142e7]/10 text-[#2142e7]'
                                            : 'bg-[#f3f4f6] text-[#4b5563] group-hover:bg-[#2142e7]/10 group-hover:text-[#2142e7]'
                                    }`}
                                >
                                    <Icon className="h-4 w-4" />
                                </div>
                            </Link>
                        );
                    })}
                </div>

                {/* Inventory Overview */}
                <section>
                    <div className="mb-4 flex items-end justify-between">
                        <div>
                            <h3 className="text-[18px] font-semibold text-[#111827] tracking-[-0.015em]">
                                Overview Inventaris Jaringan
                            </h3>
                            <p className="mt-0.5 text-[13px] text-[#70747d]">
                                Ketersediaan stok unit core router dan modul transceiver optic data center.
                            </p>
                        </div>
                    </div>
                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        {inventory.map((item) => {
                            const Icon = inventoryIconMap[item.key] ?? Cpu;
                            return (
                                <div
                                    key={item.key}
                                className="arcade-card p-4 sm:p-5 flex items-center justify-between gap-3 sm:gap-4"
                                >
                                    <div>
                                        <p className="text-[13px] font-medium text-[#4b5563]">
                                            {item.label}
                                        </p>
                                        <p className="mt-1.5 text-[24px] font-bold text-[#111827] tracking-[-0.015em]">
                                            {item.value.toLocaleString('id-ID')}{' '}
                                            <span className="text-[13px] font-medium text-[#70747d]">
                                                {item.unit}
                                            </span>
                                        </p>
                                        <p className="mt-1 text-[12px] text-[#70747d]">
                                            {item.description}
                                        </p>
                                    </div>
                                    <div className="h-10 w-10 rounded-[12px] bg-[#f3f4f6] text-[#2142e7] flex items-center justify-center shrink-0">
                                        <Icon className="h-5 w-5" />
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </section>

                {/* Charts Row */}
                <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    {/* Metro-E Outages Bar Chart */}
                    <div className="lg:col-span-2 arcade-card p-4 sm:p-6">
                        <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                            <div>
                                <h3 className="text-[16px] font-semibold text-[#111827] tracking-[-0.015em]">
                                    Grafik Gangguan Metro-E
                                </h3>
                                <p className="mt-0.5 text-[12px] text-[#70747d]">
                                    Ranking gangguan Metro-E berdasarkan vendor metro terbanyak.
                                </p>
                            </div>
                            <Select
                                size="sm"
                                value={period}
                                onChange={handlePeriodChange}
                                options={periodOptions}
                                className="w-48"
                            />
                        </div>

                        <div className="h-72 w-full">
                            {metroOutageChart.length === 0 ? (
                                <div className="h-full flex items-center justify-center text-xs text-[#70747d]">
                                    Belum ada gangguan Metro-E pada periode ini.
                                </div>
                            ) : (
                                <ResponsiveContainer width="100%" height="100%">
                                    <BarChart
                                        data={metroOutageChart}
                                        margin={{ top: 8, right: 12, left: -12, bottom: 8 }}
                                    >
                                        <CartesianGrid strokeDasharray="3 3" stroke="#e5e7eb" vertical={false} />
                                        <XAxis dataKey="name" tick={{ fontSize: 11, fill: '#70747d' }} axisLine={false} tickLine={false} />
                                        <YAxis allowDecimals={false} tick={{ fontSize: 11, fill: '#70747d' }} axisLine={false} tickLine={false} />
                                        <Tooltip
                                            cursor={{ fill: '#f3f4f6' }}
                                            contentStyle={{
                                                borderRadius: 12,
                                                border: '1px solid #e5e7eb',
                                                boxShadow: 'rgba(17,24,39,0.08) 0px 8px 16px',
                                                fontSize: 12,
                                            }}
                                        />
                                        <Bar dataKey="total" name="Total Gangguan" radius={[8, 8, 0, 0]} maxBarSize={42}>
                                            {metroOutageChart.map((_, idx) => (
                                                <Cell
                                                    key={idx}
                                                    fill={arcadeBarRamp[idx % arcadeBarRamp.length]}
                                                />
                                            ))}
                                        </Bar>
                                    </BarChart>
                                </ResponsiveContainer>
                            )}
                        </div>
                    </div>

                    {/* Log Distribution Donut Chart */}
                    <div className="arcade-card p-4 sm:p-6">
                        <div className="mb-5">
                            <h3 className="text-[16px] font-semibold text-[#111827] tracking-[-0.015em]">
                                Distribusi Kategori & Status
                            </h3>
                            <p className="mt-0.5 text-[12px] text-[#70747d]">
                                Komposisi log Closed (Metro-E, IPLC) & Open (Trial) periode {currentYear}.
                            </p>
                        </div>

                        <div className="h-72 w-full">
                            {logDistribution.length === 0 ? (
                                <div className="h-full flex items-center justify-center text-xs text-[#70747d]">
                                    Belum ada data insiden tahun {currentYear}.
                                </div>
                            ) : (
                                <ResponsiveContainer width="100%" height="100%">
                                    <PieChart>
                                        <Pie
                                            data={logDistribution}
                                            dataKey="value"
                                            nameKey="name"
                                            innerRadius={62}
                                            outerRadius={90}
                                            paddingAngle={3}
                                        >
                                            {logDistribution.map((_, idx) => (
                                                <Cell
                                                    key={idx}
                                                    fill={arcadeDonutRamp[idx % arcadeDonutRamp.length]}
                                                />
                                            ))}
                                        </Pie>
                                        <Tooltip
                                            contentStyle={{
                                                borderRadius: 12,
                                                border: '1px solid #e5e7eb',
                                                fontSize: 12,
                                            }}
                                        />
                                        <Legend
                                            verticalAlign="bottom"
                                            iconType="circle"
                                            wrapperStyle={{ fontSize: 11, color: '#4b5563' }}
                                        />
                                    </PieChart>
                                </ResponsiveContainer>
                            )}
                        </div>
                    </div>
                </div>
            </div>

            <DashboardAnnouncementModal announcements={unreadAnnouncements} />
        </AppLayout>
    );
}
