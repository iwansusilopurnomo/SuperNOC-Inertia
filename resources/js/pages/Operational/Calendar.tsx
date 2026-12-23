import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowRight,
    Calendar as CalendarIcon,
    ChevronLeft,
    ChevronRight,
    Clock,
} from '@/components/icons';
import { useMemo, useState } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Modal from '@/components/Modal';

type EventSource = 'dc_visit' | 'company_visit' | 'activation' | 'end_user_install' | 'metro_reminder';

interface CalendarEvent {
    id: string;
    source: EventSource;
    title: string;
    date: string;
    time: string | null;
    status: string | null;
    subtitle: string | null;
    detail: string | null;
    url: string;
}

interface Props {
    month: string;
    events: CalendarEvent[];
    counts: Partial<Record<EventSource, number>>;
    sources: EventSource[];
}

const SOURCE_META: Record<
    EventSource,
    { label: string; chip: string; dot: string; badge: string }
> = {
    dc_visit: {
        label: 'Kunjungan DC',
        chip: 'bg-[#2142e7]/10 text-[#2142e7] border-[#2142e7]/20 hover:bg-[#2142e7]/20',
        dot: 'bg-[#2142e7]',
        badge: 'bg-[#2142e7]/10 text-[#2142e7] border-[#2142e7]/20',
    },
    company_visit: {
        label: 'Kunjungan Perusahaan',
        chip: 'bg-violet-50 text-violet-700 border-violet-200 hover:bg-violet-100',
        dot: 'bg-violet-500',
        badge: 'bg-violet-50 text-violet-700 border-violet-200',
    },
    activation: {
        label: 'Aktivasi Client',
        chip: 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100',
        dot: 'bg-emerald-500',
        badge: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    },
    end_user_install: {
        label: 'Pemasangan End User',
        chip: 'bg-sky-50 text-sky-700 border-sky-200 hover:bg-sky-100',
        dot: 'bg-sky-500',
        badge: 'bg-sky-50 text-sky-700 border-sky-200',
    },
    metro_reminder: {
        label: 'Reminder Metro',
        chip: 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100',
        dot: 'bg-amber-500',
        badge: 'bg-amber-50 text-amber-800 border-amber-200',
    },
};

const MONTH_NAMES = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
const DAY_HEADERS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

const pad = (n: number) => String(n).padStart(2, '0');

export default function Calendar({ month, events, counts, sources }: Props) {
    const [activeFilter, setActiveFilter] = useState<'all' | EventSource>('all');
    const [selectedEvent, setSelectedEvent] = useState<CalendarEvent | null>(null);

    const [year, monthIdx] = useMemo(() => {
        const [y, m] = month.split('-').map(Number);
        return [y || new Date().getFullYear(), (m || 1) - 1];
    }, [month]);

    const todayStr = useMemo(() => {
        const now = new Date();
        return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
    }, []);

    const goMonth = (delta: number) => {
        const next = new Date(year, monthIdx + delta, 1);
        router.get(
            '/calendar',
            { month: `${next.getFullYear()}-${pad(next.getMonth() + 1)}` },
            { preserveScroll: true }
        );
    };

    const goToday = () => {
        const now = new Date();
        router.get('/calendar', { month: `${now.getFullYear()}-${pad(now.getMonth() + 1)}` }, { preserveScroll: true });
    };

    const filteredEvents = useMemo(
        () => (activeFilter === 'all' ? events : events.filter((e) => e.source === activeFilter)),
        [events, activeFilter]
    );

    const eventsByDate = useMemo(() => {
        const map: Record<string, CalendarEvent[]> = {};
        for (const ev of filteredEvents) {
            (map[ev.date] ??= []).push(ev);
        }
        return map;
    }, [filteredEvents]);

    const cells = useMemo(() => {
        const firstDay = new Date(year, monthIdx, 1);
        const startOffset = (firstDay.getDay() + 6) % 7;
        const daysInMonth = new Date(year, monthIdx + 1, 0).getDate();
        const prevMonthDays = new Date(year, monthIdx, 0).getDate();

        const result: Array<{ date: string; day: number; outside: boolean }> = [];
        for (let i = startOffset - 1; i >= 0; i--) {
            const d = new Date(year, monthIdx - 1, prevMonthDays - i);
            result.push({
                date: `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`,
                day: d.getDate(),
                outside: true,
            });
        }
        for (let day = 1; day <= daysInMonth; day++) {
            result.push({
                date: `${year}-${pad(monthIdx + 1)}-${pad(day)}`,
                day,
                outside: false,
            });
        }
        const remaining = (7 - (result.length % 7)) % 7;
        for (let day = 1; day <= remaining; day++) {
            const d = new Date(year, monthIdx + 1, day);
            result.push({
                date: `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`,
                day,
                outside: true,
            });
        }
        return result;
    }, [year, monthIdx]);

    return (
        <AppLayout title="Kalender Operasional">
            <Head title="Kalender Operasional" />

            <div className="space-y-4">
                {/* Header Card */}
                <div className="arcade-card p-5 space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="flex items-center gap-3">
                            <div className="h-10 w-10 rounded-xl bg-[#2142e7]/10 text-[#2142e7] flex items-center justify-center">
                                <CalendarIcon className="h-5 w-5" />
                            </div>
                            <div>
                                <h2 className="text-[16px] font-bold text-[#111827]">
                                    {MONTH_NAMES[monthIdx]} {year}
                                </h2>
                                <p className="text-xs text-[#70747d]">
                                    Agenda terpadu kunjungan DC, perusahaan, aktivasi, pemasangan, dan reminder Metro.
                                </p>
                            </div>
                        </div>

                        <div className="flex items-center gap-1.5">
                            <button
                                type="button"
                                onClick={() => goMonth(-1)}
                                title="Bulan sebelumnya"
                                className="arcade-btn-ghost h-9 w-9 p-0 inline-flex items-center justify-center"
                            >
                                <ChevronLeft className="h-4 w-4" />
                            </button>
                            <button
                                type="button"
                                onClick={goToday}
                                className="arcade-btn-ghost h-9 px-3.5 text-xs"
                            >
                                Bulan Ini
                            </button>
                            <button
                                type="button"
                                onClick={() => goMonth(1)}
                                title="Bulan berikutnya"
                                className="arcade-btn-ghost h-9 w-9 p-0 inline-flex items-center justify-center"
                            >
                                <ChevronRight className="h-4 w-4" />
                            </button>
                        </div>
                    </div>

                    {/* Filter Pills */}
                    <div className="flex flex-wrap items-center gap-1.5">
                        <button
                            type="button"
                            onClick={() => setActiveFilter('all')}
                            className={`h-8 rounded-full px-3 text-[11px] font-semibold border transition-colors ${
                                activeFilter === 'all'
                                    ? 'bg-[#111827] text-white border-[#111827]'
                                    : 'bg-white text-[#4b5563] border-[#e5e7eb] hover:bg-[#f9fafb]'
                            }`}
                        >
                            Semua ({events.length})
                        </button>
                        {sources.map((src) => (
                            <button
                                key={src}
                                type="button"
                                onClick={() => setActiveFilter(activeFilter === src ? 'all' : src)}
                                className={`h-8 rounded-full px-3 text-[11px] font-semibold border inline-flex items-center gap-1.5 transition-colors ${
                                    activeFilter === src
                                        ? 'ring-2 ring-[#2142e7]/20 ' + SOURCE_META[src].badge
                                        : 'bg-white text-[#4b5563] border-[#e5e7eb] hover:bg-[#f9fafb]'
                                }`}
                            >
                                <span className={`h-2 w-2 rounded-full ${SOURCE_META[src].dot}`} />
                                {SOURCE_META[src].label} ({counts[src] ?? 0})
                            </button>
                        ))}
                    </div>
                </div>

                {/* Calendar Grid */}
                <div className="arcade-card overflow-hidden">
                    <div className="grid grid-cols-7 bg-[#f9fafb] border-b border-[#e5e7eb]">
                        {DAY_HEADERS.map((d) => (
                            <div key={d} className="px-2 py-2.5 text-center text-[11px] font-semibold text-[#4b5563]">
                                {d}
                            </div>
                        ))}
                    </div>
                    <div className="grid grid-cols-7 divide-x divide-y divide-[#e5e7eb]">
                        {cells.map((cell) => {
                            const dayEvents = eventsByDate[cell.date] ?? [];
                            const isToday = cell.date === todayStr;
                            return (
                                <div
                                    key={cell.date}
                                    className={`min-h-[108px] p-1.5 space-y-1 ${
                                        cell.outside ? 'bg-[#f9fafb]/70 text-[#9ca3af]' : 'bg-white'
                                    }`}
                                >
                                    <div className="flex items-center justify-end">
                                        <span
                                            className={`inline-flex h-6 min-w-6 items-center justify-center rounded-full px-1.5 text-[11px] font-semibold ${
                                                isToday ? 'bg-[#2142e7] text-white' : cell.outside ? 'text-[#9ca3af]' : 'text-[#374151]'
                                            }`}
                                        >
                                            {cell.day}
                                        </span>
                                    </div>
                                    <div className="space-y-1">
                                        {dayEvents.slice(0, 3).map((ev) => (
                                            <button
                                                key={ev.id}
                                                type="button"
                                                onClick={() => setSelectedEvent(ev)}
                                                className={`w-full rounded-[6px] border px-1.5 py-0.5 text-left text-[10px] font-medium truncate block transition-colors ${SOURCE_META[ev.source].chip}`}
                                                title={ev.title}
                                            >
                                                {ev.time ? `${ev.time} ` : ''}
                                                {ev.title}
                                            </button>
                                        ))}
                                        {dayEvents.length > 3 && (
                                            <button
                                                type="button"
                                                onClick={() => setSelectedEvent(dayEvents[3])}
                                                className="w-full px-1 text-left text-[10px] font-semibold text-[#70747d] hover:text-[#2142e7]"
                                            >
                                                +{dayEvents.length - 3} lainnya
                                            </button>
                                        )}
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </div>

                {/* Agenda List */}
                <div className="arcade-card overflow-hidden">
                    <div className="px-5 py-3.5 border-b border-[#e5e7eb] flex items-center justify-between">
                        <h3 className="text-[13px] font-semibold text-[#111827]">
                            Agenda {MONTH_NAMES[monthIdx]} {year} ({filteredEvents.length})
                        </h3>
                    </div>
                    {filteredEvents.length === 0 ? (
                        <p className="px-5 py-10 text-center text-xs text-[#70747d]">
                            Tidak ada jadwal pada bulan ini.
                        </p>
                    ) : (
                        <div className="divide-y divide-[#e5e7eb]">
                            {filteredEvents.map((ev) => (
                                <button
                                    key={ev.id}
                                    type="button"
                                    onClick={() => setSelectedEvent(ev)}
                                    className="w-full px-5 py-3 text-left hover:bg-[#f9fafb] transition-colors flex flex-wrap items-center justify-between gap-2"
                                >
                                    <div className="flex items-center gap-3 min-w-0">
                                        <span className={`h-2.5 w-2.5 rounded-full shrink-0 ${SOURCE_META[ev.source].dot}`} />
                                        <div className="min-w-0">
                                            <div className="text-xs font-semibold text-[#111827] truncate">{ev.title}</div>
                                            <div className="text-[11px] text-[#70747d] truncate">
                                                {SOURCE_META[ev.source].label}
                                                {ev.subtitle ? ` · ${ev.subtitle}` : ''}
                                            </div>
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-2 text-[11px] text-[#4b5563] font-mono shrink-0">
                                        <Clock className="h-3.5 w-3.5 text-[#70747d]" />
                                        <span>{ev.date}{ev.time ? ` ${ev.time}` : ''}</span>
                                    </div>
                                </button>
                            ))}
                        </div>
                    )}
                </div>
            </div>

            {/* Event Detail Modal */}
            <Modal
                open={Boolean(selectedEvent)}
                onClose={() => setSelectedEvent(null)}
                title={selectedEvent?.title ?? 'Detail Agenda'}
                subtitle={selectedEvent ? SOURCE_META[selectedEvent.source].label : ''}
                headerBadge={
                    selectedEvent?.status ? (
                        <span className="rounded-full border border-[#e5e7eb] bg-[#f3f4f6] px-2.5 py-0.5 text-[10px] font-semibold text-[#374151] capitalize">
                            {selectedEvent.status}
                        </span>
                    ) : undefined
                }
                maxWidth="md"
                footer={
                    selectedEvent && (
                        <div className="flex items-center justify-end gap-2">
                            <Link
                                href={selectedEvent.url}
                                className="arcade-btn-primary h-9 px-4 text-xs inline-flex items-center gap-1.5"
                            >
                                Buka Modul <ArrowRight className="h-3.5 w-3.5" />
                            </Link>
                            <button
                                type="button"
                                onClick={() => setSelectedEvent(null)}
                                className="arcade-btn-ghost h-9 px-4 text-xs"
                            >
                                Tutup
                            </button>
                        </div>
                    )
                }
            >
                {selectedEvent && (
                    <dl className="divide-y divide-[#e5e7eb] text-xs rounded-[12px] border border-[#e5e7eb] overflow-hidden">
                        <div className="grid grid-cols-3 px-4 py-2.5">
                            <dt className="text-[#70747d]">Tanggal</dt>
                            <dd className="col-span-2 font-mono text-[#111827]">
                                {selectedEvent.date}{selectedEvent.time ? ` · ${selectedEvent.time} WIB` : ''}
                            </dd>
                        </div>
                        {selectedEvent.subtitle && (
                            <div className="grid grid-cols-3 px-4 py-2.5">
                                <dt className="text-[#70747d]">Ringkasan</dt>
                                <dd className="col-span-2 text-[#111827]">{selectedEvent.subtitle}</dd>
                            </div>
                        )}
                        {selectedEvent.detail && (
                            <div className="grid grid-cols-3 px-4 py-2.5">
                                <dt className="text-[#70747d]">Keterangan</dt>
                                <dd className="col-span-2 text-[#4b5563] whitespace-pre-wrap">{selectedEvent.detail}</dd>
                            </div>
                        )}
                    </dl>
                )}
            </Modal>
        </AppLayout>
    );
}
