<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>Form Permintaan Barang &bull; PT Global Media Data Prima - SuperNOC</title>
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

        canvas {
            touch-action: none;
            cursor: crosshair;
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
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-2xl bg-[#030302] text-white flex items-center justify-center shrink-0 shadow-sm">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5 text-[#fde99b]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <path d="M16 10a4 4 0 0 1-8 0"></path>
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center space-x-1.5 sm:space-x-2">
                        <span class="font-bold text-sm sm:text-base tracking-tight text-[#030302] truncate">SuperNOC</span>
                        <span class="text-[10px] sm:text-[11px] font-semibold px-2 sm:px-2.5 py-0.5 rounded-full bg-[#164e72] text-white shrink-0">
                            Pengadaan Barang
                        </span>
                    </div>
                    <p class="text-[10px] sm:text-[11px] text-[#41413f] truncate">PT Global Media Data Prima &bull; Logistik & Pengadaan</p>
                </div>
            </div>

            <div class="flex items-center space-x-1.5 sm:space-x-2 shrink-0">
                <a href="{{ url('/order-barang') }}" 
                    title="Lihat Daftar Order di Admin"
                    class="inline-flex items-center space-x-1 sm:space-x-1.5 px-3 sm:px-4 py-1.5 sm:py-2 text-xs font-semibold rounded-full bg-white hover:bg-[#f7f7f7] text-[#030302] border border-[#e1e1e1] shadow-craft-subtle transition active:scale-95">
                    <svg class="w-3.5 h-3.5 text-[#41413f]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                    <span class="hidden sm:inline">Daftar Admin</span>
                </a>
            </div>
        </div>
    </header>

    <main class="relative z-10 flex-1 max-w-4xl w-full mx-auto px-3.5 sm:px-6 py-5 sm:py-8 space-y-6">

        <!-- Form Card Container -->
        <div class="relative bg-white rounded-2xl sm:rounded-3xl border border-white/60 shadow-craft-card overflow-hidden">

            <!-- Card Hero Header -->
            <div class="p-5 sm:p-8 md:p-9 border-b border-[#efefef] space-y-2 sm:space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="inline-flex items-center space-x-1.5 px-3 py-1 rounded-full bg-[#fde99b] text-[#030302] text-[11px] font-bold tracking-wide">
                        <span class="w-2 h-2 rounded-full bg-[#164e72]"></span>
                        <span>PT. GLOBAL MEDIA DATA PRIMA</span>
                    </span>
                    <span class="text-[11px] text-[#41413f] font-mono-code">Internal Purchasing</span>
                </div>
                <h1 class="text-xl sm:text-3xl font-normal font-serif-headline text-[#030302] leading-tight break-words uppercase">
                    FORM PERMINTAAN BARANG
                </h1>
                <p class="text-xs sm:text-sm text-[#41413f] leading-relaxed max-w-2xl">
                    Lengkapi data pemohon, rincian barang, dan bubuhkan tanda tangan digital di bawah. Permintaan approval akan otomatis diteruskan ke WhatsApp PIC berwenang sebelum PDF resmi diterbitkan.
                </p>
            </div>

            <!-- Error Alerts -->
            @if ($errors->any())
                <div class="m-5 sm:m-8 p-4 rounded-2xl bg-red-50 border border-red-200 text-xs text-[#ff4500] space-y-1.5">
                    <span class="font-bold flex items-center space-x-1.5">
                        <svg class="w-4 h-4 text-[#ff4500] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                        <span>Mohon periksa data formulir Anda:</span>
                    </span>
                    <ul class="list-disc list-inside space-y-0.5 pl-1 text-[#41413f]">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('order-barang.store') }}" method="POST" id="orderForm" class="p-5 sm:p-8 space-y-6 sm:space-y-7">
                @csrf
                <input type="hidden" name="tanda_tangan" id="tanda_tangan_input">

                <!-- Bagian 1: Informasi Permintaan & Routing Approval -->
                <div class="space-y-4 pb-6 border-b border-[#efefef]">
                    <div class="flex items-center space-x-2">
                        <span class="w-6 h-6 rounded-full bg-[#164e72] text-white text-[11px] font-bold flex items-center justify-center">1</span>
                        <h2 class="text-xs sm:text-sm font-bold uppercase tracking-wide text-[#030302]">Informasi Pemohon & Wilayah</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 sm:gap-4">
                        <div>
                            <label for="nama_pembuat" class="block text-xs font-semibold text-[#030302] mb-1.5">
                                Pembuat / Penanggung Jawab <span class="text-[#ff4500]">*</span>
                            </label>
                            <input type="text" id="nama_pembuat" name="nama_pembuat" required
                                value="{{ old('nama_pembuat', auth()->check() ? auth()->user()->name : '') }}"
                                placeholder="Contoh: Iwan"
                                class="w-full px-3.5 sm:px-4 py-2.5 sm:py-3 text-xs sm:text-sm rounded-xl sm:rounded-2xl bg-[#f7f7f7] border border-[#e1e1e1] text-[#030302] placeholder-[#bebbba] focus:outline-none focus:ring-2 focus:ring-[#164e72] focus:border-[#164e72] transition">
                        </div>

                        <div>
                            <label for="tanggal" class="block text-xs font-semibold text-[#030302] mb-1.5">
                                Tanggal Permintaan <span class="text-[#ff4500]">*</span>
                            </label>
                            <input type="date" id="tanggal" name="tanggal" required
                                value="{{ old('tanggal', date('Y-m-d')) }}"
                                class="w-full px-3.5 sm:px-4 py-2.5 sm:py-3 text-xs sm:text-sm rounded-xl sm:rounded-2xl bg-[#f7f7f7] border border-[#e1e1e1] text-[#030302] focus:outline-none focus:ring-2 focus:ring-[#164e72] focus:border-[#164e72] transition">
                        </div>

                        <div>
                            <label for="nomor_surat" class="block text-xs font-semibold text-[#030302] mb-1.5">
                                Nomor Surat <span class="text-[10px] text-[#bebbba] font-normal">(Otomatis jika kosong)</span>
                            </label>
                            <input type="text" id="nomor_surat" name="nomor_surat"
                                value="{{ old('nomor_surat') }}"
                                placeholder="Contoh: 001/PB-GMDP/11/2026"
                                class="w-full px-3.5 sm:px-4 py-2.5 sm:py-3 text-xs sm:text-sm rounded-xl sm:rounded-2xl bg-[#f7f7f7] border border-[#e1e1e1] text-[#030302] placeholder-[#bebbba] font-mono-code focus:outline-none focus:ring-2 focus:ring-[#164e72] focus:border-[#164e72] transition">
                        </div>
                    </div>

                    <!-- Departemen & Lokasi Dropdown -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                        <div>
                            <label for="departemen" class="block text-xs font-semibold text-[#030302] mb-1.5">
                                Departemen <span class="text-[#ff4500]">*</span>
                            </label>
                            <select id="departemen" name="departemen" required onchange="updateApprovalNotice()"
                                class="w-full px-3.5 sm:px-4 py-2.5 sm:py-3 text-xs sm:text-sm rounded-xl sm:rounded-2xl bg-[#f7f7f7] border border-[#e1e1e1] text-[#030302] focus:outline-none focus:ring-2 focus:ring-[#164e72] focus:border-[#164e72] transition">
                                <option value="Teknisi" {{ old('departemen', 'Teknisi') === 'Teknisi' ? 'selected' : '' }}>Teknisi</option>
                                <option value="NOC" {{ old('departemen') === 'NOC' ? 'selected' : '' }}>NOC</option>
                                <option value="Admin" {{ old('departemen') === 'Admin' ? 'selected' : '' }}>Admin</option>
                            </select>
                        </div>

                        <div>
                            <label for="lokasi" class="block text-xs font-semibold text-[#030302] mb-1.5">
                                Lokasi <span class="text-[#ff4500]">*</span>
                            </label>
                            <select id="lokasi" name="lokasi" required onchange="updateApprovalNotice()"
                                class="w-full px-3.5 sm:px-4 py-2.5 sm:py-3 text-xs sm:text-sm rounded-xl sm:rounded-2xl bg-[#f7f7f7] border border-[#e1e1e1] text-[#030302] focus:outline-none focus:ring-2 focus:ring-[#164e72] focus:border-[#164e72] transition">
                                <option value="Tangerang" {{ old('lokasi', 'Tangerang') === 'Tangerang' ? 'selected' : '' }}>Tangerang</option>
                                <option value="Kebumen" {{ old('lokasi') === 'Kebumen' ? 'selected' : '' }}>Kebumen</option>
                                <option value="Karanganyar/Palur" {{ old('lokasi') === 'Karanganyar/Palur' ? 'selected' : '' }}>Karanganyar/Palur</option>
                            </select>
                        </div>
                    </div>

                    <!-- Dynamic WhatsApp Routing Notice Box -->
                    <div id="approvalNoticeBox" class="p-3.5 sm:p-4 rounded-xl sm:rounded-2xl bg-[#e2f1f8] border border-[#bfe2f5] text-xs text-[#164e72] flex items-start space-x-2.5 shadow-xs">
                        <svg class="w-4 h-4 text-[#164e72] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                        <div id="approvalNoticeText" class="leading-relaxed">
                            <!-- Diisi oleh JavaScript otomatis -->
                        </div>
                    </div>
                </div>

                <!-- Bagian 2: Daftar Barang (Item Repeater) -->
                <div class="space-y-4 pb-6 border-b border-[#efefef]">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center space-x-2">
                            <span class="w-6 h-6 rounded-full bg-[#164e72] text-white text-[11px] font-bold flex items-center justify-center">2</span>
                            <div>
                                <h2 class="text-xs sm:text-sm font-bold uppercase tracking-wide text-[#030302]">Rincian Barang yang Diminta</h2>
                                <p class="text-[11px] text-[#41413f]">Nama, jumlah, satuan, harga satuan, dan subtotal dihitung otomatis</p>
                            </div>
                        </div>
                        <button type="button" onclick="addItemRow()" class="inline-flex items-center space-x-1.5 px-3.5 py-1.5 text-xs font-bold text-white bg-[#164e72] hover:bg-[#0f3650] rounded-full transition shadow-xs active:scale-95">
                            <svg class="w-3.5 h-3.5 text-[#fde99b]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            <span>Tambah Barang</span>
                        </button>
                    </div>

                    <!-- Items Container -->
                    <div id="itemsContainer" class="space-y-3">
                        <!-- Default Row 0 -->
                        <div class="item-row bg-[#f7f7f7] border border-[#e1e1e1] rounded-2xl p-4 sm:p-5 space-y-3 transition">
                            <div class="flex items-center justify-between text-xs font-semibold text-[#41413f] border-b border-[#e1e1e1] pb-2">
                                <span class="row-number font-bold text-[#030302]">Barang #1</span>
                                <button type="button" onclick="removeItemRow(this)" class="text-[#ff4500] hover:underline text-xs font-semibold transition">Hapus</button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                <div class="sm:col-span-4">
                                    <label class="block text-[11px] font-semibold text-[#41413f] mb-1">Nama / Jenis Barang <span class="text-[#ff4500]">*</span></label>
                                    <input type="text" name="items[0][nama_barang]" required placeholder="Contoh: CCR2004-16G-2S+"
                                        class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl bg-white border border-[#e1e1e1] text-[#030302] focus:outline-none focus:ring-2 focus:ring-[#164e72]">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-[11px] font-semibold text-[#41413f] mb-1">Jumlah <span class="text-[#ff4500]">*</span></label>
                                    <input type="number" step="any" min="0.01" name="items[0][jumlah]" value="1" required oninput="calcRow(this)"
                                        class="item-qty w-full px-3 py-2 text-xs sm:text-sm rounded-xl bg-white border border-[#e1e1e1] text-[#030302] focus:outline-none focus:ring-2 focus:ring-[#164e72]">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-[11px] font-semibold text-[#41413f] mb-1">Satuan <span class="text-[#ff4500]">*</span></label>
                                    <input type="text" name="items[0][satuan]" value="pcs" required placeholder="pcs, unit, meter"
                                        class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl bg-white border border-[#e1e1e1] text-[#030302] focus:outline-none focus:ring-2 focus:ring-[#164e72]">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-[11px] font-semibold text-[#41413f] mb-1">Harga Satuan (Rp) <span class="text-[#ff4500]">*</span></label>
                                    <input type="number" min="0" step="1" name="items[0][harga_satuan]" value="0" required oninput="calcRow(this)"
                                        class="item-price w-full px-3 py-2 text-xs sm:text-sm rounded-xl bg-white border border-[#e1e1e1] text-[#030302] focus:outline-none focus:ring-2 focus:ring-[#164e72]">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-[11px] font-semibold text-[#41413f] mb-1">Total (Rp)</label>
                                    <input type="text" readonly value="Rp 0"
                                        class="item-subtotal-display w-full px-3 py-2 text-xs sm:text-sm rounded-xl bg-[#efefef] text-[#030302] font-mono-code font-bold border border-[#e1e1e1] cursor-not-allowed">
                                </div>
                                <div class="sm:col-span-12">
                                    <label class="block text-[11px] font-semibold text-[#41413f] mb-1">Keterangan / Pekerjaan Project</label>
                                    <input type="text" name="items[0][keterangan]" placeholder="Contoh: Budi Utomo / Upgrade Core Router"
                                        class="w-full px-3 py-2 text-xs rounded-xl bg-white border border-[#e1e1e1] text-[#030302] focus:outline-none focus:ring-2 focus:ring-[#164e72]">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Grand Total Banner (Marigold #ffff00 / #fde99b style matching original sample) -->
                    <div class="bg-[#ffff00] border border-yellow-400 rounded-xl sm:rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row items-center justify-between gap-2 shadow-xs">
                        <span class="font-extrabold text-[#030302] text-xs sm:text-sm uppercase tracking-wider">
                            TOTAL KESELURUHAN (GRAND TOTAL)
                        </span>
                        <span id="grandTotalDisplay" class="font-bold text-[#030302] text-xl sm:text-3xl font-mono-code">
                            Rp 0
                        </span>
                    </div>
                </div>

                <!-- Bagian 3: Tanda Tangan Manual Digital -->
                <div class="space-y-4 pb-6 border-b border-[#efefef]">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center space-x-2">
                            <span class="w-6 h-6 rounded-full bg-[#164e72] text-white text-[11px] font-bold flex items-center justify-center">3</span>
                            <div>
                                <h2 class="text-xs sm:text-sm font-bold uppercase tracking-wide text-[#030302]">Tanda Tangan Manual Digital (TTD) <span class="text-[#ff4500]">*</span></h2>
                                <p class="text-[11px] text-[#41413f]">Tuliskan tanda tangan Anda pada kanvas menggunakan jari atau mouse</p>
                            </div>
                        </div>
                        <button type="button" onclick="clearSignature()" class="text-xs font-semibold text-[#41413f] hover:text-[#ff4500] px-3.5 py-1.5 rounded-full bg-[#f7f7f7] hover:bg-red-50 border border-[#e1e1e1] transition">
                            Hapus / Ulangi TTD
                        </button>
                    </div>

                    <div class="border-2 border-dashed border-[#bebbba] rounded-2xl bg-white p-3 overflow-hidden shadow-inner flex flex-col items-center justify-center">
                        <canvas id="signatureCanvas" width="600" height="180" class="w-full max-w-lg h-44 bg-white rounded-xl border border-[#efefef]"></canvas>
                        <div class="text-[11px] text-[#bebbba] mt-2 flex items-center space-x-1.5 font-medium">
                            <svg class="w-3.5 h-3.5 text-[#164e72]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                            <span>Area Tanda Tangan Pembuat / Penanggung Jawab</span>
                        </div>
                    </div>
                </div>

                <!-- Catatan Tambahan -->
                <div>
                    <label for="catatan" class="block text-xs font-semibold text-[#030302] mb-1.5">
                        Catatan Tambahan (Opsional)
                    </label>
                    <textarea id="catatan" name="catatan" rows="2" placeholder="Catatan atau keterangan tambahan keperluan pengadaan barang..."
                        class="w-full px-3.5 sm:px-4 py-2.5 sm:py-3 text-xs sm:text-sm rounded-xl sm:rounded-2xl bg-[#f7f7f7] border border-[#e1e1e1] text-[#030302] placeholder-[#bebbba] focus:outline-none focus:ring-2 focus:ring-[#164e72] focus:border-[#164e72] transition"></textarea>
                </div>

                <!-- Submit Buttons -->
                <div class="pt-3 flex flex-col sm:flex-row gap-3">
                    <button type="submit" id="submitBtn" class="flex-1 min-h-[48px] py-3.5 px-6 bg-[#164e72] hover:bg-[#0f3650] active:scale-[0.99] text-white font-bold text-xs sm:text-sm rounded-full shadow-md transition flex items-center justify-center space-x-2">
                        <svg class="w-4 h-4 text-[#fde99b]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        <span>Kirim Formulir & Ajukan Approval</span>
                    </button>
                    <a href="{{ url('/order-barang') }}" class="min-h-[48px] py-3.5 px-6 text-center text-xs font-semibold text-[#41413f] hover:text-[#030302] bg-[#f7f7f7] hover:bg-[#efefef] rounded-full border border-[#e1e1e1] transition flex items-center justify-center">
                        Batal
                    </a>
                </div>
            </form>

            <div class="px-5 sm:px-8 py-3.5 border-t border-[#efefef] text-center text-[11px] text-[#bebbba]">
                SuperNOC &bull; PT Global Media Data Prima
            </div>
        </div>

    </main>

    <!-- JavaScript: Repeater, Calculation & Touch Signature Pad -->
    <script>
        let rowIndex = 1;

        function formatRupiah(number) {
            return 'Rp ' + Number(number).toLocaleString('id-ID');
        }

        function calcRow(el) {
            const row = el.closest('.item-row');
            const qty = parseFloat(row.querySelector('.item-qty').value) || 0;
            const price = parseFloat(row.querySelector('.item-price').value) || 0;
            const subtotal = Math.round(qty * price);
            row.querySelector('.item-subtotal-display').value = formatRupiah(subtotal);
            calcGrandTotal();
        }

        function calcGrandTotal() {
            let grand = 0;
            document.querySelectorAll('.item-row').forEach(row => {
                const qty = parseFloat(row.querySelector('.item-qty').value) || 0;
                const price = parseFloat(row.querySelector('.item-price').value) || 0;
                grand += Math.round(qty * price);
            });
            document.getElementById('grandTotalDisplay').innerText = formatRupiah(grand);
        }

        function addItemRow() {
            const container = document.getElementById('itemsContainer');
            const rowCount = container.querySelectorAll('.item-row').length + 1;
            const div = document.createElement('div');
            div.className = 'item-row bg-[#f7f7f7] border border-[#e1e1e1] rounded-2xl p-4 sm:p-5 space-y-3 transition';
            div.innerHTML = `
                <div class="flex items-center justify-between text-xs font-semibold text-[#41413f] border-b border-[#e1e1e1] pb-2">
                    <span class="row-number font-bold text-[#030302]">Barang #${rowCount}</span>
                    <button type="button" onclick="removeItemRow(this)" class="text-[#ff4500] hover:underline text-xs font-semibold transition">Hapus</button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                    <div class="sm:col-span-4">
                        <label class="block text-[11px] font-semibold text-[#41413f] mb-1">Nama / Jenis Barang <span class="text-[#ff4500]">*</span></label>
                        <input type="text" name="items[${rowIndex}][nama_barang]" required placeholder="Contoh: SFP+ 10G 10KM"
                            class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl bg-white border border-[#e1e1e1] text-[#030302] focus:outline-none focus:ring-2 focus:ring-[#164e72]">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-semibold text-[#41413f] mb-1">Jumlah <span class="text-[#ff4500]">*</span></label>
                        <input type="number" step="any" min="0.01" name="items[${rowIndex}][jumlah]" value="1" required oninput="calcRow(this)"
                            class="item-qty w-full px-3 py-2 text-xs sm:text-sm rounded-xl bg-white border border-[#e1e1e1] text-[#030302] focus:outline-none focus:ring-2 focus:ring-[#164e72]">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-semibold text-[#41413f] mb-1">Satuan <span class="text-[#ff4500]">*</span></label>
                        <input type="text" name="items[${rowIndex}][satuan]" value="pcs" required placeholder="pcs, unit, meter"
                            class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl bg-white border border-[#e1e1e1] text-[#030302] focus:outline-none focus:ring-2 focus:ring-[#164e72]">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-semibold text-[#41413f] mb-1">Harga Satuan (Rp) <span class="text-[#ff4500]">*</span></label>
                        <input type="number" min="0" step="1" name="items[${rowIndex}][harga_satuan]" value="0" required oninput="calcRow(this)"
                            class="item-price w-full px-3 py-2 text-xs sm:text-sm rounded-xl bg-white border border-[#e1e1e1] text-[#030302] focus:outline-none focus:ring-2 focus:ring-[#164e72]">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-semibold text-[#41413f] mb-1">Total (Rp)</label>
                        <input type="text" readonly value="Rp 0"
                            class="item-subtotal-display w-full px-3 py-2 text-xs sm:text-sm rounded-xl bg-[#efefef] text-[#030302] font-mono-code font-bold border border-[#e1e1e1] cursor-not-allowed">
                    </div>
                    <div class="sm:col-span-12">
                        <label class="block text-[11px] font-semibold text-[#41413f] mb-1">Keterangan / Pekerjaan Project</label>
                        <input type="text" name="items[${rowIndex}][keterangan]" placeholder="Contoh: Pekerjaan Project X"
                            class="w-full px-3 py-2 text-xs rounded-xl bg-white border border-[#e1e1e1] text-[#030302] focus:outline-none focus:ring-2 focus:ring-[#164e72]">
                    </div>
                </div>
            `;
            container.appendChild(div);
            rowIndex++;
            updateRowNumbers();
        }

        function removeItemRow(btn) {
            const container = document.getElementById('itemsContainer');
            if (container.querySelectorAll('.item-row').length <= 1) {
                alert('Minimal harus ada 1 barang yang dipesan.');
                return;
            }
            btn.closest('.item-row').remove();
            updateRowNumbers();
            calcGrandTotal();
        }

        function updateRowNumbers() {
            document.querySelectorAll('#itemsContainer .item-row').forEach((row, i) => {
                row.querySelector('.row-number').innerText = 'Barang #' + (i + 1);
            });
        }

        // ==================== SIGNATURE PAD LOGIC ====================
        const canvas = document.getElementById('signatureCanvas');
        const ctx = canvas.getContext('2d');
        let isDrawing = false;
        let hasSigned = false;

        function resizeCanvas() {
            const ratio = Math.max(window.devicePixelRatio || 1, 1);
            const rect = canvas.getBoundingClientRect();
            canvas.width = rect.width * ratio;
            canvas.height = rect.height * ratio;
            ctx.scale(ratio, ratio);
            ctx.lineWidth = 2.5;
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            ctx.strokeStyle = '#000000';
        }

        window.addEventListener('resize', resizeCanvas);
        setTimeout(resizeCanvas, 100);

        function getPos(e) {
            const rect = canvas.getBoundingClientRect();
            if (e.touches && e.touches.length > 0) {
                return {
                    x: e.touches[0].clientX - rect.left,
                    y: e.touches[0].clientY - rect.top
                };
            }
            return {
                x: e.clientX - rect.left,
                y: e.clientY - rect.top
            };
        }

        function startDraw(e) {
            isDrawing = true;
            hasSigned = true;
            const pos = getPos(e);
            ctx.beginPath();
            ctx.moveTo(pos.x, pos.y);
            e.preventDefault();
        }

        function draw(e) {
            if (!isDrawing) return;
            const pos = getPos(e);
            ctx.lineTo(pos.x, pos.y);
            ctx.stroke();
            e.preventDefault();
        }

        function stopDraw() {
            isDrawing = false;
        }

        canvas.addEventListener('mousedown', startDraw);
        canvas.addEventListener('mousemove', draw);
        window.addEventListener('mouseup', stopDraw);

        canvas.addEventListener('touchstart', startDraw, { passive: false });
        canvas.addEventListener('touchmove', draw, { passive: false });
        window.addEventListener('touchend', stopDraw);

        function clearSignature() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            hasSigned = false;
            document.getElementById('tanda_tangan_input').value = '';
        }

        // Dynamic Approval Notice Updater
        function updateApprovalNotice() {
            const depEl = document.getElementById('departemen');
            const lokEl = document.getElementById('lokasi');
            const box = document.getElementById('approvalNoticeText');
            if (!depEl || !lokEl || !box) return;

            const dep = depEl.value;
            const lok = lokEl.value;

            if (dep === 'Teknisi') {
                if (lok === 'Kebumen') {
                    box.innerHTML = '⚠️ <strong>Wajib Disetujui 2 PIC (Kebumen):</strong> Notifikasi approval WhatsApp akan dikirimkan ke <strong>+62 821-1242-8434</strong> (PIC 1) dan <strong>+62 857-2620-1381</strong> (PIC 2). <em>Kedua nomor PIC wajib memberikan persetujuan (approve) agar dokumen PDF resmi dapat diterbitkan.</em>';
                } else if (lok === 'Karanganyar/Palur') {
                    box.innerHTML = '📲 <strong>Persetujuan PIC Teknisi Karanganyar/Palur:</strong> Notifikasi approval WhatsApp akan dikirimkan ke nomor <strong>+62 819-0603-6230</strong>. Dokumen PDF akan terbit setelah disetujui.';
                } else {
                    box.innerHTML = '📲 <strong>Persetujuan PIC Teknisi Tangerang:</strong> Notifikasi approval WhatsApp akan dikirimkan ke nomor <strong>+62 821-1242-8434</strong>. Dokumen PDF akan terbit setelah disetujui.';
                }
            } else if (dep === 'NOC') {
                box.innerHTML = '📲 <strong>Persetujuan PIC NOC:</strong> Notifikasi approval WhatsApp akan dikirimkan ke nomor <strong>+62 838-0634-7718</strong>. Dokumen PDF akan terbit setelah disetujui.';
            } else if (dep === 'Admin') {
                box.innerHTML = '📲 <strong>Persetujuan PIC Admin:</strong> Notifikasi approval WhatsApp akan dikirimkan ke nomor <strong>+62 896-0156-6813</strong>. Dokumen PDF akan terbit setelah disetujui.';
            }
        }

        document.addEventListener('DOMContentLoaded', updateApprovalNotice);

        // Form Submit
        document.getElementById('orderForm').addEventListener('submit', function(e) {
            if (!hasSigned) {
                e.preventDefault();
                alert('Silakan bubuhkan tanda tangan manual digital terlebih dahulu pada kotak tanda tangan.');
                return false;
            }
            document.getElementById('tanda_tangan_input').value = canvas.toDataURL('image/png');
            document.getElementById('submitBtn').disabled = true;
            document.getElementById('submitBtn').innerHTML = '<span>Menyimpan & Mengirimkan WhatsApp...</span>';
        });
    </script>
</body>
</html>
