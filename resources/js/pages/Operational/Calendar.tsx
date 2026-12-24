import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowRight,
    BellRing,
    Calendar as CalendarIcon,
    ChevronLeft,
    ChevronRight,
    Clock,
    Pencil,
    Plus,
    Send,
    Trash2,
    X,
} from '@/components/icons';
import { confirmAction } from '@/components/ConfirmDialog';
import { useMemo, useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import DatePicker from '@/components/DatePicker';
import Modal from '@/components/Modal';
import Select from '@/components/Select';

type EventSource = 'manual' | 'dc_visit' | 'company_visit' | 'activation' | 'end_user_install' | 'metro_reminder';

interface PresetContact {
    label: string;
    phone: string;
    display: string;
}

interface CalendarEvent {
    id: string;
    raw_id?: number;
    source: EventSource;
    title: string;
    category?: string;
    date: string;
    time: string | null;
    status: string | null;
    subtitle: string | null;
    detail: string | null;
    send_wa_reminder?: boolean;
    wa_recipients?: string[];
    reminder_sent_at?: string | null;
    url: string | null;
    editable?: boolean;
}

interface Props {
    month: string;
    events: CalendarEvent[];
    counts: Partial<Record<EventSource, number>>;
    sources: EventSource[];
    categories: string[];
    presetContacts: PresetContact[];
}

const SOURCE_META: Record<
    EventSource,
    { label: string; chip: string; dot: string; badge: string }
> = {
    manual: {
        label: 'Event Manual',
        chip: 'bg-teal-50 text-teal-800 border-teal-200 hover:bg-teal-100',
        dot: 'bg-teal-500',
        badge: 'bg-teal-50 text-teal-800 border-teal-200',
    },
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

const CATEGORY_META: Record<
    string,
    { chip: string; dot: string; badge: string }
> = {
    Umum: {
        chip: 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100',
        dot: 'bg-slate-500',
        badge: 'bg-slate-50 text-slate-700 border-slate-200',
    },
    Aktivasi: {
        chip: 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100',
        dot: 'bg-emerald-500',
        badge: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    },
    Upgrade: {
        chip: 'bg-blue-50 text-blue-700 border-blue-200 hover:bg-blue-100',
        dot: 'bg-blue-500',
        badge: 'bg-blue-50 text-blue-700 border-blue-200',
    },
    Downgrade: {
        chip: 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100',
        dot: 'bg-amber-500',
        badge: 'bg-amber-50 text-amber-800 border-amber-200',
    },
    'Off Layanan': {
        chip: 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100',
        dot: 'bg-rose-500',
        badge: 'bg-rose-50 text-rose-700 border-rose-200',
    },
    Maintenance: {
        chip: 'bg-orange-50 text-orange-700 border-orange-200 hover:bg-orange-100',
        dot: 'bg-orange-500',
        badge: 'bg-orange-50 text-orange-700 border-orange-200',
    },
    Meeting: {
        chip: 'bg-violet-50 text-violet-700 border-violet-200 hover:bg-violet-100',
        dot: 'bg-violet-500',
        badge: 'bg-violet-50 text-violet-700 border-violet-200',
    },
    Instalasi: {
        chip: 'bg-cyan-50 text-cyan-800 border-cyan-200 hover:bg-cyan-100',
        dot: 'bg-cyan-500',
        badge: 'bg-cyan-50 text-cyan-800 border-cyan-200',
    },
    Lainnya: {
        chip: 'bg-fuchsia-50 text-fuchsia-700 border-fuchsia-200 hover:bg-fuchsia-100',
        dot: 'bg-fuchsia-500',
        badge: 'bg-fuchsia-50 text-fuchsia-700 border-fuchsia-200',
    },
};

function getEventVisual(ev: CalendarEvent): { chip: string; dot: string; badge: string } {
    if (ev.source === 'manual' && ev.category && CATEGORY_META[ev.category]) {
        return CATEGORY_META[ev.category];
    }
    return SOURCE_META[ev.source];
}

const MONTH_NAMES = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
const DAY_HEADERS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

const pad = (n: number) => String(n).padStart(2, '0');

const HOUR_OPTIONS = Array.from({ length: 24 }, (_, i) => {
    const val = pad(i);
    return { value: val, label: val };
});

const MINUTE_OPTIONS = Array.from({ length: 60 }, (_, i) => {
    const val = pad(i);
    return { value: val, label: val };
});

function normalizePhone(raw: string): string {
    let digits = raw.replace(/\D+/g, '');
    if (!digits) return '';
    if (digits.startsWith('0')) {
        digits = `62${digits.slice(1)}`;
    }
    return digits;
}

export default function Calendar({ month, events, counts, sources, categories, presetContacts }: Props) {
    const [activeFilter, setActiveFilter] = useState<'all' | EventSource>('all');
    const [selectedEvent, setSelectedEvent] = useState<CalendarEvent | null>(null);
    const [formOpen, setFormOpen] = useState(false);
    const [editingId, setEditingId] = useState<number | null>(null);
    const [manualPhone, setManualPhone] = useState('');
    const [testingWa, setTestingWa] = useState(false);

    const form = useForm({
        title: '',
        category: categories[0] ?? 'Umum',
        event_date: '',
        event_time: '',
        description: '',
        send_wa_reminder: false,
        wa_recipients: [] as string[],
    });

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

    const openCreateForDate = (dateStr: string) => {
        setEditingId(null);
        setManualPhone('');
        form.setData({
            title: '',
            category: categories[0] ?? 'Umum',
            event_date: dateStr,
            event_time: '',
            description: '',
            send_wa_reminder: false,
            wa_recipients: [],
        });
        form.clearErrors();
        setFormOpen(true);
    };

    const openEdit = (ev: CalendarEvent) => {
        if (!ev.raw_id) return;
        setSelectedEvent(null);
        setEditingId(ev.raw_id);
        setManualPhone('');
        form.setData({
            title: ev.title,
            category: ev.category || categories[0] || 'Umum',
            event_date: ev.date,
            event_time: ev.time || '',
            description: ev.detail || '',
            send_wa_reminder: Boolean(ev.send_wa_reminder),
            wa_recipients: ev.wa_recipients ?? [],
        });
        form.clearErrors();
        setFormOpen(true);
    };

    const toggleRecipient = (phone: string) => {
        const exists = form.data.wa_recipients.includes(phone);
        form.setData(
            'wa_recipients',
            exists
                ? form.data.wa_recipients.filter((p) => p !== phone)
                : [...form.data.wa_recipients, phone]
        );
    };

    const addManualRecipient = () => {
        const normalized = normalizePhone(manualPhone);
        if (!normalized) return;
        if (!form.data.wa_recipients.includes(normalized)) {
            form.setData('wa_recipients', [...form.data.wa_recipients, normalized]);
        }
        setManualPhone('');
    };

    const formatRecipientLabel = (phone: string): string => {
        const preset = presetContacts.find((c) => c.phone === phone);
        return preset ? `${preset.label} (${preset.display})` : `+${phone}`;
    };

    const submitForm = (e: FormEvent) => {
        e.preventDefault();
        if (editingId) {
            form.put(`/calendar/events/${editingId}`, {
                preserveScroll: true,
                onSuccess: () => setFormOpen(false),
            });
        } else {
            form.post('/calendar/events', {
                preserveScroll: true,
                onSuccess: () => setFormOpen(false),
            });
        }
    };

    const handleDelete = async (ev: CalendarEvent) => {
        if (!ev.raw_id) return;
        if (!(await confirmAction(`Hapus event "${ev.title}"?`))) return;
        router.delete(`/calendar/events/${ev.raw_id}`, {
            preserveScroll: true,
            onSuccess: () => setSelectedEvent(null),
        });
    };

    const handleTestWa = (ev: CalendarEvent) => {
        if (!ev.raw_id || testingWa) return;
        setTestingWa(true);
        router.post(
            `/calendar/events/${ev.raw_id}/test-wa`,
            {},
            {
                preserveScroll: true,
                onFinish: () => setTestingWa(false),
            }
        );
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
                <div className="arcade-card p-4 sm:p-5 space-y-4">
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
                                    Klik tanggal mana saja untuk menambah event manual, atau pantau agenda otomatis lintas modul.
                                </p>
                            </div>
                        </div>

                        <div className="flex flex-wrap items-center gap-1.5">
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
                            <button
                                type="button"
                                onClick={() => openCreateForDate(todayStr)}
                                className="arcade-btn-primary h-9 px-3.5 text-xs inline-flex items-center gap-1.5 ml-1"
                            >
                                <Plus className="h-4 w-4" />
                                Tambah Event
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
                    <div className="overflow-x-auto no-scrollbar">
                        <div className="min-w-[640px]">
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
                                    onClick={() => openCreateForDate(cell.date)}
                                    title={`Klik untuk tambah event pada ${cell.date}`}
                                    className={`group min-h-[108px] p-1.5 space-y-1 cursor-pointer transition-colors ${
                                        cell.outside
                                            ? 'bg-[#f9fafb]/70 text-[#9ca3af] hover:bg-[#f3f4f6]'
                                            : 'bg-white hover:bg-[#f9fafb]'
                                    }`}
                                >
                                    <div className="flex items-center justify-between">
                                        <span className="opacity-0 group-hover:opacity-100 transition-opacity inline-flex h-5 w-5 items-center justify-center rounded-md text-[#2142e7] bg-[#2142e7]/10">
                                            <Plus className="h-3 w-3" />
                                        </span>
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
                                                onClick={(e) => {
                                                    e.stopPropagation();
                                                    setSelectedEvent(ev);
                                                }}
                                                className={`w-full rounded-[6px] border px-1.5 py-0.5 text-left text-[10px] font-medium truncate block transition-colors ${getEventVisual(ev).chip}`}
                                                title={ev.category ? `[${ev.category}] ${ev.title}` : ev.title}
                                            >
                                                {ev.time ? `${ev.time} ` : ''}
                                                {ev.title}
                                            </button>
                                        ))}
                                        {dayEvents.length > 3 && (
                                            <button
                                                type="button"
                                                onClick={(e) => {
                                                    e.stopPropagation();
                                                    setSelectedEvent(dayEvents[3]);
                                                }}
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
                            Tidak ada jadwal pada bulan ini. Klik tanggal di kalender untuk menambah event.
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
                                        <span className={`h-2.5 w-2.5 rounded-full shrink-0 ${getEventVisual(ev).dot}`} />
                                        <div className="min-w-0">
                                            <div className="text-xs font-semibold text-[#111827] truncate">{ev.title}</div>
                                            <div className="text-[11px] text-[#70747d] truncate">
                                                {ev.source === 'manual' && ev.category ? ev.category : SOURCE_META[ev.source].label}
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

            {/* Create / Edit Manual Event Modal */}
            <Modal
                open={formOpen}
                onClose={() => setFormOpen(false)}
                title={editingId ? 'Edit Event Kalender' : 'Tambah Event Kalender'}
                subtitle="Tambahkan jadwal maintenance, meeting, instalasi, atau catatan tim."
                maxWidth="md"
                footer={
                    <div className="flex items-center justify-end gap-2">
                        <button
                            type="button"
                            onClick={() => setFormOpen(false)}
                            className="arcade-btn-ghost h-9 px-4 text-xs"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            form="calendar-event-form"
                            disabled={form.processing}
                            className="arcade-btn-primary h-9 px-4 text-xs"
                        >
                            {form.processing ? 'Menyimpan...' : editingId ? 'Simpan Perubahan' : 'Simpan Event'}
                        </button>
                    </div>
                }
            >
                <form id="calendar-event-form" onSubmit={submitForm} className="space-y-3.5 text-xs">
                    <div>
                        <label className="block font-medium text-[#374151] mb-1">Judul Event *</label>
                        <input
                            type="text"
                            required
                            value={form.data.title}
                            onChange={(e) => form.setData('title', e.target.value)}
                            placeholder="cth. Maintenance Core Router Solo"
                            className="h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                        />
                        {form.errors.title && <p className="mt-1 text-[11px] text-rose-600">{form.errors.title}</p>}
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label className="block font-medium text-[#374151] mb-1">Tanggal *</label>
                            <DatePicker
                                required
                                value={form.data.event_date}
                                onChange={(v) => form.setData('event_date', v)}
                            />
                            {form.errors.event_date && (
                                <p className="mt-1 text-[11px] text-rose-600">{form.errors.event_date}</p>
                            )}
                        </div>
                        <div>
                            <div className="flex items-center justify-between mb-1">
                                <label className="block font-medium text-[#374151]">Jam (WIB, Opsional)</label>
                                {form.data.event_time && (
                                    <button
                                        type="button"
                                        onClick={() => form.setData('event_time', '')}
                                        className="text-[10px] font-medium text-[#70747d] hover:text-rose-600"
                                    >
                                        Hapus jam
                                    </button>
                                )}
                            </div>
                            {(() => {
                                const [hh, mm] = form.data.event_time ? form.data.event_time.split(':') : ['', ''];
                                const setTimePart = (part: 'hour' | 'minute', value: string) => {
                                    const nextHour = part === 'hour' ? value : (hh || '00');
                                    const nextMin = part === 'minute' ? value : (mm || '00');
                                    form.setData('event_time', `${nextHour}:${nextMin}`);
                                };
                                return (
                                    <div className="grid grid-cols-[1fr_auto_1fr] items-center gap-1.5">
                                        <Select
                                            searchable={false}
                                            matchWidth
                                            hideScrollbar
                                            textAlign="center"
                                            placeholder="Jam"
                                            value={hh || ''}
                                            onChange={(v) => setTimePart('hour', v)}
                                            options={HOUR_OPTIONS}
                                        />
                                        <span className="font-mono font-semibold text-[#70747d]">:</span>
                                        <Select
                                            searchable={false}
                                            matchWidth
                                            hideScrollbar
                                            textAlign="center"
                                            placeholder="Mnt"
                                            value={mm || ''}
                                            onChange={(v) => setTimePart('minute', v)}
                                            options={MINUTE_OPTIONS}
                                        />
                                    </div>
                                );
                            })()}
                            {form.errors.event_time && (
                                <p className="mt-1 text-[11px] text-rose-600">{form.errors.event_time}</p>
                            )}
                        </div>
                    </div>

                    <div>
                        <label className="block font-medium text-[#374151] mb-1">Kategori *</label>
                        <Select
                            searchable={false}
                            value={form.data.category}
                            onChange={(v) => form.setData('category', v)}
                            options={categories.map((c) => ({ value: c, label: c }))}
                        />
                    </div>

                    <div>
                        <label className="block font-medium text-[#374151] mb-1">Keterangan</label>
                        <textarea
                            rows={3}
                            value={form.data.description}
                            onChange={(e) => form.setData('description', e.target.value)}
                            placeholder="Detail lokasi, PIC, atau catatan tambahan..."
                            className="w-full rounded-[12px] border border-[#e5e7eb] bg-white p-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                        />
                    </div>

                    {/* WhatsApp Reminder (5 minutes before) */}
                    <div className="rounded-[12px] border border-[#e5e7eb] bg-[#f9fafb]/80 p-3.5 space-y-3">
                        <label className="flex items-center justify-between gap-3 cursor-pointer select-none">
                            <span className="inline-flex items-center gap-2 font-semibold text-[#111827]">
                                <BellRing className="h-4 w-4 text-[#2142e7]" />
                                Kirim Reminder WA (5 menit sebelum jam event)
                            </span>
                            <input
                                type="checkbox"
                                checked={form.data.send_wa_reminder}
                                onChange={(e) => form.setData('send_wa_reminder', e.target.checked)}
                                className="h-4 w-4 rounded border-[#d1d5db] text-[#2142e7]"
                            />
                        </label>

                        {form.data.send_wa_reminder && (
                            <div className="space-y-3 pt-2 border-t border-[#e5e7eb]">
                                {!form.data.event_time && (
                                    <p className="text-[11px] text-amber-700 bg-amber-50 border border-amber-200 rounded-[8px] px-2.5 py-1.5">
                                        Isi kolom <strong>Jam (WIB)</strong> di atas agar reminder bisa dikirim 5 menit sebelumnya.
                                    </p>
                                )}

                                <div className="space-y-1.5">
                                    <span className="block text-[11px] font-medium text-[#4b5563]">Pilih Kontak Cepat</span>
                                    <div className="flex flex-wrap gap-1.5">
                                        {presetContacts.map((contact) => {
                                            const active = form.data.wa_recipients.includes(contact.phone);
                                            return (
                                                <button
                                                    key={contact.phone}
                                                    type="button"
                                                    onClick={() => toggleRecipient(contact.phone)}
                                                    className={`rounded-full border px-2.5 py-1 text-[11px] font-semibold transition-colors ${
                                                        active
                                                            ? 'border-[#2142e7] bg-[#2142e7] text-white'
                                                            : 'border-[#e5e7eb] bg-white text-[#374151] hover:bg-[#f3f4f6]'
                                                    }`}
                                                    title={contact.display}
                                                >
                                                    {contact.label}
                                                </button>
                                            );
                                        })}
                                    </div>
                                </div>

                                <div className="space-y-1.5">
                                    <span className="block text-[11px] font-medium text-[#4b5563]">Tambah Nomor Manual</span>
                                    <div className="flex items-center gap-2">
                                        <input
                                            type="text"
                                            inputMode="tel"
                                            value={manualPhone}
                                            onChange={(e) => setManualPhone(e.target.value)}
                                            onKeyDown={(e) => {
                                                if (e.key === 'Enter') {
                                                    e.preventDefault();
                                                    addManualRecipient();
                                                }
                                            }}
                                            placeholder="cth. 08123456789 atau +62812..."
                                            className="h-9 flex-1 rounded-[10px] border border-[#e5e7eb] bg-white px-3 font-mono text-xs text-[#111827] outline-none focus:border-[#2142e7]"
                                        />
                                        <button
                                            type="button"
                                            onClick={addManualRecipient}
                                            className="arcade-btn-dark h-9 px-3 rounded-[10px] text-xs shrink-0"
                                        >
                                            Tambah
                                        </button>
                                    </div>
                                </div>

                                {form.data.wa_recipients.length > 0 && (
                                    <div className="flex flex-wrap gap-1.5">
                                        {form.data.wa_recipients.map((phone) => (
                                            <span
                                                key={phone}
                                                className="inline-flex items-center gap-1 rounded-full bg-white border border-[#e5e7eb] px-2.5 py-0.5 text-[10px] font-medium text-[#374151]"
                                            >
                                                {formatRecipientLabel(phone)}
                                                <button
                                                    type="button"
                                                    onClick={() => toggleRecipient(phone)}
                                                    className="text-[#70747d] hover:text-rose-600"
                                                    title="Hapus penerima"
                                                >
                                                    <X className="h-3 w-3" />
                                                </button>
                                            </span>
                                        ))}
                                    </div>
                                )}

                                {form.errors.wa_recipients && (
                                    <p className="text-[11px] text-rose-600">{form.errors.wa_recipients}</p>
                                )}
                            </div>
                        )}
                    </div>
                </form>
            </Modal>

            {/* Event Detail Modal */}
            <Modal
                open={Boolean(selectedEvent)}
                onClose={() => setSelectedEvent(null)}
                title={selectedEvent?.title ?? 'Detail Agenda'}
                subtitle={selectedEvent ? SOURCE_META[selectedEvent.source].label : ''}
                headerBadge={
                    selectedEvent?.status ? (
                        <span className={`rounded-full border px-2.5 py-0.5 text-[10px] font-semibold capitalize ${getEventVisual(selectedEvent).badge}`}>
                            {selectedEvent.status}
                        </span>
                    ) : undefined
                }
                maxWidth="md"
                footer={
                    selectedEvent && (
                        <div className="flex flex-wrap items-center justify-between gap-2 w-full">
                            <div>
                                {selectedEvent.editable && (
                                    <button
                                        type="button"
                                        onClick={() => handleDelete(selectedEvent)}
                                        className="h-9 px-3 rounded-[10px] border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-semibold inline-flex items-center gap-1.5"
                                    >
                                        <Trash2 className="h-3.5 w-3.5" /> Hapus
                                    </button>
                                )}
                            </div>
                            <div className="flex flex-wrap items-center gap-2">
                                {selectedEvent.editable && (selectedEvent.wa_recipients?.length ?? 0) > 0 && (
                                    <button
                                        type="button"
                                        disabled={testingWa}
                                        onClick={() => handleTestWa(selectedEvent)}
                                        className="h-9 px-3.5 rounded-[10px] border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold inline-flex items-center gap-1.5 disabled:opacity-60"
                                    >
                                        <Send className="h-3.5 w-3.5" />
                                        {testingWa ? 'Mengirim...' : 'Test Kirim WA'}
                                    </button>
                                )}
                                {selectedEvent.editable ? (
                                    <button
                                        type="button"
                                        onClick={() => openEdit(selectedEvent)}
                                        className="arcade-btn-primary h-9 px-4 text-xs inline-flex items-center gap-1.5"
                                    >
                                        <Pencil className="h-3.5 w-3.5" /> Edit
                                    </button>
                                ) : selectedEvent.url ? (
                                    <Link
                                        href={selectedEvent.url}
                                        className="arcade-btn-primary h-9 px-4 text-xs inline-flex items-center gap-1.5"
                                    >
                                        Buka Modul <ArrowRight className="h-3.5 w-3.5" />
                                    </Link>
                                ) : null}
                                <button
                                    type="button"
                                    onClick={() => setSelectedEvent(null)}
                                    className="arcade-btn-ghost h-9 px-4 text-xs"
                                >
                                    Tutup
                                </button>
                            </div>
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
                        {selectedEvent.send_wa_reminder && (
                            <div className="grid grid-cols-3 px-4 py-2.5">
                                <dt className="text-[#70747d]">Reminder WA</dt>
                                <dd className="col-span-2 space-y-1 text-[#111827]">
                                    <div className="font-medium">
                                        {selectedEvent.reminder_sent_at
                                            ? `Terkirim (${selectedEvent.reminder_sent_at})`
                                            : 'Aktif (5 menit sebelum jam event)'}
                                    </div>
                                    <div className="flex flex-wrap gap-1">
                                        {(selectedEvent.wa_recipients ?? []).map((phone) => (
                                            <span
                                                key={phone}
                                                className="rounded-full bg-[#f3f4f6] px-2 py-0.5 text-[10px] text-[#374151]"
                                            >
                                                {formatRecipientLabel(phone)}
                                            </span>
                                        ))}
                                    </div>
                                </dd>
                            </div>
                        )}
                    </dl>
                )}
            </Modal>
        </AppLayout>
    );
}
