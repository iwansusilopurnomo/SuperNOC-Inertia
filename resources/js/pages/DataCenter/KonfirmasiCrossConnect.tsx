import { Head } from '@inertiajs/react';
import { confirmAction } from '@/components/ConfirmDialog';
import {
    AlertCircle,
    ArrowUpRight,
    Building2,
    ChevronDown,
    Cpu,
    Download,
    FileText,
    Pencil,
    RefreshCw,
    Settings,
    Upload,
    Users,
} from '@/components/icons';
import { useCallback, useEffect, useRef, useState, type ChangeEvent, type DragEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Select from '@/components/Select';

interface Props {
    pdfLibUrl: string;
}

interface FormState {
    penyedia_nama: string;
    penyedia_jabatan: string;
    penyedia_perusahaan: string;
    penyedia_alamat: string;
    penyedia_telepon: string;
    penyedia_fax: string;
    penyedia_email: string;
    penyedia_penanggung_jawab: boolean;

    pelanggan_nama: string;
    pelanggan_jabatan: string;
    pelanggan_perusahaan: string;
    pelanggan_alamat: string;
    pelanggan_telepon: string;
    pelanggan_fax: string;
    pelanggan_email: string;
    pelanggan_penanggung_jawab: boolean;

    jenis_cross_connect: string[];
    kecepatan_nilai: string;
    kecepatan_satuan: string;
    lokasi_instalasi: string[];
    mmr_switch_otb: string;
    rack_switch_otb_port: string;
    tanggal_pelaksanaan: string;
    keterangan: string;

    ttd_pelanggan_nama: string;
    ttd_pelanggan_jabatan: string;
    ttd_penyedia_nama: string;
    ttd_penyedia_jabatan: string;

    font_size: string;
    ttd_scale: string;
    offset_x: string;
    offset_y: string;
    page_number: string;
    cover_speed_unit: boolean;
}

interface SigAsset {
    bytes: Uint8Array | null;
    kind: 'png' | 'jpg' | null;
    preview: string | null;
}

const defaultFormState = (): FormState => ({
    penyedia_nama: '',
    penyedia_jabatan: '',
    penyedia_perusahaan: '',
    penyedia_alamat: '',
    penyedia_telepon: '',
    penyedia_fax: '',
    penyedia_email: '',
    penyedia_penanggung_jawab: false,

    pelanggan_nama: '',
    pelanggan_jabatan: '',
    pelanggan_perusahaan: '',
    pelanggan_alamat: '',
    pelanggan_telepon: '',
    pelanggan_fax: '',
    pelanggan_email: '',
    pelanggan_penanggung_jawab: false,

    jenis_cross_connect: [],
    kecepatan_nilai: '',
    kecepatan_satuan: 'Gbps',
    lokasi_instalasi: [],
    mmr_switch_otb: '',
    rack_switch_otb_port: '',
    tanggal_pelaksanaan: '',
    keterangan: '',

    ttd_pelanggan_nama: '',
    ttd_pelanggan_jabatan: '',
    ttd_penyedia_nama: '',
    ttd_penyedia_jabatan: '',

    font_size: '8.5',
    ttd_scale: '100',
    offset_x: '0',
    offset_y: '0',
    page_number: '1',
    cover_speed_unit: true,
});

declare global {
    interface Window {
        // eslint-disable-next-line @typescript-eslint/no-explicit-any
        PDFLib?: any;
        // eslint-disable-next-line @typescript-eslint/no-explicit-any
        __pdfLibLoadingPromise?: Promise<any>;
    }
}

const toWinAnsi = (value: unknown): string => {
    if (value === null || value === undefined) return '';
    return String(value)
        .replace(/[\u2018\u2019]/g, "'")
        .replace(/[\u201C\u201D]/g, '"')
        .replace(/[\u2013\u2014]/g, '-')
        .replace(/\u2026/g, '...')
        .replace(/[^\x20-\x7E\xA0-\xFF\n\r]/g, '');
};

const stripPhonePrefix = (value: string): string => {
    const clean = toWinAnsi(value).trim();
    if (!clean) return '';
    return clean.replace(/^\(?\+?62[-\s]?21\)?\s*/i, '');
};

const wrapTextLines = (text: string, maxChars = 54): string[] => {
    const normalized = toWinAnsi(text).replace(/\r\n/g, '\n');
    const paragraphs = normalized.split('\n');
    const lines: string[] = [];

    for (const para of paragraphs) {
        const trimmed = para.trimEnd();
        if (trimmed.length <= maxChars) {
            lines.push(trimmed);
            continue;
        }
        const words = trimmed.split(/\s+/);
        let current = '';
        for (const word of words) {
            if (!current) {
                current = word;
            } else if (current.length + 1 + word.length <= maxChars) {
                current += ' ' + word;
            } else {
                lines.push(current);
                current = word;
            }
        }
        if (current) lines.push(current);
    }

    return lines;
};

export default function KonfirmasiCrossConnect({ pdfLibUrl }: Props) {
    const [form, setForm] = useState<FormState>(defaultFormState);
    const [rawPdfBytes, setRawPdfBytes] = useState<Uint8Array | null>(null);
    const [fileName, setFileName] = useState('');
    const [fileSizeLabel, setFileSizeLabel] = useState('');
    const [pageCount, setPageCount] = useState(0);
    const [previewUrl, setPreviewUrl] = useState<string | null>(null);
    const [errorMessage, setErrorMessage] = useState('');
    const [isDragging, setIsDragging] = useState(false);
    const [showCalibration, setShowCalibration] = useState(false);
    const [manualTtd, setManualTtd] = useState({
        ttd_pelanggan_nama: false,
        ttd_pelanggan_jabatan: false,
        ttd_penyedia_nama: false,
        ttd_penyedia_jabatan: false,
    });
    const [ttdPelanggan, setTtdPelanggan] = useState<SigAsset>({ bytes: null, kind: null, preview: null });
    const [ttdPenyedia, setTtdPenyedia] = useState<SigAsset>({ bytes: null, kind: null, preview: null });

    const pdfInputRef = useRef<HTMLInputElement>(null);
    const ttdPelangganRef = useRef<HTMLInputElement>(null);
    const ttdPenyediaRef = useRef<HTMLInputElement>(null);
    const previewUrlRef = useRef<string | null>(null);

    const ensurePdfLibLoaded = useCallback(() => {
        if (window.PDFLib) return Promise.resolve(window.PDFLib);
        if (window.__pdfLibLoadingPromise) return window.__pdfLibLoadingPromise;

        window.__pdfLibLoadingPromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = pdfLibUrl;
            script.async = true;
            script.onload = () => resolve(window.PDFLib);
            script.onerror = () => reject(new Error('Gagal memuat library pdf-lib.'));
            document.head.appendChild(script);
        });
        return window.__pdfLibLoadingPromise;
    }, [pdfLibUrl]);

    const updateField = <K extends keyof FormState>(key: K, val: FormState[K]) => {
        setForm((prev) => {
            const next = { ...prev, [key]: val };
            if (key === 'pelanggan_nama' && !manualTtd.ttd_pelanggan_nama) {
                next.ttd_pelanggan_nama = val as string;
            } else if (key === 'pelanggan_jabatan' && !manualTtd.ttd_pelanggan_jabatan) {
                next.ttd_pelanggan_jabatan = val as string;
            } else if (key === 'penyedia_nama' && !manualTtd.ttd_penyedia_nama) {
                next.ttd_penyedia_nama = val as string;
            } else if (key === 'penyedia_jabatan' && !manualTtd.ttd_penyedia_jabatan) {
                next.ttd_penyedia_jabatan = val as string;
            }
            return next;
        });
    };

    const updateTtdField = (
        key: 'ttd_pelanggan_nama' | 'ttd_pelanggan_jabatan' | 'ttd_penyedia_nama' | 'ttd_penyedia_jabatan',
        val: string
    ) => {
        setManualTtd((prev) => ({ ...prev, [key]: val.trim() !== '' }));
        setForm((prev) => ({ ...prev, [key]: val }));
    };

    const toggleArrayField = (key: 'jenis_cross_connect' | 'lokasi_instalasi', val: string) => {
        setForm((prev) => {
            const cur = prev[key];
            return {
                ...prev,
                [key]: cur.includes(val) ? cur.filter((x) => x !== val) : [...cur, val],
            };
        });
    };

    const loadFile = async (file: File) => {
        setErrorMessage('');
        if (file.type !== 'application/pdf' && !file.name.toLowerCase().endsWith('.pdf')) {
            setErrorMessage('File harus berformat PDF (.pdf).');
            return;
        }
        try {
            const PDFLib = await ensurePdfLibLoaded();
            const buffer = await file.arrayBuffer();
            const bytes = new Uint8Array(buffer);
            const doc = await PDFLib.PDFDocument.load(bytes);
            setRawPdfBytes(bytes);
            setFileName(file.name);
            setFileSizeLabel(`${(file.size / 1024).toFixed(1)} KB`);
            setPageCount(doc.getPageCount());
        } catch (err) {
            console.error(err);
            setErrorMessage('File PDF tidak dapat dibaca (pastikan bukan PDF terenkripsi/rusak).');
        }
    };

    const handleDrop = (e: DragEvent<HTMLLabelElement>) => {
        e.preventDefault();
        setIsDragging(false);
        const file = e.dataTransfer?.files?.[0];
        if (file) loadFile(file);
    };

    const handleFileInput = (e: ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (file) loadFile(file);
    };

    const normalizeImageFile = async (file: File): Promise<SigAsset> => {
        const type = (file.type || '').toLowerCase();
        const name = (file.name || '').toLowerCase();
        if (type === 'image/png' || name.endsWith('.png')) {
            const buf = await file.arrayBuffer();
            return { bytes: new Uint8Array(buf), kind: 'png', preview: URL.createObjectURL(file) };
        }
        if (type === 'image/jpeg' || type === 'image/jpg' || name.endsWith('.jpg') || name.endsWith('.jpeg')) {
            const buf = await file.arrayBuffer();
            return { bytes: new Uint8Array(buf), kind: 'jpg', preview: URL.createObjectURL(file) };
        }
        const bitmap = await createImageBitmap(file);
        const canvas = document.createElement('canvas');
        canvas.width = bitmap.width;
        canvas.height = bitmap.height;
        const ctx = canvas.getContext('2d');
        ctx?.drawImage(bitmap, 0, 0);
        const pngBlob = await new Promise<Blob | null>((resolve) => canvas.toBlob(resolve, 'image/png'));
        if (!pngBlob) throw new Error('Konversi PNG gagal');
        const buf = await pngBlob.arrayBuffer();
        return { bytes: new Uint8Array(buf), kind: 'png', preview: URL.createObjectURL(pngBlob) };
    };

    const handleSignatureInput = async (role: 'pelanggan' | 'penyedia', e: ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (!file) return;
        setErrorMessage('');
        try {
            const asset = await normalizeImageFile(file);
            if (role === 'pelanggan') {
                if (ttdPelanggan.preview) URL.revokeObjectURL(ttdPelanggan.preview);
                setTtdPelanggan(asset);
            } else {
                if (ttdPenyedia.preview) URL.revokeObjectURL(ttdPenyedia.preview);
                setTtdPenyedia(asset);
            }
        } catch (err) {
            console.error(err);
            setErrorMessage('Gambar TTD tidak dapat dibaca. Gunakan format PNG atau JPG.');
        }
    };

    const clearSignature = (role: 'pelanggan' | 'penyedia') => {
        if (role === 'pelanggan') {
            if (ttdPelanggan.preview) URL.revokeObjectURL(ttdPelanggan.preview);
            setTtdPelanggan({ bytes: null, kind: null, preview: null });
            if (ttdPelangganRef.current) ttdPelangganRef.current.value = '';
        } else {
            if (ttdPenyedia.preview) URL.revokeObjectURL(ttdPenyedia.preview);
            setTtdPenyedia({ bytes: null, kind: null, preview: null });
            if (ttdPenyediaRef.current) ttdPenyediaRef.current.value = '';
        }
    };

    const clearPdf = () => {
        if (previewUrlRef.current) {
            URL.revokeObjectURL(previewUrlRef.current);
            previewUrlRef.current = null;
        }
        setRawPdfBytes(null);
        setFileName('');
        setFileSizeLabel('');
        setPageCount(0);
        setPreviewUrl(null);
        setErrorMessage('');
        if (pdfInputRef.current) pdfInputRef.current.value = '';
    };

    const resetAllFields = async () => {
        if (!(await confirmAction('Reset semua isian form? File PDF lampiran tetap terpasang.'))) return;
        setForm(defaultFormState());
        setManualTtd({
            ttd_pelanggan_nama: false,
            ttd_pelanggan_jabatan: false,
            ttd_penyedia_nama: false,
            ttd_penyedia_jabatan: false,
        });
        clearSignature('pelanggan');
        clearSignature('penyedia');
    };

    // Debounced live PDF rendering
    useEffect(() => {
        if (!rawPdfBytes) return;
        let cancelled = false;

        const timer = setTimeout(async () => {
            try {
                const PDFLib = await ensurePdfLibLoaded();
                const pdfDoc = await PDFLib.PDFDocument.load(rawPdfBytes);
                const font = await pdfDoc.embedFont(PDFLib.StandardFonts.Helvetica);
                const pages = pdfDoc.getPages();

                const pageNumber = parseInt(form.page_number, 10) || 1;
                const pageIdx = Math.max(0, Math.min(pages.length - 1, pageNumber - 1));
                const page = pages[pageIdx];

                const box = page.getCropBox() || { x: 0, y: 0, width: page.getWidth(), height: page.getHeight() };
                const W = box.width;
                const H = box.height;
                const ox = box.x;
                const oy = box.y;

                const fontSize = Math.max(5, Math.min(18, parseFloat(form.font_size) || 8.5));
                const ttdScale = Math.max(0.3, Math.min(2.5, (parseFloat(form.ttd_scale) || 100) / 100));
                const offsetX = parseFloat(form.offset_x) || 0;
                const offsetY = parseFloat(form.offset_y) || 0;
                const black = PDFLib.rgb(0, 0, 0);
                const white = PDFLib.rgb(1, 1, 1);

                const pt = (rx: number, ryTop: number) => ({
                    x: ox + rx * W + offsetX,
                    y: oy + H * (1 - ryTop) + offsetY,
                });

                const drawText = (
                    rx: number,
                    ryTop: number,
                    text: string,
                    opts: { size?: number; multiLine?: boolean; maxChars?: number; lineGap?: number } = {}
                ) => {
                    const { size = fontSize, multiLine = false, maxChars = 54, lineGap = 9.5 } = opts;
                    const clean = toWinAnsi(text).trim();
                    if (!clean) return;
                    const pos = pt(rx, ryTop);
                    const lines = multiLine ? wrapTextLines(clean, maxChars) : [clean.replace(/\s*\n\s*/g, ' ')];
                    lines.forEach((line, idx) => {
                        if (!line) return;
                        page.drawText(line, { x: pos.x, y: pos.y - idx * lineGap, size, font, color: black });
                    });
                };

                const drawCheck = (rx: number, ryTop: number, compact = false) => {
                    const c = pt(rx, ryTop);
                    if (compact) {
                        page.drawLine({ start: { x: c.x - 3.5, y: c.y }, end: { x: c.x - 1.0, y: c.y - 2.3 }, thickness: 1.4, color: black });
                        page.drawLine({ start: { x: c.x - 1.0, y: c.y - 2.3 }, end: { x: c.x + 3.8, y: c.y + 2.8 }, thickness: 1.4, color: black });
                        return;
                    }
                    page.drawLine({ start: { x: c.x - 4.0, y: c.y + 0.5 }, end: { x: c.x - 1.0, y: c.y - 3.0 }, thickness: 1.5, color: black });
                    page.drawLine({ start: { x: c.x - 1.0, y: c.y - 3.0 }, end: { x: c.x + 4.5, y: c.y + 4.0 }, thickness: 1.5, color: black });
                };

                const drawSigField = (rx: number, ryTop: number, text: string, baseSize: number, maxWidth: number) => {
                    const clean = toWinAnsi(text).trim().replace(/\s*\n\s*/g, ' ');
                    if (!clean) return;
                    let size = baseSize;
                    while (size > 4.0 && font.widthOfTextAtSize(clean, size) > maxWidth) {
                        size -= 0.2;
                    }
                    const pos = pt(rx, ryTop);
                    page.drawText(clean, { x: pos.x, y: pos.y, size, font, color: black });
                };

                const drawSignatureImage = async (sig: SigAsset, centerRx: number, bottomRyTop: number) => {
                    if (!sig.bytes) return;
                    const img = sig.kind === 'jpg' ? await pdfDoc.embedJpg(sig.bytes) : await pdfDoc.embedPng(sig.bytes);
                    const maxW = W * 0.145 * ttdScale;
                    const maxH = H * 0.055 * ttdScale;
                    const scale = Math.min(maxW / img.width, maxH / img.height);
                    const drawW = img.width * scale;
                    const drawH = img.height * scale;
                    const anchor = pt(centerRx, bottomRyTop);
                    page.drawImage(img, { x: anchor.x - drawW / 2, y: anchor.y, width: drawW, height: drawH });
                };

                // 1. PENYEDIA LAYANAN
                drawText(0.3426, 0.1483, form.penyedia_nama);
                drawText(0.3426, 0.1769, form.penyedia_jabatan);
                drawText(0.3426, 0.1981, form.penyedia_perusahaan);
                drawText(0.3426, 0.2203, form.penyedia_alamat, { multiLine: true, maxChars: 54, lineGap: 9.0 });
                drawText(0.3875, 0.2416, stripPhonePrefix(form.penyedia_telepon));
                drawText(0.6990, 0.2416, stripPhonePrefix(form.penyedia_fax));
                drawText(0.3426, 0.2624, form.penyedia_email);
                if (form.penyedia_penanggung_jawab) drawCheck(0.5729, 0.2766, true);

                // 2. PELANGGAN PENYEDIA LAYANAN
                drawText(0.3426, 0.3419, form.pelanggan_nama);
                drawText(0.3426, 0.3632, form.pelanggan_jabatan);
                drawText(0.3426, 0.3852, form.pelanggan_perusahaan);
                drawText(0.3426, 0.4080, form.pelanggan_alamat, { multiLine: true, maxChars: 54, lineGap: 9.0 });
                drawText(0.3875, 0.4322, stripPhonePrefix(form.pelanggan_telepon));
                drawText(0.6990, 0.4322, stripPhonePrefix(form.pelanggan_fax));
                drawText(0.3426, 0.4529, form.pelanggan_email);
                if (form.pelanggan_penanggung_jawab) drawCheck(0.5729, 0.4658, true);

                // 3. DATA TEKNIS
                if (form.jenis_cross_connect.includes('UTP')) drawCheck(0.3858, 0.5357);
                if (form.jenis_cross_connect.includes('FIBER')) drawCheck(0.5415, 0.5357);

                const speedRaw = toWinAnsi(form.kecepatan_nilai).trim();
                if (speedRaw) {
                    const speedUnit = toWinAnsi(form.kecepatan_satuan || '').trim();
                    const speedText = /\b(mbps|gbps)\b/i.test(speedRaw)
                        ? speedRaw
                        : speedUnit
                        ? `${speedRaw} ${speedUnit}`
                        : speedRaw;

                    if (form.cover_speed_unit) {
                        const maskPos = pt(0.3702, 0.5818);
                        page.drawRectangle({ x: maskPos.x, y: maskPos.y, width: 55, height: 12, color: white });
                    }
                    drawText(0.3737, 0.5751, speedText);
                }

                if (form.lokasi_instalasi.includes('IDC CYBER')) drawCheck(0.3858, 0.6066);
                if (form.lokasi_instalasi.includes('IDC Duren 3')) drawCheck(0.5415, 0.6066);
                if (form.lokasi_instalasi.includes('IDC#7')) drawCheck(0.6670, 0.6066);

                drawText(0.3893, 0.6487, form.mmr_switch_otb);
                drawText(0.3893, 0.6607, form.rack_switch_otb_port);
                drawText(0.3893, 0.6834, form.tanggal_pelaksanaan);
                drawText(0.3426, 0.7182, form.keterangan, { multiLine: true, maxChars: 54, lineGap: 9.5 });

                // 4. PENANDA TANGAN
                await drawSignatureImage(ttdPelanggan, 0.4792, 0.8430);
                await drawSignatureImage(ttdPenyedia, 0.6903, 0.8430);

                const sigSize = Math.max(5.0, fontSize - 2.5);
                const maxSigTextWidth = W * 0.112;
                drawSigField(0.4380, 0.8538, form.ttd_pelanggan_nama, sigSize, maxSigTextWidth);
                drawSigField(0.4380, 0.8642, form.ttd_pelanggan_jabatan, sigSize, maxSigTextWidth);
                drawSigField(0.6520, 0.8538, form.ttd_penyedia_nama, sigSize, maxSigTextWidth);
                drawSigField(0.6520, 0.8642, form.ttd_penyedia_jabatan, sigSize, maxSigTextWidth);

                const outBytes = await pdfDoc.save();
                if (cancelled) return;

                const blob = new Blob([outBytes], { type: 'application/pdf' });
                const nextUrl = URL.createObjectURL(blob);
                if (previewUrlRef.current) URL.revokeObjectURL(previewUrlRef.current);
                previewUrlRef.current = nextUrl;
                setPreviewUrl(nextUrl);
                setErrorMessage('');
            } catch (err) {
                console.error(err);
                if (!cancelled) {
                    setErrorMessage('Gagal merender PDF. Periksa kembali file lampiran atau isian Anda.');
                }
            }
        }, 180);

        return () => {
            cancelled = true;
            clearTimeout(timer);
        };
    }, [rawPdfBytes, form, ttdPelanggan, ttdPenyedia, ensurePdfLibLoaded]);

    const downloadPdf = () => {
        if (!previewUrl) return;
        const base = (fileName || 'konfirmasi-cross-connect').replace(/\.pdf$/i, '');
        const a = document.createElement('a');
        a.href = previewUrl;
        a.download = `${base}-terisi.pdf`;
        document.body.appendChild(a);
        a.click();
        a.remove();
    };

    const inputCls =
        'h-10 w-full rounded-[12px] border border-[#e5e7eb] bg-white px-3 text-xs text-[#111827] placeholder:text-[#70747d] outline-none focus:border-[#2142e7]';

    return (
        <AppLayout title="Konfirmasi Cross Connect">
            <Head title="Isi PDF Konfirmasi Cross Connect" />

            <div className="space-y-4">
                {/* Page Header Card */}
                <div className="arcade-card px-5 py-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 className="text-[15px] font-semibold text-[#111827]">
                            Isi PDF Konfirmasi Cross Connect
                        </h2>
                        <p className="mt-0.5 text-xs text-[#70747d]">
                            Lampirkan PDF Konfirmasi Cross Connect, lengkapi bagian yang masih kosong atau tempelkan TTD, lalu unduh langsung dari browser.
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={resetAllFields}
                        className="arcade-btn-ghost h-9 px-3.5 text-xs inline-flex items-center gap-1.5"
                    >
                        <RefreshCw className="h-3.5 w-3.5" />
                        Reset Isian Form
                    </button>
                </div>

                <div className="grid grid-cols-1 xl:grid-cols-12 gap-4 items-start">
                    {/* Left Column: Upload & Form */}
                    <div className="xl:col-span-7 space-y-4">
                        {/* 1. Upload PDF */}
                        <div className="arcade-card p-4 sm:p-5 space-y-3">
                            <div className="flex items-center gap-2">
                                <FileText className="h-4 w-4 text-[#2142e7]" />
                                <h3 className="text-sm font-semibold text-[#111827]">1. Lampirkan File PDF</h3>
                            </div>
                            <p className="text-xs text-[#70747d]">
                                No Konfirmasi, Tanggal, dan bagian yang sudah terisi pada PDF tidak akan diubah.
                            </p>

                            <label
                                onDragOver={(e) => {
                                    e.preventDefault();
                                    setIsDragging(true);
                                }}
                                onDragLeave={(e) => {
                                    e.preventDefault();
                                    setIsDragging(false);
                                }}
                                onDrop={handleDrop}
                                className={`block rounded-[14px] border-2 border-dashed p-5 text-center cursor-pointer transition-colors ${
                                    isDragging
                                        ? 'border-[#2142e7] bg-[#2142e7]/10'
                                        : 'border-[#2142e7]/40 bg-[#2142e7]/[0.03] hover:border-[#2142e7]'
                                }`}
                            >
                                <input
                                    ref={pdfInputRef}
                                    type="file"
                                    accept="application/pdf,.pdf"
                                    onChange={handleFileInput}
                                    className="hidden"
                                />
                                <Upload className="h-5 w-5 text-[#2142e7] mx-auto mb-2" />
                                <div className="text-xs font-semibold text-[#111827]">
                                    Klik untuk memilih file PDF atau tarik &amp; lepas ke sini
                                </div>
                                <div className="mt-1 text-[11px] text-[#70747d]">
                                    Format .pdf · Diproses langsung di browser
                                </div>
                            </label>

                            {fileName && (
                                <div className="flex flex-wrap items-center justify-between gap-2 rounded-[10px] border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs">
                                    <div className="text-emerald-700">
                                        <span className="font-semibold">{fileName}</span>{' '}
                                        <span className="opacity-80">({fileSizeLabel} · {pageCount} halaman)</span>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={clearPdf}
                                        className="text-xs font-semibold text-rose-600 hover:underline"
                                    >
                                        Ganti / Hapus PDF
                                    </button>
                                </div>
                            )}

                            {errorMessage && (
                                <div className="rounded-[10px] border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-700 flex items-center gap-2">
                                    <AlertCircle className="h-4 w-4 shrink-0" />
                                    <span>{errorMessage}</span>
                                </div>
                            )}
                        </div>

                        {/* Upload TTD */}
                        <div className="arcade-card p-4 sm:p-5 space-y-3">
                            <div className="flex items-center gap-2">
                                <Pencil className="h-4 w-4 text-[#2142e7]" />
                                <h3 className="text-sm font-semibold text-[#111827]">Upload Gambar Tanda Tangan (Opsional)</h3>
                            </div>
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div className="rounded-[12px] border border-[#e5e7eb] p-3 space-y-2">
                                    <div className="text-xs font-semibold text-[#111827]">TTD Pelanggan Penyedia Layanan</div>
                                    <label className="block rounded-[10px] border border-dashed border-[#d9dadc] p-2.5 text-center text-[11px] text-[#4b5563] cursor-pointer hover:border-[#2142e7]">
                                        <input
                                            ref={ttdPelangganRef}
                                            type="file"
                                            accept="image/png,image/jpeg,image/webp"
                                            onChange={(e) => handleSignatureInput('pelanggan', e)}
                                            className="hidden"
                                        />
                                        Pilih gambar TTD Pelanggan (PNG/JPG)
                                    </label>
                                    {ttdPelanggan.preview && (
                                        <div className="flex items-center justify-between rounded-lg border border-[#e5e7eb] bg-white p-2">
                                            <img src={ttdPelanggan.preview} alt="TTD Pelanggan" className="max-h-12 max-w-[120px] object-contain" />
                                            <button
                                                type="button"
                                                onClick={() => clearSignature('pelanggan')}
                                                className="text-[11px] font-semibold text-rose-600"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    )}
                                </div>

                                <div className="rounded-[12px] border border-[#e5e7eb] p-3 space-y-2">
                                    <div className="text-xs font-semibold text-[#111827]">TTD Penyedia Layanan</div>
                                    <label className="block rounded-[10px] border border-dashed border-[#d9dadc] p-2.5 text-center text-[11px] text-[#4b5563] cursor-pointer hover:border-[#2142e7]">
                                        <input
                                            ref={ttdPenyediaRef}
                                            type="file"
                                            accept="image/png,image/jpeg,image/webp"
                                            onChange={(e) => handleSignatureInput('penyedia', e)}
                                            className="hidden"
                                        />
                                        Pilih gambar TTD Penyedia (PNG/JPG)
                                    </label>
                                    {ttdPenyedia.preview && (
                                        <div className="flex items-center justify-between rounded-lg border border-[#e5e7eb] bg-white p-2">
                                            <img src={ttdPenyedia.preview} alt="TTD Penyedia" className="max-h-12 max-w-[120px] object-contain" />
                                            <button
                                                type="button"
                                                onClick={() => clearSignature('penyedia')}
                                                className="text-[11px] font-semibold text-rose-600"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    )}
                                </div>
                            </div>
                        </div>

                        {/* Penyedia Layanan */}
                        <div className="arcade-card p-4 sm:p-5 space-y-3.5">
                            <div className="flex items-center gap-2">
                                <Building2 className="h-4 w-4 text-[#2142e7]" />
                                <h3 className="text-sm font-semibold text-[#111827]">Penyedia Layanan (Services Provider)</h3>
                            </div>
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Nama / Name</label>
                                    <input type="text" value={form.penyedia_nama} onChange={(e) => updateField('penyedia_nama', e.target.value)} placeholder="Kosongkan jika sudah terisi di PDF" className={inputCls} />
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Jabatan / Title</label>
                                    <input type="text" value={form.penyedia_jabatan} onChange={(e) => updateField('penyedia_jabatan', e.target.value)} placeholder="Jabatan PIC" className={inputCls} />
                                </div>
                                <div className="sm:col-span-2">
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Perusahaan / Company</label>
                                    <input type="text" value={form.penyedia_perusahaan} onChange={(e) => updateField('penyedia_perusahaan', e.target.value)} placeholder="Nama perusahaan" className={inputCls} />
                                </div>
                                <div className="sm:col-span-2">
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Alamat / Address</label>
                                    <textarea rows={2} value={form.penyedia_alamat} onChange={(e) => updateField('penyedia_alamat', e.target.value)} placeholder="Alamat perusahaan" className="w-full rounded-[12px] border border-[#e5e7eb] bg-white p-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Telepon (62-21)</label>
                                    <input type="text" value={form.penyedia_telepon} onChange={(e) => updateField('penyedia_telepon', e.target.value)} placeholder="Nomor telepon (tanpa 021)" className={inputCls} />
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Fax (62-21)</label>
                                    <input type="text" value={form.penyedia_fax} onChange={(e) => updateField('penyedia_fax', e.target.value)} placeholder="Nomor fax (tanpa 021)" className={inputCls} />
                                </div>
                                <div className="sm:col-span-2">
                                    <label className="block text-xs font-medium text-[#374151] mb-1">E-mail</label>
                                    <input type="text" value={form.penyedia_email} onChange={(e) => updateField('penyedia_email', e.target.value)} placeholder="email@perusahaan.co.id" className={inputCls} />
                                </div>
                                <label className="sm:col-span-2 flex items-center gap-2 text-xs text-[#374151] cursor-pointer">
                                    <input type="checkbox" checked={form.penyedia_penanggung_jawab} onChange={(e) => updateField('penyedia_penanggung_jawab', e.target.checked)} className="rounded border-[#d9dadc] text-[#2142e7]" />
                                    Penanggung Jawab Pembayaran Cross Connect (Responsible of Payment)
                                </label>
                            </div>
                        </div>

                        {/* Pelanggan Penyedia Layanan */}
                        <div className="arcade-card p-4 sm:p-5 space-y-3.5">
                            <div className="flex items-center gap-2">
                                <Users className="h-4 w-4 text-[#2142e7]" />
                                <h3 className="text-sm font-semibold text-[#111827]">Pelanggan Penyedia Layanan (Services Provider Client&apos;s)</h3>
                            </div>
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Nama / Name</label>
                                    <input type="text" value={form.pelanggan_nama} onChange={(e) => updateField('pelanggan_nama', e.target.value)} placeholder="Kosongkan jika sudah terisi di PDF" className={inputCls} />
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Jabatan / Title</label>
                                    <input type="text" value={form.pelanggan_jabatan} onChange={(e) => updateField('pelanggan_jabatan', e.target.value)} placeholder="Jabatan PIC" className={inputCls} />
                                </div>
                                <div className="sm:col-span-2">
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Perusahaan / Company</label>
                                    <input type="text" value={form.pelanggan_perusahaan} onChange={(e) => updateField('pelanggan_perusahaan', e.target.value)} placeholder="Nama perusahaan pelanggan" className={inputCls} />
                                </div>
                                <div className="sm:col-span-2">
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Alamat / Address</label>
                                    <textarea rows={2} value={form.pelanggan_alamat} onChange={(e) => updateField('pelanggan_alamat', e.target.value)} placeholder="Alamat perusahaan pelanggan" className="w-full rounded-[12px] border border-[#e5e7eb] bg-white p-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Telepon (62-21)</label>
                                    <input type="text" value={form.pelanggan_telepon} onChange={(e) => updateField('pelanggan_telepon', e.target.value)} placeholder="Nomor telepon (tanpa 021)" className={inputCls} />
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Fax (62-21)</label>
                                    <input type="text" value={form.pelanggan_fax} onChange={(e) => updateField('pelanggan_fax', e.target.value)} placeholder="Nomor fax (tanpa 021)" className={inputCls} />
                                </div>
                                <div className="sm:col-span-2">
                                    <label className="block text-xs font-medium text-[#374151] mb-1">E-mail</label>
                                    <input type="text" value={form.pelanggan_email} onChange={(e) => updateField('pelanggan_email', e.target.value)} placeholder="email@pelanggan.co.id" className={inputCls} />
                                </div>
                                <label className="sm:col-span-2 flex items-center gap-2 text-xs text-[#374151] cursor-pointer">
                                    <input type="checkbox" checked={form.pelanggan_penanggung_jawab} onChange={(e) => updateField('pelanggan_penanggung_jawab', e.target.checked)} className="rounded border-[#d9dadc] text-[#2142e7]" />
                                    Penanggung Jawab Pembayaran Cross Connect (Responsible of Payment)
                                </label>
                            </div>
                        </div>

                        {/* Data Teknis */}
                        <div className="arcade-card p-4 sm:p-5 space-y-3.5">
                            <div className="flex items-center gap-2">
                                <Cpu className="h-4 w-4 text-[#2142e7]" />
                                <h3 className="text-sm font-semibold text-[#111827]">Data Teknis (Technical Data)</h3>
                            </div>
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div className="sm:col-span-2">
                                    <label className="block text-xs font-medium text-[#374151] mb-1.5">Jenis Cross Connect</label>
                                    <div className="flex items-center gap-4">
                                        {['UTP', 'FIBER'].map((opt) => (
                                            <label key={opt} className="inline-flex items-center gap-2 text-xs text-[#374151] cursor-pointer">
                                                <input
                                                    type="checkbox"
                                                    checked={form.jenis_cross_connect.includes(opt)}
                                                    onChange={() => toggleArrayField('jenis_cross_connect', opt)}
                                                    className="rounded border-[#d9dadc] text-[#2142e7]"
                                                />
                                                {opt}
                                            </label>
                                        ))}
                                    </div>
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Kecepatan / Speed</label>
                                    <input type="text" value={form.kecepatan_nilai} onChange={(e) => updateField('kecepatan_nilai', e.target.value)} placeholder="Contoh: 10" className={inputCls} />
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Satuan Kecepatan</label>
                                    <Select
                                        searchable={false}
                                        value={form.kecepatan_satuan}
                                        onChange={(v) => updateField('kecepatan_satuan', v)}
                                        options={[
                                            { value: 'Mbps', label: 'Mbps' },
                                            { value: 'Gbps', label: 'Gbps' },
                                        ]}
                                    />
                                </div>
                                <div className="sm:col-span-2">
                                    <label className="block text-xs font-medium text-[#374151] mb-1.5">Lokasi Instalasi</label>
                                    <div className="flex flex-wrap items-center gap-4">
                                        {['IDC CYBER', 'IDC Duren 3', 'IDC#7'].map((loc) => (
                                            <label key={loc} className="inline-flex items-center gap-2 text-xs text-[#374151] cursor-pointer">
                                                <input
                                                    type="checkbox"
                                                    checked={form.lokasi_instalasi.includes(loc)}
                                                    onChange={() => toggleArrayField('lokasi_instalasi', loc)}
                                                    className="rounded border-[#d9dadc] text-[#2142e7]"
                                                />
                                                {loc}
                                            </label>
                                        ))}
                                    </div>
                                </div>
                                <div className="sm:col-span-2">
                                    <label className="block text-xs font-medium text-[#374151] mb-1">MMR Switch/OTB Provider*</label>
                                    <input type="text" value={form.mmr_switch_otb} onChange={(e) => updateField('mmr_switch_otb', e.target.value)} placeholder="Contoh: MMR-01 / OTB-A2" className={inputCls} />
                                </div>
                                <div className="sm:col-span-2">
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Rack/Switch/OTB – No. Port</label>
                                    <input type="text" value={form.rack_switch_otb_port} onChange={(e) => updateField('rack_switch_otb_port', e.target.value)} placeholder="Contoh: Rack B04 / Port 12" className={inputCls} />
                                </div>
                                <div className="sm:col-span-2">
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Tanggal Pelaksanaan Pekerjaan</label>
                                    <input type="text" value={form.tanggal_pelaksanaan} onChange={(e) => updateField('tanggal_pelaksanaan', e.target.value)} placeholder="Contoh: 25 November 2026" className={inputCls} />
                                </div>
                                <div className="sm:col-span-2">
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Keterangan / Annotation</label>
                                    <textarea rows={2} value={form.keterangan} onChange={(e) => updateField('keterangan', e.target.value)} placeholder="Catatan tambahan (opsional)" className="w-full rounded-[12px] border border-[#e5e7eb] bg-white p-3 text-xs text-[#111827] outline-none focus:border-[#2142e7]" />
                                </div>
                            </div>
                        </div>

                        {/* Penanda Tangan */}
                        <div className="arcade-card p-4 sm:p-5 space-y-3.5">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div className="flex items-center gap-2">
                                    <Pencil className="h-4 w-4 text-[#2142e7]" />
                                    <h3 className="text-sm font-semibold text-[#111827]">Penanda Tangan (Footer Dokumen)</h3>
                                </div>
                                <span className="text-[11px] text-[#70747d]">
                                    Otomatis mengikuti Nama &amp; Jabatan di atas (bisa diedit manual)
                                </span>
                            </div>
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Nama TTD Pelanggan</label>
                                    <input type="text" value={form.ttd_pelanggan_nama} onChange={(e) => updateTtdField('ttd_pelanggan_nama', e.target.value)} placeholder="Otomatis dari Nama Pelanggan" className={inputCls} />
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Jabatan TTD Pelanggan</label>
                                    <input type="text" value={form.ttd_pelanggan_jabatan} onChange={(e) => updateTtdField('ttd_pelanggan_jabatan', e.target.value)} placeholder="Otomatis dari Jabatan Pelanggan" className={inputCls} />
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Nama TTD Penyedia</label>
                                    <input type="text" value={form.ttd_penyedia_nama} onChange={(e) => updateTtdField('ttd_penyedia_nama', e.target.value)} placeholder="Otomatis dari Nama Penyedia" className={inputCls} />
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-[#374151] mb-1">Jabatan TTD Penyedia</label>
                                    <input type="text" value={form.ttd_penyedia_jabatan} onChange={(e) => updateTtdField('ttd_penyedia_jabatan', e.target.value)} placeholder="Otomatis dari Jabatan Penyedia" className={inputCls} />
                                </div>
                            </div>
                        </div>

                        {/* Kalibrasi (Collapsible) */}
                        <div className="arcade-card p-4 sm:p-5">
                            <button
                                type="button"
                                onClick={() => setShowCalibration((v) => !v)}
                                className="w-full flex items-center justify-between text-left"
                            >
                                <div className="flex items-center gap-2">
                                    <Settings className="h-4 w-4 text-[#2142e7]" />
                                    <span className="text-sm font-semibold text-[#111827]">
                                        Kalibrasi Posisi &amp; Ukuran Font (Opsional)
                                    </span>
                                </div>
                                <ChevronDown className={`h-4 w-4 text-[#70747d] transition-transform ${showCalibration ? 'rotate-180' : ''}`} />
                            </button>

                            {showCalibration && (
                                <div className="mt-4 grid grid-cols-2 sm:grid-cols-3 gap-3 pt-3 border-t border-[#e5e7eb]">
                                    <div>
                                        <label className="block text-xs font-medium text-[#374151] mb-1">Ukuran Font (pt)</label>
                                        <input type="number" step="0.5" value={form.font_size} onChange={(e) => updateField('font_size', e.target.value)} className={inputCls} />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-[#374151] mb-1">Skala TTD (%)</label>
                                        <input type="number" step="10" min="30" max="250" value={form.ttd_scale} onChange={(e) => updateField('ttd_scale', e.target.value)} className={inputCls} />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-[#374151] mb-1">Halaman Target</label>
                                        <input type="number" min="1" value={form.page_number} onChange={(e) => updateField('page_number', e.target.value)} className={inputCls} />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-[#374151] mb-1">Offset X (pt)</label>
                                        <input type="number" step="1" value={form.offset_x} onChange={(e) => updateField('offset_x', e.target.value)} className={inputCls} />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-[#374151] mb-1">Offset Y (pt)</label>
                                        <input type="number" step="1" value={form.offset_y} onChange={(e) => updateField('offset_y', e.target.value)} className={inputCls} />
                                    </div>
                                    <label className="col-span-2 sm:col-span-3 flex items-center gap-2 text-xs text-[#374151] cursor-pointer pt-1">
                                        <input type="checkbox" checked={form.cover_speed_unit} onChange={(e) => updateField('cover_speed_unit', e.target.checked)} className="rounded border-[#d9dadc] text-[#2142e7]" />
                                        Timpa teks &lsquo;Mbps/Gbps&rsquo; bawaan saat kolom Kecepatan diisi
                                    </label>
                                </div>
                            )}
                        </div>
                    </div>

                    {/* Right Column: Sticky Live Preview */}
                    <div className="xl:col-span-5 xl:sticky xl:top-20">
                        <div className="arcade-card p-4 sm:p-5 space-y-3">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 className="text-sm font-semibold text-[#111827]">2. Preview &amp; Generate PDF</h3>
                                    <p className="text-[11px] text-[#70747d]">Hanya kolom yang diisi yang ditempel ke PDF.</p>
                                </div>
                                <div className="flex items-center gap-2">
                                    <button
                                        type="button"
                                        disabled={!previewUrl}
                                        onClick={() => previewUrl && window.open(previewUrl, '_blank', 'noopener')}
                                        className="arcade-btn-ghost h-9 px-3 text-xs inline-flex items-center gap-1.5 disabled:opacity-50"
                                    >
                                        <ArrowUpRight className="h-3.5 w-3.5" />
                                        Tab Baru
                                    </button>
                                    <button
                                        type="button"
                                        disabled={!previewUrl}
                                        onClick={downloadPdf}
                                        className="arcade-btn-primary h-9 px-3 text-xs inline-flex items-center gap-1.5 disabled:opacity-50"
                                    >
                                        <Download className="h-3.5 w-3.5" />
                                        Download PDF
                                    </button>
                                </div>
                            </div>

                            <div className="w-full h-[76vh] min-h-[580px] rounded-[12px] border border-[#e5e7eb] bg-[#f3f4f6] overflow-hidden flex items-center justify-center">
                                {previewUrl ? (
                                    <iframe
                                        src={`${previewUrl}#toolbar=1&navpanes=0`}
                                        title="Preview PDF Konfirmasi Cross Connect"
                                        className="w-full h-full border-0 block"
                                    />
                                ) : (
                                    <div className="p-8 text-center max-w-sm">
                                        <FileText className="h-8 w-8 text-[#70747d] mx-auto mb-3 opacity-60" />
                                        <div className="text-sm font-semibold text-[#374151]">
                                            Belum ada file PDF dilampirkan
                                        </div>
                                        <p className="mt-1.5 text-xs text-[#70747d] leading-relaxed">
                                            Upload file PDF pada langkah <strong>1. Lampirkan File PDF</strong>. Setelah itu isi bagian yang kosong dan hasil preview akan muncul otomatis di sini.
                                        </p>
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
