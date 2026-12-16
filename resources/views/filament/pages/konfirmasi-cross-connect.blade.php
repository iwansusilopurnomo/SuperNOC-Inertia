<x-filament-panels::page>
    <style>
        .cc-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
            align-items: start;
        }

        @media (min-width: 1200px) {
            .cc-grid {
                grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
            }

            .cc-preview-sticky {
                position: sticky;
                top: 5rem;
            }
        }

        .cc-dropzone {
            border: 2px dashed rgba(59, 130, 246, 0.45);
            border-radius: 0.75rem;
            padding: 1.15rem 1.25rem;
            text-align: center;
            cursor: pointer;
            transition: border-color 0.15s ease, background-color 0.15s ease;
            background: rgba(59, 130, 246, 0.04);
            display: block;
        }

        .cc-dropzone.is-dragging {
            border-color: rgb(37, 99, 235);
            background: rgba(59, 130, 246, 0.12);
        }

        .cc-file-badge {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            margin-top: 0.85rem;
            padding: 0.65rem 0.9rem;
            border-radius: 0.5rem;
            border: 1px solid rgba(16, 185, 129, 0.35);
            background: rgba(16, 185, 129, 0.08);
            font-size: 0.84rem;
        }

        .cc-ttd-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        @media (min-width: 640px) {
            .cc-ttd-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        .cc-ttd-card {
            border: 1px solid rgba(156, 163, 175, 0.35);
            border-radius: 0.65rem;
            padding: 0.85rem;
        }

        .cc-ttd-drop {
            display: block;
            border: 1.5px dashed rgba(156, 163, 175, 0.55);
            border-radius: 0.5rem;
            padding: 0.75rem;
            text-align: center;
            cursor: pointer;
            font-size: 0.8rem;
            margin-top: 0.5rem;
        }

        .cc-ttd-preview-box {
            margin-top: 0.65rem;
            padding: 0.5rem;
            border-radius: 0.5rem;
            background: #ffffff;
            border: 1px solid rgba(156, 163, 175, 0.35);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }

        .cc-ttd-preview-img {
            max-height: 54px;
            max-width: 140px;
            object-fit: contain;
        }

        .cc-iframe-wrap {
            width: 100%;
            height: 78vh;
            min-height: 620px;
            border: 1px solid rgba(156, 163, 175, 0.35);
            border-radius: 0.5rem;
            overflow: hidden;
            background: #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .cc-iframe {
            width: 100%;
            height: 100%;
            border: 0;
            display: block;
        }

        .cc-empty-preview {
            padding: 2rem;
            text-align: center;
            color: #6b7280;
            max-width: 24rem;
        }

        .cc-preview-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            margin-bottom: 0.75rem;
        }

        .cc-preview-btn-group {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .cc-error-box {
            margin-top: 0.75rem;
            padding: 0.65rem 0.9rem;
            border-radius: 0.5rem;
            border: 1px solid rgba(239, 68, 68, 0.4);
            background: rgba(239, 68, 68, 0.08);
            color: #b91c1c;
            font-size: 0.84rem;
        }
    </style>

    <div
        x-data="crossConnectPdfFiller()"
        x-init="init()"
        class="cc-grid"
    >
        {{-- Kolom Kiri: Upload PDF, Upload Gambar TTD, & Form Input Manual --}}
        <div style="display: flex; flex-direction: column; gap: 1.25rem;">
            <x-filament::section>
                <div style="margin-bottom: 0.75rem;">
                    <h3 style="font-size: 0.95rem; font-weight: 600; margin: 0;">
                        1. Lampirkan File PDF
                    </h3>
                    <p style="font-size: 0.8rem; opacity: 0.72; margin: 0.2rem 0 0 0;">
                        Upload file PDF Konfirmasi Cross Connect Anda. No Konfirmasi, Tanggal, dan bagian yang sudah terisi pada PDF tidak akan diubah.
                    </p>
                </div>

                <label
                    class="cc-dropzone"
                    :class="{ 'is-dragging': isDragging }"
                    @dragover.prevent="isDragging = true"
                    @dragleave.prevent="isDragging = false"
                    @drop.prevent="isDragging = false; handleDrop($event)"
                >
                    <input
                        type="file"
                        accept="application/pdf,.pdf"
                        style="display: none;"
                        x-ref="pdfInput"
                        @change="handleFileInput($event)"
                    >
                    <div style="font-weight: 600; font-size: 0.9rem;">
                        Klik untuk memilih file PDF atau tarik &amp; lepas ke sini
                    </div>
                    <div style="font-size: 0.78rem; opacity: 0.7; margin-top: 0.25rem;">
                        Format .pdf (diproses langsung di browser, tanpa mengubah template asli)
                    </div>
                </label>

                <template x-if="fileName">
                    <div class="cc-file-badge">
                        <div>
                            <strong x-text="fileName"></strong>
                            <span style="opacity: 0.75;" x-text="' (' + fileSizeLabel + ' • ' + pageCount + ' halaman)'"></span>
                        </div>
                        <button
                            type="button"
                            @click="clearPdf()"
                            style="font-size: 0.78rem; font-weight: 600; color: #dc2626; cursor: pointer; background: transparent; border: 0;"
                        >
                            Ganti / Hapus PDF
                        </button>
                    </div>
                </template>

                <template x-if="errorMessage">
                    <div class="cc-error-box" x-text="errorMessage"></div>
                </template>
            </x-filament::section>

            {{-- Upload Gambar Tanda Tangan --}}
            <x-filament::section>
                <div style="margin-bottom: 0.75rem;">
                    <h3 style="font-size: 0.95rem; font-weight: 600; margin: 0;">
                        Upload Gambar Tanda Tangan (Opsional)
                    </h3>
                    <p style="font-size: 0.8rem; opacity: 0.72; margin: 0.2rem 0 0 0;">
                        Lampirkan gambar TTD (PNG/JPG) jika ingin ditempelkan ke kolom tanda tangan di bagian bawah PDF.
                    </p>
                </div>

                <div class="cc-ttd-grid">
                    {{-- TTD Pelanggan Penyedia Layanan --}}
                    <div class="cc-ttd-card">
                        <div style="font-weight: 600; font-size: 0.84rem;">
                            TTD Pelanggan Penyedia Layanan
                        </div>
                        <label class="cc-ttd-drop">
                            <input
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                style="display: none;"
                                x-ref="ttdPelangganInput"
                                @change="handleSignatureInput('pelanggan', $event)"
                            >
                            <span>Pilih gambar TTD Pelanggan (PNG/JPG)</span>
                        </label>
                        <template x-if="ttdPelanggan.preview">
                            <div class="cc-ttd-preview-box">
                                <img :src="ttdPelanggan.preview" alt="TTD Pelanggan" class="cc-ttd-preview-img">
                                <button
                                    type="button"
                                    @click="clearSignature('pelanggan')"
                                    style="font-size: 0.75rem; font-weight: 600; color: #dc2626; cursor: pointer; background: transparent; border: 0;"
                                >
                                    Hapus
                                </button>
                            </div>
                        </template>
                    </div>

                    {{-- TTD Penyedia Layanan --}}
                    <div class="cc-ttd-card">
                        <div style="font-weight: 600; font-size: 0.84rem;">
                            TTD Penyedia Layanan
                        </div>
                        <label class="cc-ttd-drop">
                            <input
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                style="display: none;"
                                x-ref="ttdPenyediaInput"
                                @change="handleSignatureInput('penyedia', $event)"
                            >
                            <span>Pilih gambar TTD Penyedia (PNG/JPG)</span>
                        </label>
                        <template x-if="ttdPenyedia.preview">
                            <div class="cc-ttd-preview-box">
                                <img :src="ttdPenyedia.preview" alt="TTD Penyedia" class="cc-ttd-preview-img">
                                <button
                                    type="button"
                                    @click="clearSignature('penyedia')"
                                    style="font-size: 0.75rem; font-weight: 600; color: #dc2626; cursor: pointer; background: transparent; border: 0;"
                                >
                                    Hapus
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
            </x-filament::section>

            <div @input.debounce.200ms="scheduleRender()" @change="scheduleRender()">
                {{ $this->form }}
            </div>
        </div>

        {{-- Kolom Kanan: Live Preview & Download PDF --}}
        <div class="cc-preview-sticky">
            <x-filament::section>
                <div class="cc-preview-actions">
                    <div>
                        <h3 style="font-size: 0.95rem; font-weight: 600; margin: 0;">
                            2. Preview &amp; Generate PDF
                        </h3>
                        <p style="font-size: 0.78rem; opacity: 0.72; margin: 0.15rem 0 0 0;">
                            Hanya kolom yang Anda isi yang akan ditempel ke PDF lampiran.
                        </p>
                    </div>

                    <div class="cc-preview-btn-group">
                        <x-filament::button
                            size="sm"
                            color="gray"
                            type="button"
                            x-bind:disabled="!previewUrl"
                            @click="openInNewTab()"
                            icon="heroicon-o-arrow-top-right-on-square"
                        >
                            Tab Baru
                        </x-filament::button>

                        <x-filament::button
                            size="sm"
                            color="success"
                            type="button"
                            x-bind:disabled="!previewUrl"
                            @click="downloadPdf()"
                            icon="heroicon-o-arrow-down-tray"
                        >
                            Download PDF
                        </x-filament::button>
                    </div>
                </div>

                <div class="cc-iframe-wrap">
                    <template x-if="previewUrl">
                        <iframe
                            class="cc-iframe"
                            :src="previewUrl + '#toolbar=1&navpanes=0'"
                            title="Preview PDF Konfirmasi Penggunaan Cross Connect"
                        ></iframe>
                    </template>

                    <template x-if="!previewUrl">
                        <div class="cc-empty-preview">
                            <div style="font-weight: 600; font-size: 0.95rem; color: #374151; margin-bottom: 0.4rem;">
                                Belum ada file PDF dilampirkan
                            </div>
                            <div style="font-size: 0.82rem; line-height: 1.45;">
                                Silakan upload file PDF pada langkah <strong>1. Lampirkan File PDF</strong>. Setelah itu, isi bagian yang masih kosong (Penyedia Layanan, Pelanggan, Data Teknis, atau gambar TTD) dan hasilnya akan langsung muncul di sini.
                            </div>
                        </div>
                    </template>
                </div>
            </x-filament::section>
        </div>
    </div>

    <script>
        function ensurePdfLibLoaded() {
            if (window.PDFLib) {
                return Promise.resolve(window.PDFLib);
            }
            if (window.__pdfLibLoadingPromise) {
                return window.__pdfLibLoadingPromise;
            }
            window.__pdfLibLoadingPromise = new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = @js(asset('js/pdf-lib.min.js'));
                script.async = true;
                script.onload = () => resolve(window.PDFLib);
                script.onerror = () => reject(new Error('Gagal memuat library pdf-lib.'));
                document.head.appendChild(script);
            });
            return window.__pdfLibLoadingPromise;
        }

        function crossConnectPdfFiller() {
            return {
                rawPdfBytes: null,
                fileName: '',
                fileSizeLabel: '',
                pageCount: 0,
                previewUrl: null,
                isRendering: false,
                errorMessage: '',
                isDragging: false,
                renderTimer: null,
                ttdPelanggan: { bytes: null, kind: null, preview: null },
                ttdPenyedia: { bytes: null, kind: null, preview: null },

                init() {
                    this.$watch('$wire.data', () => {
                        this.scheduleRender();
                    }, { deep: true });

                    window.addEventListener('cross-connect-form-reset', () => {
                        this.clearSignature('pelanggan', false);
                        this.clearSignature('penyedia', false);
                        this.scheduleRender();
                    });
                },

                handleDrop(event) {
                    const file = event.dataTransfer?.files?.[0];
                    if (file) {
                        this.loadFile(file);
                    }
                },

                handleFileInput(event) {
                    const file = event.target?.files?.[0];
                    if (file) {
                        this.loadFile(file);
                    }
                },

                async loadFile(file) {
                    this.errorMessage = '';

                    if (file.type !== 'application/pdf' && !file.name.toLowerCase().endsWith('.pdf')) {
                        this.errorMessage = 'File harus berformat PDF (.pdf).';
                        return;
                    }

                    try {
                        const PDFLib = await ensurePdfLibLoaded();
                        const buffer = await file.arrayBuffer();
                        const bytes = new Uint8Array(buffer);
                        const doc = await PDFLib.PDFDocument.load(bytes);

                        this.rawPdfBytes = bytes;
                        this.fileName = file.name;
                        this.fileSizeLabel = (file.size / 1024).toFixed(1) + ' KB';
                        this.pageCount = doc.getPageCount();

                        await this.renderPdf();
                    } catch (err) {
                        console.error(err);
                        this.errorMessage = 'File PDF tidak dapat dibaca (pastikan bukan PDF terenkripsi/rusak).';
                    }
                },

                async handleSignatureInput(role, event) {
                    const file = event.target?.files?.[0];
                    if (!file) return;

                    this.errorMessage = '';

                    try {
                        const { bytes, kind, previewUrl } = await this.normalizeImageFile(file);
                        const target = role === 'pelanggan' ? this.ttdPelanggan : this.ttdPenyedia;
                        if (target.preview) {
                            URL.revokeObjectURL(target.preview);
                        }
                        target.bytes = bytes;
                        target.kind = kind;
                        target.preview = previewUrl;

                        this.scheduleRender();
                    } catch (err) {
                        console.error(err);
                        this.errorMessage = 'Gambar TTD tidak dapat dibaca. Gunakan format PNG atau JPG.';
                    }
                },

                async normalizeImageFile(file) {
                    const type = (file.type || '').toLowerCase();
                    const name = (file.name || '').toLowerCase();

                    if (type === 'image/png' || name.endsWith('.png')) {
                        const buf = await file.arrayBuffer();
                        return {
                            bytes: new Uint8Array(buf),
                            kind: 'png',
                            previewUrl: URL.createObjectURL(file),
                        };
                    }

                    if (type === 'image/jpeg' || type === 'image/jpg' || name.endsWith('.jpg') || name.endsWith('.jpeg')) {
                        const buf = await file.arrayBuffer();
                        return {
                            bytes: new Uint8Array(buf),
                            kind: 'jpg',
                            previewUrl: URL.createObjectURL(file),
                        };
                    }

                    // Konversi WebP atau format image lain ke PNG via canvas
                    const bitmap = await createImageBitmap(file);
                    const canvas = document.createElement('canvas');
                    canvas.width = bitmap.width;
                    canvas.height = bitmap.height;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(bitmap, 0, 0);

                    const pngBlob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
                    const buf = await pngBlob.arrayBuffer();
                    return {
                        bytes: new Uint8Array(buf),
                        kind: 'png',
                        previewUrl: URL.createObjectURL(pngBlob),
                    };
                },

                clearSignature(role, shouldRender = true) {
                    const target = role === 'pelanggan' ? this.ttdPelanggan : this.ttdPenyedia;
                    if (target.preview) {
                        URL.revokeObjectURL(target.preview);
                    }
                    target.bytes = null;
                    target.kind = null;
                    target.preview = null;

                    const ref = role === 'pelanggan' ? this.$refs.ttdPelangganInput : this.$refs.ttdPenyediaInput;
                    if (ref) {
                        ref.value = '';
                    }
                    if (shouldRender) {
                        this.scheduleRender();
                    }
                },

                clearPdf() {
                    if (this.previewUrl) {
                        URL.revokeObjectURL(this.previewUrl);
                    }
                    this.rawPdfBytes = null;
                    this.fileName = '';
                    this.fileSizeLabel = '';
                    this.pageCount = 0;
                    this.previewUrl = null;
                    this.errorMessage = '';
                    if (this.$refs.pdfInput) {
                        this.$refs.pdfInput.value = '';
                    }
                },

                scheduleRender() {
                    if (!this.rawPdfBytes) {
                        return;
                    }
                    clearTimeout(this.renderTimer);
                    this.renderTimer = setTimeout(() => this.renderPdf(), 180);
                },

                toWinAnsi(value) {
                    if (value === null || value === undefined) {
                        return '';
                    }
                    return String(value)
                        .replace(/[\u2018\u2019]/g, "'")
                        .replace(/[\u201C\u201D]/g, '"')
                        .replace(/[\u2013\u2014]/g, '-')
                        .replace(/\u2026/g, '...')
                        .replace(/[^\x20-\x7E\xA0-\xFF\n\r]/g, '');
                },

                stripPhonePrefix(value) {
                    const clean = this.toWinAnsi(value).trim();
                    if (!clean) return '';
                    return clean.replace(/^\(?\+?62[-\s]?21\)?\s*/i, '');
                },

                wrapTextLines(text, maxChars = 54) {
                    const normalized = this.toWinAnsi(text).replace(/\r\n/g, '\n');
                    const paragraphs = normalized.split('\n');
                    const lines = [];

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
                            } else if ((current.length + 1 + word.length) <= maxChars) {
                                current += ' ' + word;
                            } else {
                                lines.push(current);
                                current = word;
                            }
                        }
                        if (current) {
                            lines.push(current);
                        }
                    }

                    return lines;
                },

                async renderPdf() {
                    if (!this.rawPdfBytes) {
                        return;
                    }

                    this.isRendering = true;
                    this.errorMessage = '';

                    try {
                        const PDFLib = await ensurePdfLibLoaded();
                        const pdfDoc = await PDFLib.PDFDocument.load(this.rawPdfBytes);
                        const font = await pdfDoc.embedFont(PDFLib.StandardFonts.Helvetica);
                        const pages = pdfDoc.getPages();
                        const data = this.$wire.data || {};

                        const pageNumber = parseInt(data.page_number, 10) || 1;
                        const pageIdx = Math.max(0, Math.min(pages.length - 1, pageNumber - 1));
                        const page = pages[pageIdx];

                        const box = page.getCropBox() || { x: 0, y: 0, width: page.getWidth(), height: page.getHeight() };
                        const W = box.width;
                        const H = box.height;
                        const ox = box.x;
                        const oy = box.y;

                        const fontSize = Math.max(5, Math.min(18, parseFloat(data.font_size) || 8.5));
                        const ttdScale = Math.max(0.3, Math.min(2.5, (parseFloat(data.ttd_scale) || 100) / 100));
                        const offsetX = parseFloat(data.offset_x) || 0;
                        const offsetY = parseFloat(data.offset_y) || 0;
                        const black = PDFLib.rgb(0, 0, 0);
                        const white = PDFLib.rgb(1, 1, 1);

                        const pt = (rx, ryTop) => ({
                            x: ox + (rx * W) + offsetX,
                            y: oy + (H * (1 - ryTop)) + offsetY,
                        });

                        const drawText = (rx, ryTop, text, { size = fontSize, multiLine = false, maxChars = 54, lineGap = 9.5 } = {}) => {
                            const clean = this.toWinAnsi(text).trim();
                            if (!clean) return;

                            const pos = pt(rx, ryTop);
                            const lines = multiLine ? this.wrapTextLines(clean, maxChars) : [clean.replace(/\s*\n\s*/g, ' ')];

                            lines.forEach((line, idx) => {
                                if (!line) return;
                                page.drawText(line, {
                                    x: pos.x,
                                    y: pos.y - (idx * lineGap),
                                    size,
                                    font,
                                    color: black,
                                });
                            });
                        };

                        const drawCheck = (rx, ryTop, compact = false) => {
                            const c = pt(rx, ryTop);
                            if (compact) {
                                page.drawLine({
                                    start: { x: c.x - 3.5, y: c.y },
                                    end: { x: c.x - 1.0, y: c.y - 2.3 },
                                    thickness: 1.4,
                                    color: black,
                                });
                                page.drawLine({
                                    start: { x: c.x - 1.0, y: c.y - 2.3 },
                                    end: { x: c.x + 3.8, y: c.y + 2.8 },
                                    thickness: 1.4,
                                    color: black,
                                });
                                return;
                            }
                            page.drawLine({
                                start: { x: c.x - 4.0, y: c.y + 0.5 },
                                end: { x: c.x - 1.0, y: c.y - 3.0 },
                                thickness: 1.5,
                                color: black,
                            });
                            page.drawLine({
                                start: { x: c.x - 1.0, y: c.y - 3.0 },
                                end: { x: c.x + 4.5, y: c.y + 4.0 },
                                thickness: 1.5,
                                color: black,
                            });
                        };

                        const drawSigField = (rx, ryTop, text, baseSize, maxWidth) => {
                            const clean = this.toWinAnsi(text).trim().replace(/\s*\n\s*/g, ' ');
                            if (!clean) return;
                            let size = baseSize;
                            while (size > 4.0 && font.widthOfTextAtSize(clean, size) > maxWidth) {
                                size -= 0.2;
                            }
                            const pos = pt(rx, ryTop);
                            page.drawText(clean, {
                                x: pos.x,
                                y: pos.y,
                                size,
                                font,
                                color: black,
                            });
                        };

                        const drawSignatureImage = async (sig, centerRx, bottomRyTop) => {
                            if (!sig?.bytes) return;
                            const img = sig.kind === 'jpg'
                                ? await pdfDoc.embedJpg(sig.bytes)
                                : await pdfDoc.embedPng(sig.bytes);

                            const maxW = W * 0.145 * ttdScale;
                            const maxH = H * 0.055 * ttdScale;
                            const scale = Math.min(maxW / img.width, maxH / img.height);
                            const drawW = img.width * scale;
                            const drawH = img.height * scale;

                            const anchor = pt(centerRx, bottomRyTop);
                            page.drawImage(img, {
                                x: anchor.x - (drawW / 2),
                                y: anchor.y,
                                width: drawW,
                                height: drawH,
                            });
                        };

                        // 1. PENYEDIA LAYANAN
                        drawText(0.3426, 0.1483, data.penyedia_nama);
                        drawText(0.3426, 0.1769, data.penyedia_jabatan);
                        drawText(0.3426, 0.1981, data.penyedia_perusahaan);
                        drawText(0.3426, 0.2203, data.penyedia_alamat, { multiLine: true, maxChars: 54, lineGap: 9.0 });
                        drawText(0.3875, 0.2416, this.stripPhonePrefix(data.penyedia_telepon));
                        drawText(0.6990, 0.2416, this.stripPhonePrefix(data.penyedia_fax));
                        drawText(0.3426, 0.2624, data.penyedia_email);
                        if (data.penyedia_penanggung_jawab) {
                            drawCheck(0.5729, 0.2766, true);
                        }

                        // 2. PELANGGAN PENYEDIA LAYANAN
                        drawText(0.3426, 0.3419, data.pelanggan_nama);
                        drawText(0.3426, 0.3632, data.pelanggan_jabatan);
                        drawText(0.3426, 0.3852, data.pelanggan_perusahaan);
                        drawText(0.3426, 0.4080, data.pelanggan_alamat, { multiLine: true, maxChars: 54, lineGap: 9.0 });
                        drawText(0.3875, 0.4322, this.stripPhonePrefix(data.pelanggan_telepon));
                        drawText(0.6990, 0.4322, this.stripPhonePrefix(data.pelanggan_fax));
                        drawText(0.3426, 0.4529, data.pelanggan_email);
                        if (data.pelanggan_penanggung_jawab) {
                            drawCheck(0.5729, 0.4658, true);
                        }

                        // 3. DATA TEKNIS
                        const jenis = Array.isArray(data.jenis_cross_connect) ? data.jenis_cross_connect : [];
                        if (jenis.includes('UTP')) {
                            drawCheck(0.3858, 0.5357);
                        }
                        if (jenis.includes('FIBER')) {
                            drawCheck(0.5415, 0.5357);
                        }

                        const speedRaw = this.toWinAnsi(data.kecepatan_nilai).trim();
                        if (speedRaw) {
                            const speedUnit = this.toWinAnsi(data.kecepatan_satuan || '').trim();
                            const speedText = /\b(mbps|gbps)\b/i.test(speedRaw)
                                ? speedRaw
                                : (speedUnit ? `${speedRaw} ${speedUnit}` : speedRaw);

                            if (data.cover_speed_unit !== false) {
                                const maskPos = pt(0.3702, 0.5818);
                                page.drawRectangle({
                                    x: maskPos.x,
                                    y: maskPos.y,
                                    width: 55,
                                    height: 12,
                                    color: white,
                                });
                            }
                            drawText(0.3737, 0.5751, speedText);
                        }

                        const lokasi = Array.isArray(data.lokasi_instalasi) ? data.lokasi_instalasi : [];
                        if (lokasi.includes('IDC CYBER')) {
                            drawCheck(0.3858, 0.6066);
                        }
                        if (lokasi.includes('IDC Duren 3')) {
                            drawCheck(0.5415, 0.6066);
                        }
                        if (lokasi.includes('IDC#7')) {
                            drawCheck(0.6670, 0.6066);
                        }

                        drawText(0.3893, 0.6487, data.mmr_switch_otb);
                        drawText(0.3893, 0.6607, data.rack_switch_otb_port);
                        drawText(0.3893, 0.6834, data.tanggal_pelaksanaan);
                        drawText(0.3426, 0.7182, data.keterangan, { multiLine: true, maxChars: 54, lineGap: 9.5 });

                        // 4. PENANDA TANGAN (GAMBAR TTD + NAMA/JABATAN)
                        await drawSignatureImage(this.ttdPelanggan, 0.4792, 0.8430);
                        await drawSignatureImage(this.ttdPenyedia, 0.6903, 0.8430);

                        const sigSize = Math.max(5.0, fontSize - 2.5);
                        const maxSigTextWidth = W * 0.112;
                        drawSigField(0.4380, 0.8538, data.ttd_pelanggan_nama, sigSize, maxSigTextWidth);
                        drawSigField(0.4380, 0.8642, data.ttd_pelanggan_jabatan, sigSize, maxSigTextWidth);
                        drawSigField(0.6520, 0.8538, data.ttd_penyedia_nama, sigSize, maxSigTextWidth);
                        drawSigField(0.6520, 0.8642, data.ttd_penyedia_jabatan, sigSize, maxSigTextWidth);

                        const outBytes = await pdfDoc.save();
                        const blob = new Blob([outBytes], { type: 'application/pdf' });
                        const nextUrl = URL.createObjectURL(blob);

                        if (this.previewUrl) {
                            URL.revokeObjectURL(this.previewUrl);
                        }
                        this.previewUrl = nextUrl;
                    } catch (err) {
                        console.error(err);
                        this.errorMessage = 'Terjadi kesalahan saat memproses PDF: ' + (err?.message || 'unknown error');
                    } finally {
                        this.isRendering = false;
                    }
                },

                openInNewTab() {
                    if (!this.previewUrl) return;
                    window.open(this.previewUrl, '_blank');
                },

                downloadPdf() {
                    if (!this.previewUrl) return;
                    const base = (this.fileName || 'konfirmasi-cross-connect.pdf').replace(/\.pdf$/i, '');
                    const a = document.createElement('a');
                    a.href = this.previewUrl;
                    a.download = `${base}-terisi.pdf`;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                },
            };
        }
    </script>
</x-filament-panels::page>
