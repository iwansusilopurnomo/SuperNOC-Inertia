<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>Status & Dokumen Permintaan Barang &bull; {{ $record->nama_pembuat }} - SuperNOC</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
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
            letter-spacing: -0.03em;
        }

        .font-mono-code {
            font-family: 'JetBrains Mono', monospace;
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

    @php
        $isApproved = $record->isFullyApproved();
        $isRejected = $record->isRejected();
        $approvals = $record->approval_data ?? [];
        $totalPIC = count($approvals);
        $approvedCount = 0;
        foreach($approvals as $a) {
            if (($a['status'] ?? '') === 'approved') $approvedCount++;
        }
    @endphp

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
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-2xl bg-[#030302] text-white flex items-center justify-center shrink-0 shadow-sm">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5 text-[#fde99b]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                        <polyline points="10 9 9 9 8 9"></polyline>
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center space-x-1.5 sm:space-x-2">
                        <span class="font-bold text-sm sm:text-base tracking-tight text-[#030302] truncate">SuperNOC</span>
                        <span class="text-[10px] sm:text-[11px] font-semibold px-2 sm:px-2.5 py-0.5 rounded-full bg-[#164e72] text-white shrink-0">
                            Status Dokumen
                        </span>
                    </div>
                    <p class="text-[10px] sm:text-[11px] text-[#41413f] truncate">Permintaan Barang &bull; {{ $record->nama_pembuat }}</p>
                </div>
            </div>

            <!-- Top Pill Actions -->
            <div class="flex items-center space-x-1.5 sm:space-x-2 shrink-0">
                <button onclick="window.location.reload();" 
                    title="Perbarui Status Halaman"
                    class="inline-flex items-center space-x-1 sm:space-x-1.5 px-3 sm:px-4 py-1.5 sm:py-2 text-xs font-semibold rounded-full bg-white hover:bg-[#f7f7f7] text-[#030302] border border-[#e1e1e1] shadow-craft-subtle transition active:scale-95">
                    <svg class="w-3.5 h-3.5 text-[#41413f]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.19"/>
                    </svg>
                    <span class="hidden sm:inline">Perbarui</span>
                </button>

                <a href="{{ url('/form-permintaan-barang') }}" 
                    title="Buat Order Baru"
                    class="inline-flex items-center space-x-1 sm:space-x-1.5 px-3 sm:px-4 py-1.5 sm:py-2 text-xs font-semibold rounded-full bg-[#030302] hover:bg-[#41413f] text-white shadow-sm transition active:scale-95">
                    <span class="text-[#fde99b]">+</span>
                    <span>Order Baru</span>
                </a>
            </div>
        </div>
    </header>

    <main class="relative z-10 flex-1 max-w-5xl w-full mx-auto px-3.5 sm:px-6 py-5 sm:py-8 space-y-5 sm:space-y-6">

        <!-- Flash Alert Messages -->
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-[#9bd8a9]/30 border border-[#9bd8a9] text-[#030302] text-xs flex items-center space-x-2 shadow-xs">
                <svg class="w-4 h-4 text-[#164e72] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
        @endif
        @if(session('warning'))
            <div class="p-4 rounded-2xl bg-[#fde99b]/40 border border-[#fde99b] text-[#030302] text-xs flex items-center space-x-2 shadow-xs">
                <svg class="w-4 h-4 text-[#ff4500] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <span class="font-medium">{{ session('warning') }}</span>
            </div>
        @endif

        <!-- HERO STATUS CARD -->
        <div class="relative bg-white rounded-2xl sm:rounded-3xl p-5 sm:p-8 md:p-9 border border-white/60 shadow-craft-card overflow-hidden space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#efefef] pb-4 sm:pb-5">
                <div class="flex items-center space-x-2">
                    @if($isApproved)
                        <span class="inline-flex items-center space-x-1.5 px-3 sm:px-3.5 py-1 sm:py-1.5 rounded-full bg-[#9bd8a9] text-[#030302] text-[11px] sm:text-xs font-bold tracking-wide">
                            <span>✓</span>
                            <span>DISETUJUI PENUH (RESMI TERBIT)</span>
                        </span>
                    @elseif($isRejected)
                        <span class="inline-flex items-center space-x-1.5 px-3 sm:px-3.5 py-1 sm:py-1.5 rounded-full bg-[#ff4500] text-white text-[11px] sm:text-xs font-bold tracking-wide">
                            <span>✕</span>
                            <span>DITOLAK OLEH PIC</span>
                        </span>
                    @else
                        <span class="inline-flex items-center space-x-1.5 px-3 sm:px-3.5 py-1 sm:py-1.5 rounded-full bg-[#fde99b] text-[#030302] text-[11px] sm:text-xs font-bold tracking-wide">
                            <span class="w-2 h-2 rounded-full bg-[#ff4500] animate-ping"></span>
                            <span>MENUNGGU APPROVAL ({{ $approvedCount }}/{{ $totalPIC }} PIC)</span>
                        </span>
                    @endif
                </div>

                <div class="text-[11px] font-mono-code text-[#41413f]">
                    Surat: <strong class="text-[#030302]">{{ $record->nomor_surat ?: '-' }}</strong>
                </div>
            </div>

            <!-- Headline -->
            <div class="space-y-2">
                <span class="text-[11px] sm:text-xs uppercase tracking-widest text-[#164e72] font-bold block">Dokumen Formulir Permintaan Barang</span>
                <h1 class="text-xl sm:text-3xl font-normal font-serif-headline text-[#030302] leading-tight break-words">
                    Permintaan Barang &bull; <span class="italic text-[#030302] border-b-2 border-[#164e72] pb-0.5">{{ $record->nama_pembuat }}</span>
                </h1>
                <p class="text-xs sm:text-sm text-[#41413f] leading-relaxed max-w-3xl pt-1">
                    Departemen <strong class="text-[#030302]">{{ $record->departemen }}</strong> &bull; Lokasi <strong class="text-[#030302]">{{ $record->lokasi }}</strong> &bull; Diajukan pada <strong class="text-[#030302]">{{ $record->formatted_tanggal }}</strong>
                </p>
            </div>

            <!-- Tactical Metrics Card (Deep Marine Sky #164e72) -->
            <div class="bg-[#164e72] text-white p-4 sm:p-5 rounded-xl sm:rounded-2xl shadow-sm text-xs space-y-2.5">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="border-b sm:border-b-0 sm:border-r border-sky-400/20 pb-2 sm:pb-0 sm:pr-2">
                        <span class="text-sky-200 text-[10px] uppercase font-semibold block">Pembuat</span>
                        <strong class="text-white text-xs sm:text-sm">{{ $record->nama_pembuat }}</strong>
                    </div>
                    <div class="border-b sm:border-b-0 sm:border-r border-sky-400/20 pb-2 sm:pb-0 sm:pr-2">
                        <span class="text-sky-200 text-[10px] uppercase font-semibold block">Departemen & Lokasi</span>
                        <strong class="text-white text-xs sm:text-sm">{{ $record->departemen }} &bull; {{ $record->lokasi }}</strong>
                    </div>
                    <div class="border-b sm:border-b-0 sm:border-r border-sky-400/20 pb-2 sm:pb-0 sm:pr-2">
                        <span class="text-sky-200 text-[10px] uppercase font-semibold block">Total Item Barang</span>
                        <strong class="text-white text-xs sm:text-sm">{{ count($record->items ?? []) }} Item</strong>
                    </div>
                    <div>
                        <span class="text-sky-200 text-[10px] uppercase font-semibold block">Grand Total</span>
                        <strong class="text-[#fde99b] text-xs sm:text-sm font-mono-code">{{ $record->formatted_grand_total }}</strong>
                    </div>
                </div>
            </div>

            <!-- Action Buttons Row -->
            <div class="flex flex-wrap items-center gap-2 pt-1">
                @if($isApproved)
                    <!-- Unduh PDF -->
                    <a href="{{ route('order-barang.download-pdf', $record) }}" 
                        class="min-h-[44px] py-2.5 px-5 bg-[#164e72] hover:bg-[#0f3650] text-white font-bold text-xs sm:text-sm rounded-full transition shadow-md active:scale-95 inline-flex items-center space-x-2">
                        <svg class="w-4 h-4 text-[#fde99b]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="7 10 12 15 17 10"></polyline>
                            <line x1="12" y1="15" x2="12" y2="3"></line>
                        </svg>
                        <span>Unduh File PDF Resmi</span>
                    </a>

                    <!-- Buka di Tab Baru / Cetak -->
                    <a href="{{ route('order-barang.print-pdf', $record) }}" target="_blank"
                        class="min-h-[44px] py-2.5 px-5 bg-white hover:bg-[#f7f7f7] text-[#030302] border border-[#e1e1e1] font-bold text-xs sm:text-sm rounded-full transition shadow-craft-subtle active:scale-95 inline-flex items-center space-x-2">
                        <svg class="w-4 h-4 text-[#41413f]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 6 2 18 2 18 9"></polyline>
                            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                            <rect x="6" y="14" width="12" height="8"></rect>
                        </svg>
                        <span>Buka di Tab Baru</span>
                    </a>
                @else
                    <!-- Kirim Ulang WA Approval -->
                    <form method="POST" action="{{ route('order-barang.resend-wa', $record) }}" class="inline">
                        @csrf
                        <button type="submit" 
                            class="min-h-[44px] py-2.5 px-5 bg-[#164e72] hover:bg-[#0f3650] text-white font-bold text-xs sm:text-sm rounded-full transition shadow-md active:scale-95 inline-flex items-center space-x-2">
                            <svg class="w-4 h-4 text-[#fde99b]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                            <span>Kirim Ulang Notifikasi WA PIC</span>
                        </button>
                    </form>

                    <button onclick="window.location.reload();" 
                        class="min-h-[44px] py-2.5 px-4 bg-white hover:bg-[#f7f7f7] text-[#030302] border border-[#e1e1e1] font-semibold text-xs rounded-full transition shadow-craft-subtle inline-flex items-center space-x-1.5">
                        <svg class="w-3.5 h-3.5 text-[#41413f]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"></polyline><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path></svg>
                        <span>Periksa Status</span>
                    </button>
                @endif

                <a href="{{ url('/order-barang') }}" 
                    class="min-h-[44px] py-2.5 px-4 bg-[#f7f7f7] hover:bg-[#efefef] text-[#41413f] hover:text-[#030302] font-semibold text-xs rounded-full border border-[#e1e1e1] transition inline-flex items-center space-x-1.5 ml-auto">
                    <span>Kembali ke Admin</span>
                </a>
            </div>
        </div>

        @if($isApproved)
            <!-- Embedded PDF Document Viewer Card -->
            <div class="relative bg-white rounded-2xl sm:rounded-3xl border border-white/60 shadow-craft-card overflow-hidden">
                <div class="bg-[#f7f7f7] border-b border-[#e1e1e1] px-5 py-3 flex items-center justify-between text-xs text-[#41413f]">
                    <div class="flex items-center space-x-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#9bd8a9]"></span>
                        <span class="font-bold text-[#030302]">Pratinjau Dokumen PDF Resmi (Landscape A4)</span>
                    </div>
                    <span class="text-[11px] text-[#bebbba]">DomPDF Generated</span>
                </div>
                <iframe 
                    src="{{ route('order-barang.print-pdf', $record) }}" 
                    class="w-full min-h-[70vh] sm:min-h-[80vh] bg-white border-0"
                    title="Preview PDF Order Barang">
                    <div class="p-8 text-center text-[#41413f]">
                        Browser Anda tidak mendukung preview PDF langsung. 
                        <a href="{{ route('order-barang.download-pdf', $record) }}" class="text-[#164e72] underline font-bold">Klik di sini untuk mengunduh PDF.</a>
                    </div>
                </iframe>
            </div>
        @else
            <!-- Waiting & Approver Breakdown Section -->
            <div class="relative bg-white rounded-2xl sm:rounded-3xl p-5 sm:p-8 md:p-9 border border-white/60 shadow-craft-card space-y-6">
                
                <div class="flex items-center space-x-3 pb-4 border-b border-[#efefef]">
                    <div class="w-10 h-10 rounded-2xl bg-[#e2f1f8] text-[#164e72] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base sm:text-lg font-serif-headline text-[#030302] font-semibold">
                            Progress Persetujuan Dokumen (Approval Status)
                        </h2>
                        <p class="text-xs text-[#41413f]">
                            @if($totalPIC > 1)
                                Pengajuan ini memerlukan persetujuan dari <strong>{{ $totalPIC }} PIC</strong> berwenang sebelum PDF resmi diterbitkan.
                            @else
                                Menunggu persetujuan PIC berwenang via tautan WhatsApp.
                            @endif
                        </p>
                    </div>
                </div>

                <!-- Approver Status Cards Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    @forelse($approvals as $idx => $appr)
                        @php
                            $isDone = ($appr['status'] ?? '') === 'approved';
                            $isRej = ($appr['status'] ?? '') === 'rejected';
                        @endphp
                        <div class="p-4 rounded-xl sm:rounded-2xl border {{ $isDone ? 'bg-[#9bd8a9]/20 border-[#9bd8a9]' : ($isRej ? 'bg-red-50 border-red-200' : 'bg-[#f7f7f7] border-[#e1e1e1]') }} flex items-center justify-between gap-2 transition">
                            <div class="space-y-0.5 min-w-0">
                                <span class="font-bold text-xs text-[#030302] block truncate">{{ $appr['role'] ?? "PIC #" . ($idx + 1) }}</span>
                                <span class="text-[11px] font-mono-code text-[#41413f] block">{{ $appr['nomor'] ?? '-' }}</span>
                                @if(!empty($appr['approved_at']))
                                    <span class="text-[10px] text-[#164e72] block font-medium">Disetujui: {{ \Carbon\Carbon::parse($appr['approved_at'])->format('d M Y H:i') }}</span>
                                @endif
                                @if(!empty($appr['notes']))
                                    <span class="text-[10px] text-[#41413f] italic block">"{{ $appr['notes'] }}"</span>
                                @endif
                            </div>
                            <div class="shrink-0">
                                @if($isDone)
                                    <span class="inline-flex items-center space-x-1 px-3 py-1 rounded-full bg-[#9bd8a9] text-[#030302] text-[10px] font-bold">
                                        <span>✓ Disetujui</span>
                                    </span>
                                @elseif($isRej)
                                    <span class="inline-flex items-center space-x-1 px-3 py-1 rounded-full bg-[#ff4500] text-white text-[10px] font-bold">
                                        <span>✕ Ditolak</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center space-x-1 px-3 py-1 rounded-full bg-[#fde99b] text-[#030302] text-[10px] font-bold">
                                        <span>⏳ Menunggu WA</span>
                                    </span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-4 rounded-2xl bg-[#f7f7f7] text-center text-xs text-[#bebbba] col-span-2">
                            Data persetujuan sedang diproses sistem.
                        </div>
                    @endforelse
                </div>

                <!-- Brief Table of Requested Items -->
                <div class="pt-2 space-y-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#030302] block">
                        Rincian Barang yang Diajukan:
                    </span>
                    <div class="rounded-2xl border border-[#e1e1e1] overflow-hidden">
                        <div class="divide-y divide-[#efefef] bg-white text-xs">
                            @foreach($record->items ?? [] as $no => $item)
                                <div class="p-3 sm:px-4 flex items-center justify-between gap-2 hover:bg-[#f7f7f7] transition">
                                    <div class="min-w-0">
                                        <span class="font-bold text-[#030302] block truncate">{{ $no + 1 }}. {{ $item['nama_barang'] ?? '-' }}</span>
                                        <span class="text-[11px] text-[#41413f]">
                                            {{ $item['jumlah'] ?? 1 }} {{ $item['satuan'] ?? 'pcs' }} &bull; @ Rp {{ number_format((float) ($item['harga_satuan'] ?? 0), 0, ',', '.') }}
                                            @if(!empty($item['keterangan']))
                                                &bull; <span class="italic text-[#164e72]">{{ $item['keterangan'] }}</span>
                                            @endif
                                        </span>
                                    </div>
                                    <span class="font-mono-code font-bold text-[#030302] shrink-0">
                                        Rp {{ number_format((float) ($item['total'] ?? 0), 0, ',', '.') }}
                                    </span>
                                </div>
                            @endforeach
                            <div class="p-3 sm:px-4 bg-[#ffff00] flex items-center justify-between font-bold text-xs text-[#030302]">
                                <span class="uppercase tracking-wide">Grand Total:</span>
                                <span class="font-mono-code text-sm sm:text-base">{{ $record->formatted_grand_total }}</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        @endif

        <div class="text-center text-[11px] text-[#bebbba] pb-4">
            SuperNOC &bull; PT Global Media Data Prima
        </div>

    </main>

</body>
</html>
