<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Status Gangguan Metro: {{ $record->nama_pelanggan }} &bull; SuperNOC</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --color-canvas: #fff3e7;
            --color-ink: #030302;
            --color-white: #ffffff;
            --color-linen: #f7f7f7;
            --color-cloud: #efefef;
            --color-ash: #e1e1e1;
            --color-stone: #bebbba;
            --color-graphite: #41413f;
            --color-mint: #9bd8a9;
            --color-marigold: #fde99b;
            --color-periwinkle: #b8caf5;
            --color-sky: #9ed4ef;
            --color-marine-sky: #164e72;
            --color-sky-tint: #e2f1f8;
            --color-papaya: #ff4500;

            --shadow-craft-xl: rgba(0, 0, 0, 0.01) 0px 50px 40px 0px, rgba(0, 0, 0, 0.02) 0px 50px 40px 0px, rgba(0, 0, 0, 0.05) 0px 20px 40px 0px, rgba(0, 0, 0, 0.08) 0px 3px 10px 0px;
            --shadow-craft-card: rgba(0, 0, 0, 0.04) 0px 24px 38px -8px, rgba(0, 0, 0, 0.02) 0px 4px 12px 0px;
            --shadow-craft-subtle: rgba(0, 0, 0, 0.06) 0px 1px 3px 0px, rgba(0, 0, 0, 0.04) 0px 1px 2px -1px;
        }

        body {
            background: linear-gradient(180deg, rgb(158, 212, 239) 0%, rgb(209, 238, 249) 100%);
            background: linear-gradient(in oklab, rgb(158, 212, 239) 0px, rgb(209, 238, 249) 100%);
            background-attachment: fixed;
            min-height: 100vh;
            color: var(--color-ink);
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            overflow-x: hidden;
        }

        .font-serif-headline {
            font-family: 'Lora', Georgia, Cambria, 'Times New Roman', serif;
            letter-spacing: -0.035em;
        }

        .font-mono-code {
            font-family: 'JetBrains Mono', monospace;
        }

        .shadow-craft-xl {
            box-shadow: var(--shadow-craft-xl);
        }

        .shadow-craft-card {
            box-shadow: var(--shadow-craft-card);
        }

        .shadow-craft-subtle {
            box-shadow: var(--shadow-craft-subtle);
        }
    </style>
</head>
<body class="min-h-screen flex flex-col selection:bg-[#fde99b] selection:text-[#030302] antialiased">

    <!-- Atmospheric Collage Accents -->
    <div class="fixed inset-0 pointer-events-none overflow-hidden z-0">
        <div class="absolute -top-16 -right-16 w-72 sm:w-96 h-72 sm:h-96 rounded-full bg-white/40 blur-3xl"></div>
        <div class="absolute top-1/3 -left-20 w-64 sm:w-80 h-64 sm:h-80 rounded-full bg-[#b8caf5]/35 blur-3xl"></div>
        <div class="absolute bottom-10 right-10 w-72 sm:w-96 h-72 sm:h-96 rounded-full bg-white/30 blur-3xl"></div>
    </div>

    <!-- Sticky Navigation Header -->
    <header class="sticky top-0 z-40 bg-white/80 backdrop-blur-md border-b border-white/40 shadow-xs">
        <div class="max-w-5xl mx-auto px-3.5 sm:px-6 h-16 sm:h-18 py-2.5 sm:py-3.5 flex items-center justify-between gap-2">
            <div class="flex items-center space-x-2.5 sm:space-x-3.5 min-w-0">
                <!-- Brand Badge / Logo Pill -->
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-2xl bg-[#030302] text-white flex items-center justify-center shrink-0 shadow-sm">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5 text-[#fde99b]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12.55a11 11 0 0 1 14.08 0"></path>
                        <path d="M1.42 9a16 16 0 0 1 21.16 0"></path>
                        <path d="M8.53 16.11a6 6 0 0 1 6.95 0"></path>
                        <circle cx="12" cy="20" r="1"></circle>
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center space-x-1.5 sm:space-x-2">
                        <span class="font-bold text-sm sm:text-base tracking-tight text-[#030302] truncate">SuperNOC</span>
                        <span class="text-[10px] sm:text-[11px] font-semibold px-2 sm:px-2.5 py-0.5 rounded-full bg-[#164e72] text-white shrink-0">
                            Incident Tracker
                        </span>
                    </div>
                    <p class="text-[10px] sm:text-[11px] text-[#41413f] truncate">Network Operations Center &bull; Layanan Metro-E</p>
                </div>
            </div>

            <!-- Top Pill Actions -->
            <div class="flex items-center space-x-1.5 sm:space-x-2 shrink-0">
                <button onclick="window.location.reload();" 
                    title="Perbarui Halaman"
                    class="inline-flex items-center space-x-1 sm:space-x-1.5 px-3 sm:px-4 py-1.5 sm:py-2 text-xs font-semibold rounded-full bg-white hover:bg-[#f7f7f7] text-[#030302] border border-[#e1e1e1] shadow-craft-subtle transition active:scale-95">
                    <svg class="w-3.5 h-3.5 text-[#41413f]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.19"/>
                    </svg>
                    <span class="hidden sm:inline">Perbarui</span>
                </button>

                <button onclick="copyCurrentUrl();" 
                    id="btn-copy-url"
                    title="Salin Tautan Halaman Ini"
                    class="inline-flex items-center space-x-1 sm:space-x-1.5 px-3 sm:px-4 py-1.5 sm:py-2 text-xs font-semibold rounded-full bg-[#030302] hover:bg-[#41413f] text-white shadow-sm transition active:scale-95">
                    <svg class="w-3.5 h-3.5 text-[#fde99b]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                        <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                    </svg>
                    <span id="copy-text">Salin Tautan</span>
                </button>
            </div>
        </div>
    </header>

    <main class="relative z-10 flex-1 max-w-5xl w-full mx-auto px-3.5 sm:px-6 py-5 sm:py-10 space-y-5 sm:space-y-8">

        <!-- HERO INCIDENT BANNER -->
        @if ($record->isOpen())
            <!-- STATUS: ACTIVE INCIDENT (OPEN) -->
            <div class="relative bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-7 md:p-9 border border-white/60 shadow-craft-card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#efefef] pb-4 sm:pb-5">
                    <div class="flex items-center space-x-2">
                        <span class="inline-flex items-center space-x-1.5 px-3 sm:px-3.5 py-1 sm:py-1.5 rounded-full bg-[#fde99b] text-[#030302] text-[11px] sm:text-xs font-bold tracking-wide">
                            <span class="w-2 h-2 rounded-full bg-[#ff4500] animate-ping"></span>
                            <span>SEDANG DALAM PENANGANAN</span>
                        </span>
                    </div>
                </div>

                <!-- Literary Headline in Lora Serif -->
                <div class="pt-5 sm:pt-6 space-y-2 sm:space-y-3">
                    <span class="text-[11px] sm:text-xs uppercase tracking-widest text-[#164e72] font-bold block">Laporan Gangguan Sirkit Metro</span>
                    <h1 class="text-xl sm:text-3xl md:text-4xl font-normal font-serif-headline text-[#030302] leading-snug sm:leading-tight break-words">
                        Pemulihan Link Metro &bull; <span class="italic text-[#030302] border-b-2 border-[#164e72] pb-0.5">{{ $record->nama_pelanggan }}</span>
                    </h1>
                    <p class="text-xs sm:text-sm md:text-base text-[#41413f] leading-relaxed max-w-3xl pt-1">
                        Tim Network Operations Center (NOC) bersama teknisi vendor <strong class="text-[#030302] font-semibold">{{ $record->nama_metro }}</strong> sedang aktif melakukan tindakan perbaikan dan investigasi di lapangan. Kami memastikan link Anda kembali pulih dengan kualitas terbaik.
                    </p>
                </div>

                <!-- Tactical Metrics (Deep Marine Sky #164e72) -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5 sm:gap-3.5 pt-5 sm:pt-6">
                    <div class="bg-[#164e72] rounded-xl sm:rounded-2xl p-3 sm:p-4 text-white shadow-sm flex flex-col justify-between">
                        <span class="text-[10px] sm:text-[11px] font-medium text-sky-100 block">Waktu Mulai Gangguan</span>
                        <span class="text-xs sm:text-sm font-bold text-white mt-1 block break-words leading-tight">
                            {{ $record->started_at?->format('d M Y, H:i') }} WIB
                        </span>
                    </div>

                    <div class="bg-[#164e72] rounded-xl sm:rounded-2xl p-3 sm:p-4 text-white shadow-sm flex flex-col justify-between">
                        <span class="text-[10px] sm:text-[11px] font-medium text-sky-100 block">Durasi Gangguan</span>
                        <span class="text-xs sm:text-sm font-bold text-[#fde99b] mt-1 block break-words leading-tight">
                            {{ $record->duration_string }}
                        </span>
                    </div>

                    <div class="bg-[#164e72] rounded-xl sm:rounded-2xl p-3 sm:p-4 text-white shadow-sm flex flex-col justify-between">
                        <span class="text-[10px] sm:text-[11px] font-medium text-sky-100 block">Vendor Metro</span>
                        <span class="text-xs sm:text-sm font-bold text-white mt-1 block break-words leading-tight">
                            {{ $record->nama_metro }}
                        </span>
                    </div>

                    <div class="bg-[#164e72] rounded-xl sm:rounded-2xl p-3 sm:p-4 text-white shadow-sm flex flex-col justify-between">
                        <span class="text-[10px] sm:text-[11px] font-medium text-sky-100 block">Status Interval 30m</span>
                        <div class="text-xs sm:text-sm font-bold {{ $record->is_followed_up ? 'text-white' : 'text-[#fde99b]' }} mt-1 flex items-center gap-1.5 leading-tight">
                            @if ($record->is_followed_up)
                                <svg class="w-4 h-4 text-[#9bd8a9] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                                <span>Terupdate</span>
                            @else
                                <span>Menunggu Update</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @else
            <!-- STATUS: RESOLVED INCIDENT (CLOSED) -->
            <div class="relative bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-7 md:p-9 border border-white/60 shadow-craft-card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#efefef] pb-4 sm:pb-5">
                    <div class="inline-flex items-center space-x-1.5 px-3 sm:px-3.5 py-1 sm:py-1.5 rounded-full bg-[#9bd8a9] text-[#030302] text-[11px] sm:text-xs font-bold tracking-wide">
                        <svg class="w-3.5 h-3.5 text-[#030302] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        <span>GANGGUAN TELAH SELESAI (RESOLVED)</span>
                    </div>
                </div>

                <div class="pt-5 sm:pt-6 space-y-2 sm:space-y-3">
                    <span class="text-[11px] sm:text-xs uppercase tracking-widest text-[#164e72] font-bold block">Laporan Penyelesaian Gangguan</span>
                    <h1 class="text-xl sm:text-3xl md:text-4xl font-normal font-serif-headline text-[#030302] leading-snug sm:leading-tight break-words">
                        Layanan Metro Kembali Normal &bull; <span class="italic text-[#030302] border-b-2 border-[#9bd8a9] pb-0.5">{{ $record->nama_pelanggan }}</span>
                    </h1>
                    <p class="text-xs sm:text-sm md:text-base text-[#41413f] leading-relaxed max-w-3xl pt-1">
                        Kendala sirkit metro telah berhasil diselesaikan oleh tim teknisi. Seluruh pengujian koneksi, throughput trafik, dan ping stability menunjukkan bahwa link telah beroperasi normal kembali.
                    </p>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5 sm:gap-3.5 pt-5 sm:pt-6">
                    <div class="bg-[#164e72] rounded-xl sm:rounded-2xl p-3 sm:p-4 text-white shadow-sm flex flex-col justify-between">
                        <span class="text-[10px] sm:text-[11px] font-medium text-sky-100 block">Waktu Mulai Gangguan</span>
                        <span class="text-xs sm:text-sm font-bold text-white mt-1 block break-words leading-tight">
                            {{ $record->started_at?->format('d M Y, H:i') }} WIB
                        </span>
                    </div>

                    <div class="bg-[#164e72] rounded-xl sm:rounded-2xl p-3 sm:p-4 text-white shadow-sm flex flex-col justify-between">
                        <span class="text-[10px] sm:text-[11px] font-medium text-sky-100 block">Waktu Selesai (Closed)</span>
                        <span class="text-xs sm:text-sm font-bold text-white mt-1 block break-words leading-tight">
                            {{ $record->closed_at?->format('d M Y, H:i') }} WIB
                        </span>
                    </div>

                    <div class="bg-[#164e72] rounded-xl sm:rounded-2xl p-3 sm:p-4 text-white shadow-sm flex flex-col justify-between">
                        <span class="text-[10px] sm:text-[11px] font-medium text-sky-100 block">Total Durasi Penanganan</span>
                        <span class="text-xs sm:text-sm font-bold text-[#fde99b] mt-1 block break-words leading-tight">
                            {{ $record->duration_string }}
                        </span>
                    </div>

                    <div class="bg-[#164e72] rounded-xl sm:rounded-2xl p-3 sm:p-4 text-white shadow-sm flex flex-col justify-between">
                        <span class="text-[10px] sm:text-[11px] font-medium text-sky-100 block">Status Notifikasi</span>
                        <span class="text-xs sm:text-sm font-bold text-sky-100 mt-1 block leading-tight">
                            Nonaktif (Closed)
                        </span>
                    </div>
                </div>

                @if ($record->closing_notes)
                    <div class="mt-5 sm:mt-6 bg-[#f7f7f7] rounded-xl sm:rounded-2xl p-4 sm:p-5 border border-[#e1e1e1] space-y-2">
                        <div class="flex items-center space-x-2">
                            <span class="px-2.5 py-0.5 rounded-full bg-[#9bd8a9] text-[#030302] text-[10px] font-bold uppercase tracking-wider">
                                Catatan Resmi RFO
                            </span>
                            <span class="text-xs text-[#41413f]">Solusi & Penyelesaian Gangguan:</span>
                        </div>
                        <p class="text-xs sm:text-sm text-[#030302] leading-relaxed whitespace-pre-line font-medium break-words">
                            {{ $record->closing_notes }}
                        </p>
                        @if ($record->closed_by)
                            <div class="text-[11px] text-[#41413f] pt-1.5 border-t border-[#e1e1e1]">
                                Diverifikasi oleh: <strong class="text-[#030302]">{{ $record->closed_by }}</strong> (Tim NOC SuperNOC)
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        <!-- TAHAPAN PENANGANAN (STEPPER) -->
        <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-7 border border-white/60 shadow-craft-card space-y-3.5 sm:space-y-4">
            <div class="flex flex-col xs:flex-row xs:items-center justify-between gap-1">
                <h2 class="text-base sm:text-xl font-normal font-serif-headline text-[#030302]">
                    Tahapan Penanganan & Pemulihan Sirkit
                </h2>
                <span class="text-[11px] sm:text-xs text-[#41413f]">4 Langkah Standar NOC</span>
            </div>

            @php
                $isClosed = $record->isClosed();
                $isFollowedUp = $record->is_followed_up || $record->logs->where('action_type', 'followed_up')->count() > 0;
            @endphp

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3.5">
                <!-- Step 1 -->
                <div class="bg-[#f7f7f7] rounded-xl sm:rounded-2xl p-3.5 sm:p-4 border border-[#e1e1e1] space-y-1 sm:space-y-1.5">
                    <div class="flex items-center space-x-2">
                        <span class="w-6 h-6 rounded-full bg-[#9bd8a9] text-[#030302] flex items-center justify-center shrink-0 shadow-xs">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                        </span>
                        <span class="text-xs font-bold text-[#030302]">1. Laporan Masuk</span>
                    </div>
                    <p class="text-[11px] text-[#41413f] leading-snug">Gangguan terdeteksi & tiket investigasi dibuat.</p>
                </div>

                <!-- Step 2 -->
                <div class="bg-[#f7f7f7] rounded-xl sm:rounded-2xl p-3.5 sm:p-4 border {{ $isFollowedUp || $isClosed ? 'border-[#e1e1e1]' : 'border-[#fde99b] bg-[#fde99b]/25' }} space-y-1 sm:space-y-1.5">
                    <div class="flex items-center space-x-2">
                        @if ($isFollowedUp || $isClosed)
                            <span class="w-6 h-6 rounded-full bg-[#9bd8a9] text-[#030302] flex items-center justify-center shrink-0 shadow-xs">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                            </span>
                            <span class="text-xs font-bold text-[#030302]">2. Investigasi NOC</span>
                        @else
                            <span class="w-6 h-6 rounded-full bg-[#fde99b] text-[#030302] flex items-center justify-center text-xs font-bold shrink-0">2</span>
                            <span class="text-xs font-bold text-[#030302]">2. Investigasi NOC</span>
                        @endif
                    </div>
                    <p class="text-[11px] text-[#41413f] leading-snug">Pemeriksaan core kabel optik & koordinasi vendor.</p>
                </div>

                <!-- Step 3 -->
                <div class="bg-[#f7f7f7] rounded-xl sm:rounded-2xl p-3.5 sm:p-4 border {{ $isClosed ? 'border-[#e1e1e1]' : ($isFollowedUp ? 'border-[#b8caf5] bg-[#b8caf5]/25' : 'border-[#e1e1e1]') }} space-y-1 sm:space-y-1.5">
                    <div class="flex items-center space-x-2">
                        @if ($isClosed)
                            <span class="w-6 h-6 rounded-full bg-[#9bd8a9] text-[#030302] flex items-center justify-center shrink-0 shadow-xs">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                            </span>
                            <span class="text-xs font-bold text-[#030302]">3. Perbaikan Lapangan</span>
                        @elseif ($isFollowedUp)
                            <span class="w-6 h-6 rounded-full bg-[#164e72] text-white flex items-center justify-center text-xs font-bold shrink-0">3</span>
                            <span class="text-xs font-bold text-[#164e72]">3. Perbaikan Lapangan</span>
                        @else
                            <span class="w-6 h-6 rounded-full bg-[#efefef] text-[#bebbba] flex items-center justify-center text-xs font-semibold shrink-0">3</span>
                            <span class="text-xs font-medium text-[#bebbba]">3. Perbaikan Lapangan</span>
                        @endif
                    </div>
                    <p class="text-[11px] text-[#41413f] leading-snug">Splicing core kabel FO / perbaikan teknisi vendor.</p>
                </div>

                <!-- Step 4 -->
                <div class="bg-[#f7f7f7] rounded-xl sm:rounded-2xl p-3.5 sm:p-4 border {{ $isClosed ? 'border-[#9bd8a9] bg-[#9bd8a9]/25' : 'border-[#e1e1e1]' }} space-y-1 sm:space-y-1.5">
                    <div class="flex items-center space-x-2">
                        @if ($isClosed)
                            <span class="w-6 h-6 rounded-full bg-[#9bd8a9] text-[#030302] flex items-center justify-center shrink-0 shadow-xs">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                            </span>
                            <span class="text-xs font-bold text-[#030302]">4. Selesai & Normal</span>
                        @else
                            <span class="w-6 h-6 rounded-full bg-[#efefef] text-[#bebbba] flex items-center justify-center text-xs font-semibold shrink-0">4</span>
                            <span class="text-xs font-medium text-[#bebbba]">4. Selesai & Normal</span>
                        @endif
                    </div>
                    <p class="text-[11px] text-[#41413f] leading-snug">Verifikasi kestabilan link & penutupan tiket.</p>
                </div>
            </div>
        </div>

        <!-- UPDATE TERKINI DARI TIM NOC (DEEP MARINE SKY #164e72 HERO QUOTE CARD) -->
        <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-7 md:p-8 border border-white/60 shadow-craft-card space-y-3.5 sm:space-y-4">
            <div class="flex flex-col xs:flex-row xs:items-center justify-between gap-2 border-b border-[#efefef] pb-3 sm:pb-4">
                <div class="flex items-center space-x-2.5">
                    <span class="w-3 h-3 rounded-full bg-[#164e72] shrink-0"></span>
                    <h2 class="text-base sm:text-xl font-normal font-serif-headline text-[#030302]">
                        Perkembangan Terkini dari Tim Penanganan
                    </h2>
                </div>
                <div class="text-[11px] sm:text-xs text-[#164e72] bg-[#e2f1f8] px-3 py-1 rounded-full border border-[#bfe2f5] font-semibold shrink-0 self-start xs:self-auto">
                    @if ($record->last_follow_up_at)
                        Update: <strong>{{ $record->last_follow_up_at->diffForHumans() }}</strong> ({{ $record->last_follow_up_at->format('H:i') }} WIB)
                    @else
                        Menunggu update pertama
                    @endif
                </div>
            </div>

            <!-- Stylized Quote Box in Deep Marine Sky #164e72 -->
            <div class="bg-[#164e72] text-white rounded-xl sm:rounded-2xl p-4 sm:p-7 shadow-sm relative overflow-hidden">
                <div class="absolute -right-10 -bottom-10 w-40 h-40 bg-white/10 rounded-full blur-xl pointer-events-none"></div>

                @if ($record->last_follow_up_note)
                    <blockquote class="text-sm sm:text-base md:text-lg font-serif-headline text-white leading-relaxed italic relative z-10 break-words">
                        "{{ $record->last_follow_up_note }}"
                    </blockquote>
                @else
                    <p class="text-xs sm:text-sm md:text-base text-sky-100 leading-relaxed italic relative z-10 break-words">
                        Tim NOC telah berkoordinasi langsung dengan provider <strong class="text-white">{{ $record->nama_metro }}</strong>. Tim teknisi saat ini dalam tahap investigasi dan pengecekan jalur fisik. Update perkembangan berikutnya akan dicatat secara berkala.
                    </p>
                @endif

                @if ($record->last_follow_up_by)
                    <div class="mt-3.5 sm:mt-4 pt-3 border-t border-white/20 flex items-center space-x-2 text-[11px] sm:text-xs text-sky-100 relative z-10">
                        <span class="w-5 h-5 rounded-full bg-white text-[#164e72] flex items-center justify-center text-[10px] font-black shrink-0">N</span>
                        <span class="truncate">Diperbarui oleh: <strong class="text-white">{{ $record->last_follow_up_by }}</strong> &bull; NOC Technical Support</span>
                    </div>
                @endif
            </div>
        </div>

        <!-- SPESIFIKASI SIRKIT & DETAIL LAYANAN -->
        <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-7 md:p-8 border border-white/60 shadow-craft-card space-y-4 sm:space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#efefef] pb-3 sm:pb-4">
                <h2 class="text-base sm:text-xl font-normal font-serif-headline text-[#030302]">
                    Spesifikasi Sirkit & Detail Layanan
                </h2>
                <span class="text-xs text-[#164e72] font-mono-code bg-[#e2f1f8] px-2.5 py-1 rounded-full border border-[#bfe2f5] break-all">
                    ID: {{ $record->id_metro ?: '-' }}
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 sm:gap-4 text-xs">
                <div class="bg-[#f7f7f7] p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-[#e1e1e1] space-y-1">
                    <span class="text-[#41413f] block text-[11px]">Nama Pelanggan</span>
                    <span class="font-bold text-[#030302] text-xs sm:text-sm block break-words">{{ $record->nama_pelanggan }}</span>
                </div>

                <div class="bg-[#f7f7f7] p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-[#e1e1e1] space-y-1">
                    <span class="text-[#41413f] block text-[11px]">Vendor / Provider Metro</span>
                    <span class="font-bold text-[#164e72] text-xs sm:text-sm block break-words">{{ $record->nama_metro }}</span>
                </div>

                <div class="bg-[#f7f7f7] p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-[#e1e1e1] space-y-1">
                    <span class="text-[#41413f] block text-[11px]">ID Metro / Circuit ID</span>
                    <span class="font-mono-code font-bold text-[#030302] text-xs sm:text-sm block break-all">
                        {{ $record->id_metro ?: '-' }}
                    </span>
                </div>

                <div class="bg-[#f7f7f7] p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-[#e1e1e1] space-y-1">
                    <span class="text-[#41413f] block text-[11px]">Nomor Tiket Provider</span>
                    <span class="font-mono-code font-semibold text-[#030302] block break-all">
                        {{ $record->nomor_tiket ?: '-' }}
                    </span>
                </div>

                <div class="bg-[#f7f7f7] p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-[#e1e1e1] space-y-1">
                    <span class="text-[#41413f] block text-[11px]">Site / Lokasi Penempatan</span>
                    <span class="font-medium text-[#030302] block break-words leading-relaxed">
                        {{ $record->site_metro ?: '-' }}
                    </span>
                </div>

                <div class="bg-[#f7f7f7] p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-[#e1e1e1] space-y-1">
                    <span class="text-[#41413f] block text-[11px]">Waktu Mulai Gangguan</span>
                    <span class="font-medium text-[#030302] block break-words">
                        {{ $record->started_at?->format('d/m/Y H:i') }} WIB
                    </span>
                </div>

                <div class="col-span-1 sm:col-span-2 lg:col-span-3 bg-[#f7f7f7] p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-[#e1e1e1] space-y-1">
                    <span class="text-[#41413f] block text-[11px] font-semibold">Deskripsi Kendala / Indikasi Awal:</span>
                    <p class="text-[#030302] whitespace-pre-line leading-relaxed font-normal break-words text-xs sm:text-sm">
                        {{ $record->deskripsi_kendala ?: 'Tidak ada detail kendala' }}
                    </p>
                </div>
            </div>
        </div>

        <!-- TIMELINE RIWAYAT AKTIVITAS & PERKEMBANGAN -->
        <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-7 md:p-8 border border-white/60 shadow-craft-card space-y-4 sm:space-y-5">
            <div class="flex items-center justify-between border-b border-[#efefef] pb-3 sm:pb-4">
                <h2 class="text-base sm:text-xl font-normal font-serif-headline text-[#030302]">
                    Riwayat Perkembangan & Penanganan
                </h2>
                <span class="text-[11px] sm:text-xs text-[#164e72] bg-[#e2f1f8] px-3 py-1 rounded-full border border-[#bfe2f5] font-semibold">
                    {{ $record->logs->count() }} Catatan
                </span>
            </div>

            @if ($record->logs->isEmpty())
                <div class="text-center py-6 sm:py-8 text-[#bebbba] text-xs">
                    Belum ada riwayat aktivitas penanganan yang tercatat.
                </div>
            @else
                <div class="relative pl-6 sm:pl-7 space-y-4 sm:space-y-6 before:content-[''] before:absolute before:left-2 sm:before:left-2.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-[#e1e1e1]">
                    @foreach ($record->logs as $log)
                        <div class="relative text-xs">
                            <!-- Bullet -->
                            <div class="absolute -left-6 sm:-left-7 top-1 w-4 h-4 sm:w-5 sm:h-5 rounded-full border-2 border-white 
                                @if ($log->action_type === 'followed_up') bg-[#164e72] 
                                @elseif ($log->action_type === 'closed') bg-[#ff4500] 
                                @elseif ($log->action_type === 'notification_sent') bg-[#fde99b] 
                                @else bg-[#9bd8a9] @endif shadow-sm">
                            </div>

                            <div class="bg-[#f7f7f7] p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-[#e1e1e1] space-y-1 sm:space-y-1.5 hover:bg-[#efefef] transition">
                                <div class="flex flex-wrap items-center justify-between gap-1">
                                    <span class="font-bold text-xs text-[#030302] break-words">
                                        {{ $log->action_label }}
                                    </span>
                                    <span class="text-[10px] sm:text-[11px] text-[#41413f] font-mono-code">{{ $log->created_at->format('d/m/Y H:i') }} WIB</span>
                                </div>

                                <p class="text-[#030302] leading-relaxed break-words text-xs">{{ $log->notes }}</p>

                                @if ($log->user_name)
                                    <div class="text-[10px] sm:text-[11px] text-[#41413f] pt-0.5 truncate">
                                        Petugas: <strong class="text-[#030302]">{{ $log->user_name }}</strong>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- CONTACT HELPDESK & SUPPORT INFO -->
        <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-7 border border-white/60 shadow-craft-card text-xs text-[#41413f] space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <span class="font-bold text-sm sm:text-base text-[#030302] block">Butuh Bantuan Langsung dari NOC?</span>
                    <p class="text-[#41413f] max-w-lg leading-relaxed text-[11px] sm:text-xs">
                        Tim Helpdesk & Network Operations Center (NOC) kami bersiaga 24 jam sehari, 7 hari seminggu untuk mendampingi kelancaran koneksi Anda.
                    </p>
                </div>
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full sm:w-auto">
                    <a href="https://wa.me/6281272727953" target="_blank" 
                        class="inline-flex items-center justify-center space-x-2 px-5 py-2.5 rounded-full bg-[#030302] hover:bg-[#41413f] text-white font-semibold transition shadow-sm w-full sm:w-auto text-center active:scale-95">
                        <svg class="w-4 h-4 fill-current text-[#9bd8a9] shrink-0" viewBox="0 0 24 24">
                            <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.007c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.275.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.099.824zm-3.423-14.416c-6.627 0-12 5.373-12 12 0 2.159.57 4.186 1.564 5.938l-1.636 5.975 6.136-1.61c1.706.93 3.666 1.458 5.751 1.458 6.627 0 12-5.373 12-12 0-6.627-5.373-12-12-12z"/>
                        </svg>
                        <span>WhatsApp NOC</span>
                    </a>

                    <a href="mailto:noc@gmdp.net.id" 
                        class="inline-flex items-center justify-center space-x-2 px-5 py-2.5 rounded-full bg-white hover:bg-[#f7f7f7] text-[#030302] border border-[#e1e1e1] font-semibold transition w-full sm:w-auto text-center active:scale-95">
                        <svg class="w-4 h-4 text-[#41413f] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                            <polyline points="22,6 12,13 2,6"></polyline>
                        </svg>
                        <span>Email NOC</span>
                    </a>
                </div>
            </div>
        </div>

    </main>

    <!-- Footer -->
    <footer class="mt-auto border-t border-white/50 bg-white/70 backdrop-blur py-5 sm:py-6 text-center text-[11px] sm:text-xs text-[#41413f]">
        <div class="max-w-5xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-2">
            <span>&copy; {{ date('Y') }} SuperNOC &bull; PT Global Media Data Prima. Hak cipta dilindungi.</span>
            <span class="text-[#41413f]">Sistem Monitoring Terpadu Gangguan Sirkit Metro-E</span>
        </div>
    </footer>

    <!-- Copy URL Script -->
    <script>
        function copyCurrentUrl() {
            const currentUrl = window.location.href;
            navigator.clipboard.writeText(currentUrl).then(() => {
                const copyText = document.getElementById('copy-text');
                const btn = document.getElementById('btn-copy-url');
                const originalText = copyText.innerText;

                copyText.innerText = 'Tautan Tersalin!';
                btn.classList.add('bg-[#9bd8a9]', 'text-[#030302]');
                btn.classList.remove('bg-[#030302]', 'text-white');

                setTimeout(() => {
                    copyText.innerText = originalText;
                    btn.classList.remove('bg-[#9bd8a9]', 'text-[#030302]');
                    btn.classList.add('bg-[#030302]', 'text-white');
                }, 2500);
            }).catch(err => {
                console.error('Failed to copy: ', err);
            });
        }
    </script>

</body>
</html>
