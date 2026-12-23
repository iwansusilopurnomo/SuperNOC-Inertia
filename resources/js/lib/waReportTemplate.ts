export interface ResellerWaReportInput {
    nama_pelanggan: string;
    nomor_ticket?: string | null;
    issue_category?: string | null;
    issue_description?: string | null;
    nama_metro?: string | null;
    site_metro?: string | null;
    time_start?: string | null;
    time_resolved?: string | null;
    duration?: number | null;
    analysis?: string[] | string | null;
    action_repair?: string | null;
    nama_noc?: string[] | string | null;
    status_report: 'Open' | 'Closed' | string;
}

export interface EndUserWaReportInput {
    nama_enduser: string;
    nama_pop?: string | null;
    nama_daerah?: string | null;
    kendala_enduser?: string | null;
    media_enduser?: string | null;
    detail_kendala?: string | null;
    time_start?: string | null;
    time_resolved?: string | null;
    duration?: number | null;
    analisa_kendala?: string | null;
    detail_perbaikan?: string | null;
    nama_noc?: string[] | string | null;
    status_kendala: 'Open' | 'Closed' | string;
}

function joinValues(value: string[] | string | null | undefined): string {
    if (Array.isArray(value)) {
        const cleaned = value.map((v) => String(v ?? '').trim()).filter(Boolean);
        return cleaned.length > 0 ? cleaned.join(', ') : '-';
    }
    const text = String(value ?? '').trim();
    return text !== '' ? text : '-';
}

function formatDateTime(value: string | null | undefined): string {
    if (!value) return '-';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return value;
    return (
        date.toLocaleString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        }) + ' WIB'
    );
}

function formatDuration(minutes: number | null | undefined): string {
    if (minutes === null || minutes === undefined || Number.isNaN(minutes)) return '-';
    if (minutes < 60) return `${minutes} menit`;
    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;
    if (hours < 24) return rest > 0 ? `${hours} jam ${rest} menit` : `${hours} jam`;
    const days = Math.floor(hours / 24);
    const restHours = hours % 24;
    return restHours > 0 ? `${days} hari ${restHours} jam` : `${days} hari`;
}

export function formatResellerWaReport(log: ResellerWaReportInput): string {
    const isClosed = String(log.status_report).toLowerCase() === 'closed';
    const header = isClosed ? '*LAPORAN PENYELESAIAN (RFO)*' : '*UPDATE KENDALA*';
    const metroLine = [log.nama_metro, log.site_metro].filter((v) => v && v.trim() !== '').join(' · ');

    const lines = [
        header,
        '────────────────────',
        `Pelanggan : ${log.nama_pelanggan || '-'}`,
        ...(log.nomor_ticket ? [`No. Tiket : ${log.nomor_ticket}`] : []),
        `Kategori  : ${log.issue_category || '-'}`,
        ...(metroLine ? [`Metro/Site: ${metroLine}`] : []),
        `Status    : ${log.status_report || '-'}`,
        '',
        `Kendala   : ${joinValues(log.issue_description)}`,
        `Mulai     : ${formatDateTime(log.time_start)}`,
        ...(log.time_resolved ? [`Selesai   : ${formatDateTime(log.time_resolved)}`] : []),
        `Durasi    : ${formatDuration(log.duration)}`,
        '',
        `Analisa   : ${joinValues(log.analysis)}`,
        `Tindakan  : ${joinValues(log.action_repair)}`,
        `PIC NOC   : ${joinValues(log.nama_noc)}`,
    ];

    return lines.join('\n');
}

export function formatEndUserWaReport(log: EndUserWaReportInput): string {
    const isClosed = String(log.status_kendala).toLowerCase() === 'closed';
    const header = isClosed ? '*LAPORAN PENYELESAIAN END USER*' : '*UPDATE KENDALA END USER*';
    const popLine = [log.nama_pop, log.nama_daerah].filter((v) => v && v.trim() !== '').join(' · ');

    const lines = [
        header,
        '────────────────────',
        `End User  : ${log.nama_enduser || '-'}`,
        ...(popLine ? [`POP/Area  : ${popLine}`] : []),
        `Kendala   : ${log.kendala_enduser || '-'}`,
        ...(log.media_enduser ? [`Media     : ${log.media_enduser}`] : []),
        `Status    : ${log.status_kendala || '-'}`,
        '',
        `Detail    : ${joinValues(log.detail_kendala)}`,
        `Mulai     : ${formatDateTime(log.time_start)}`,
        ...(log.time_resolved ? [`Selesai   : ${formatDateTime(log.time_resolved)}`] : []),
        `Durasi    : ${formatDuration(log.duration)}`,
        '',
        `Analisa   : ${joinValues(log.analisa_kendala)}`,
        `Perbaikan : ${joinValues(log.detail_perbaikan)}`,
        `PIC NOC   : ${joinValues(log.nama_noc)}`,
    ];

    return lines.join('\n');
}

export async function copyTextToClipboard(text: string): Promise<boolean> {
    if (typeof navigator !== 'undefined' && navigator.clipboard?.writeText) {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch {
            // Fall through to legacy execCommand copy (e.g. non-HTTPS LAN access).
        }
    }

    if (typeof document === 'undefined') return false;

    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.setAttribute('readonly', '');
    textarea.style.position = 'fixed';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);
    textarea.select();

    try {
        return document.execCommand('copy');
    } catch {
        return false;
    } finally {
        document.body.removeChild(textarea);
    }
}
