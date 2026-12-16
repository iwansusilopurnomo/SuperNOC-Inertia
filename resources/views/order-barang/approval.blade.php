<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>Persetujuan Order Barang &bull; {{ $record->nomor_surat }} - SuperNOC</title>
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
                        <polyline points="9 11 12 14 22 4"></polyline>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center space-x-1.5 sm:space-x-2">
                        <span class="font-bold text-sm sm:text-base tracking-tight text-[#030302] truncate">SuperNOC</span>
                        <span class="text-[10px] sm:text-[11px] font-semibold px-2 sm:px-2.5 py-0.5 rounded-full bg-[#164e72] text-white shrink-0">
                            Persetujuan PIC
                        </span>
                    </div>
                    <p class="text-[10px] sm:text-[11px] text-[#41413f] truncate">Portal Approval &bull; {{ $currentApprover['role'] ?? 'PIC Berwenang' }}</p>
                </div>
            </div>

            <div class="flex items-center space-x-1.5 sm:space-x-2 shrink-0">
                <button onclick="window.location.reload();" 
                    title="Perbarui Halaman"
                    class="inline-flex items-center space-x-1 sm:space-x-1.5 px-3 sm:px-4 py-1.5 sm:py-2 text-xs font-semibold rounded-full bg-white hover:bg-[#f7f7f7] text-[#030302] border border-[#e1e1e1] shadow-craft-subtle transition active:scale-95">
                    <svg class="w-3.5 h-3.5 text-[#41413f]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.19"/>
                    </svg>
                    <span class="hidden sm:inline">Perbarui</span>
                </button>
            </div>
        </div>
    </header>

    <main class="relative z-10 flex-1 max-w-4xl w-full mx-auto px-3.5 sm:px-6 py-5 sm:py-8 space-y-6">

        @php
            $totalApprovers = count($approvals);
            $isAlreadyApprovedByCurrent = ($currentApprover['status'] ?? 'pending') === 'approved';
            $isAlreadyRejected = $record->status_approval === 'rejected';
        @endphp

        <!-- Main Card -->
        <div class="relative bg-white rounded-2xl sm:rounded-3xl border border-white/60 shadow-craft-card overflow-hidden">

            <!-- Card Hero Header -->
            <div class="p-5 sm:p-8 md:p-9 border-b border-[#efefef] space-y-2 sm:space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="inline-flex items-center space-x-1.5 px-3 py-1 rounded-full bg-[#fde99b] text-[#030302] text-[11px] font-bold tracking-wide">
                        <span class="w-2 h-2 rounded-full bg-[#164e72]"></span>
                        <span>PT. GLOBAL MEDIA DATA PRIMA</span>
                    </span>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ $record->status_approval === 'approved' ? 'bg-[#9bd8a9] text-[#030302]' : ($record->status_approval === 'rejected' ? 'bg-[#ff4500] text-white' : 'bg-[#e2f1f8] text-[#164e72]') }}">
                        {{ $record->approval_status_label }}
                    </span>
                </div>

                <span class="text-[11px] sm:text-xs uppercase tracking-widest text-[#164e72] font-bold block">
                    PERMINTAAN PERSETUJUAN (APPROVAL) BARANG
                </span>
                <h1 class="text-xl sm:text-3xl font-normal font-serif-headline text-[#030302] leading-tight break-words">
                    Persetujuan Order Barang &bull; <span class="italic text-[#030302] border-b-2 border-[#164e72] pb-0.5">{{ $record->nama_pembuat }}</span>
                </h1>
                <p class="text-xs sm:text-sm text-[#41413f] leading-relaxed max-w-2xl">
                    Mohon periksa daftar barang dan nilai pengadaan di bawah ini, lalu berikan keputusan persetujuan Anda sebagai <strong>{{ $currentApprover['role'] ?? 'PIC Berwenang' }}</strong>.
                </p>
            </div>

            <!-- Notice Banner for Multi-Approver Requirement -->
            <div class="bg-[#e2f1f8] border-b border-[#bfe2f5] px-5 py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-[#164e72]">
                <div class="flex items-center space-x-2">
                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-[#164e72] text-[#fde99b] font-bold shrink-0 text-[11px]">!</span>
                    <span>
                        @if($totalApprovers > 1)
                            <strong>Wajib Disetujui {{ $totalApprovers }} PIC:</strong> Pengajuan ini memerlukan persetujuan dari seluruh PIC sebelum dokumen PDF resmi dapat diterbitkan.
                        @else
                            <strong>Persetujuan Tunggal:</strong> Dokumen PDF resmi akan langsung diterbitkan setelah Anda menyetujui pengajuan ini.
                        @endif
                    </span>
                </div>
            </div>

            <div class="p-5 sm:p-8 space-y-6">

                <!-- Tactical Metrics Card (Deep Marine Sky #164e72) -->
                <div class="bg-[#164e72] text-white p-4 sm:p-5 rounded-xl sm:rounded-2xl shadow-sm text-xs space-y-2.5">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="border-b sm:border-b-0 sm:border-r border-sky-400/20 pb-2 sm:pb-0 sm:pr-2">
                            <span class="text-sky-200 text-[10px] uppercase font-semibold block">Nomor Surat</span>
                            <strong class="text-white text-xs sm:text-sm font-mono-code">{{ $record->nomor_surat ?: '-' }}</strong>
                        </div>
                        <div class="border-b sm:border-b-0 sm:border-r border-sky-400/20 pb-2 sm:pb-0 sm:pr-2">
                            <span class="text-sky-200 text-[10px] uppercase font-semibold block">Tanggal Diajukan</span>
                            <strong class="text-white text-xs sm:text-sm">{{ $record->formatted_tanggal }}</strong>
                        </div>
                        <div class="border-b sm:border-b-0 sm:border-r border-sky-400/20 pb-2 sm:pb-0 sm:pr-2">
                            <span class="text-sky-200 text-[10px] uppercase font-semibold block">Departemen & Lokasi</span>
                            <strong class="text-white text-xs sm:text-sm">{{ $record->departemen }} &bull; {{ $record->lokasi }}</strong>
                        </div>
                        <div>
                            <span class="text-sky-200 text-[10px] uppercase font-semibold block">Grand Total</span>
                            <strong class="text-[#fde99b] text-xs sm:text-sm font-mono-code">{{ $record->formatted_grand_total }}</strong>
                        </div>
                    </div>
                    @if($record->catatan)
                        <div class="pt-2 border-t border-sky-400/20 text-[11px] text-sky-100">
                            <strong>Catatan:</strong> <em>{{ $record->catatan }}</em>
                        </div>
                    @endif
                </div>

                <!-- Table of Requested Items -->
                <div class="space-y-3">
                    <div class="flex items-center space-x-2">
                        <span class="w-6 h-6 rounded-full bg-[#164e72] text-white text-[11px] font-bold flex items-center justify-center">1</span>
                        <h2 class="text-xs sm:text-sm font-bold uppercase tracking-wide text-[#030302]">Daftar Barang yang Diminta</h2>
                    </div>

                    <div class="overflow-x-auto rounded-2xl border border-[#e1e1e1] shadow-xs">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-[#f7f7f7] text-[#030302] uppercase font-bold text-[10px] sm:text-[11px] border-b border-[#e1e1e1]">
                                    <th class="py-3 px-3 text-center w-10">No</th>
                                    <th class="py-3 px-3">Nama / Jenis Barang</th>
                                    <th class="py-3 px-3 text-center">Jumlah</th>
                                    <th class="py-3 px-3 text-center">Satuan</th>
                                    <th class="py-3 px-3 text-right">Harga Satuan</th>
                                    <th class="py-3 px-3 text-right">Total</th>
                                    <th class="py-3 px-3">Keterangan Project</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#efefef] bg-white">
                                @php
                                    $items = is_array($record->items) ? $record->items : [];
                                @endphp
                                @forelse($items as $i => $item)
                                    @php
                                        $qty = (float) ($item['jumlah'] ?? 0);
                                        $price = (float) ($item['harga_satuan'] ?? 0);
                                        $subtotal = isset($item['total']) && $item['total'] !== '' ? (float) $item['total'] : ($qty * $price);
                                    @endphp
                                    <tr class="hover:bg-[#f7f7f7] transition">
                                        <td class="py-3 px-3 text-center text-[#bebbba] font-semibold">{{ $i + 1 }}</td>
                                        <td class="py-3 px-3 font-semibold text-[#030302]">{{ $item['nama_barang'] ?? '-' }}</td>
                                        <td class="py-3 px-3 text-center font-bold text-[#030302]">{{ $qty > 0 ? (intval($qty) == $qty ? intval($qty) : $qty) : '-' }}</td>
                                        <td class="py-3 px-3 text-center text-[#41413f]">{{ $item['satuan'] ?? '-' }}</td>
                                        <td class="py-3 px-3 text-right font-mono-code text-[#41413f]">Rp {{ number_format($price, 0, ',', '.') }}</td>
                                        <td class="py-3 px-3 text-right font-mono-code font-bold text-[#030302]">Rp {{ number_format($subtotal, 0, ',', '.') }}</td>
                                        <td class="py-3 px-3 text-[#41413f]">{{ $item['keterangan'] ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-4 text-center text-[#bebbba]">Tidak ada item barang.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="bg-[#ffff00] text-[#030302] font-bold border-t border-yellow-400">
                                    <td colspan="5" class="py-3 px-4 text-right uppercase tracking-wider text-xs">
                                        Grand Total :
                                    </td>
                                    <td class="py-3 px-3 text-right font-mono-code text-sm sm:text-base">
                                        {{ $record->formatted_grand_total }}
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Tanda Tangan Pembuat -->
                @if($record->tanda_tangan)
                    <div class="flex flex-col sm:flex-row items-center justify-between p-4 bg-[#f7f7f7] rounded-2xl border border-[#e1e1e1] gap-4 text-xs">
                        <div>
                            <span class="text-[#41413f] block text-[10px] uppercase font-bold">Tanda Tangan Pemohon</span>
                            <span class="text-[#030302] font-bold text-sm">{{ $record->nama_pembuat }}</span>
                            <span class="text-[10px] text-[#bebbba] block">Dibubuhkan secara manual digital saat pengajuan</span>
                        </div>
                        <div class="h-16 px-4 bg-white border border-[#e1e1e1] rounded-xl flex items-center justify-center">
                            @php
                                $ttdImg = $record->cropped_tanda_tangan ?: $record->tanda_tangan;
                            @endphp
                            <img src="{{ $ttdImg }}" alt="TTD Pembuat" class="max-h-14 max-w-[160px] object-contain">
                        </div>
                    </div>
                @endif

                <!-- Progress Approver PIC Status -->
                <div class="space-y-3">
                    <div class="flex items-center space-x-2">
                        <span class="w-6 h-6 rounded-full bg-[#164e72] text-white text-[11px] font-bold flex items-center justify-center">2</span>
                        <h2 class="text-xs sm:text-sm font-bold uppercase tracking-wide text-[#030302]">Status Persetujuan PIC</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        @foreach($approvals as $idx => $appr)
                            @php
                                $isThisPic = $idx === $approverIndex;
                                $isDone = ($appr['status'] ?? '') === 'approved';
                                $isRej = ($appr['status'] ?? '') === 'rejected';
                            @endphp
                            <div class="p-4 rounded-xl sm:rounded-2xl border {{ $isDone ? 'bg-[#9bd8a9]/20 border-[#9bd8a9]' : ($isRej ? 'bg-red-50 border-red-200' : 'bg-[#f7f7f7] border-[#e1e1e1]') }} flex items-center justify-between gap-2">
                                <div class="space-y-0.5 min-w-0">
                                    <div class="flex items-center space-x-1.5">
                                        <span class="font-bold text-xs text-[#030302]">{{ $appr['role'] }}</span>
                                        @if($isThisPic)
                                            <span class="px-2 py-0.5 rounded-full bg-[#164e72] text-white text-[10px] font-bold">Anda</span>
                                        @endif
                                    </div>
                                    <span class="text-[11px] text-[#41413f] block font-mono-code">{{ $appr['nomor'] }}</span>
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
                                            <span>⏳ Menunggu</span>
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Form Keputusan Approval (Jika belum direspon oleh PIC ini) -->
                @if(!$isAlreadyApprovedByCurrent && !$isAlreadyRejected)
                    <form method="POST" action="{{ request()->fullUrl() }}" class="p-5 sm:p-7 rounded-2xl sm:rounded-3xl bg-[#f7f7f7] border border-[#e1e1e1] space-y-4 shadow-xs">
                        @csrf
                        <div class="flex items-center space-x-2.5 pb-2 border-b border-[#e1e1e1]">
                            <div class="w-8 h-8 rounded-full bg-[#164e72] text-[#fde99b] flex items-center justify-center font-bold text-xs shrink-0">
                                PIC
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-[#030302]">Form Keputusan Anda ({{ $currentApprover['role'] }})</h3>
                                <p class="text-[11px] text-[#41413f]">Silakan tuliskan catatan (opsional) lalu berikan keputusan approval.</p>
                            </div>
                        </div>

                        <div>
                            <label for="notes" class="block text-xs font-semibold text-[#030302] mb-1.5">
                                Catatan Persetujuan / Alasan (Opsional)
                            </label>
                            <input type="text" id="notes" name="notes" placeholder="Contoh: Disetujui sesuai kebutuhan pengadaan project"
                                class="w-full px-3.5 sm:px-4 py-2.5 sm:py-3 text-xs sm:text-sm rounded-xl sm:rounded-2xl bg-white border border-[#e1e1e1] text-[#030302] placeholder-[#bebbba] focus:outline-none focus:ring-2 focus:ring-[#164e72] focus:border-[#164e72] transition">
                        </div>

                        <div class="pt-2 flex flex-col sm:flex-row items-center gap-3">
                            <button type="submit" name="action" value="approve"
                                class="w-full sm:flex-1 min-h-[46px] py-3 px-5 rounded-full bg-[#164e72] hover:bg-[#0f3650] text-white font-bold text-xs sm:text-sm flex items-center justify-center space-x-2 shadow-md transition active:scale-[0.99]">
                                <svg class="w-4 h-4 text-[#fde99b]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                                <span>SETUJUI PERMINTAAN (APPROVE)</span>
                            </button>

                            <button type="submit" name="action" value="reject"
                                onclick="return confirm('Apakah Anda yakin ingin menolak permintaan order barang ini?');"
                                class="w-full sm:w-auto min-h-[46px] py-3 px-6 rounded-full bg-white hover:bg-red-50 text-[#ff4500] border border-red-200 font-bold text-xs sm:text-sm flex items-center justify-center space-x-1.5 transition active:scale-[0.99]">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg>
                                <span>TOLAK (REJECT)</span>
                            </button>
                        </div>
                    </form>
                @elseif($isAlreadyApprovedByCurrent)
                    <div class="p-5 rounded-2xl bg-[#9bd8a9]/20 border border-[#9bd8a9] flex items-center space-x-3 text-[#030302] text-xs">
                        <div class="w-8 h-8 rounded-full bg-[#164e72] text-[#fde99b] flex items-center justify-center shrink-0 font-bold">
                            ✓
                        </div>
                        <div>
                            <strong class="block font-bold text-sm">Anda telah menyetujui permintaan ini!</strong>
                            <span class="text-[#41413f] text-xs">
                                @if($record->isFullyApproved())
                                    Persetujuan lengkap telah terpenuhi. Dokumen PDF resmi sudah diterbitkan.
                                @else
                                    Masih menunggu persetujuan dari PIC berikutnya untuk menerbitkan PDF resmi.
                                @endif
                            </span>
                        </div>
                    </div>
                @else
                    <div class="p-5 rounded-2xl bg-red-50 border border-red-200 flex items-center space-x-3 text-[#ff4500] text-xs">
                        <div class="w-8 h-8 rounded-full bg-[#ff4500] text-white flex items-center justify-center shrink-0 font-bold">
                            ✕
                        </div>
                        <div>
                            <strong class="block font-bold text-sm text-[#030302]">Permintaan barang ini telah ditolak.</strong>
                            <span class="text-[#41413f] text-xs">Catatan penolakan: {{ $record->rejection_note ?: '-' }}</span>
                        </div>
                    </div>
                @endif

            </div>

            <div class="px-5 sm:px-8 py-3.5 border-t border-[#efefef] text-center text-[11px] text-[#bebbba]">
                SuperNOC &bull; PT Global Media Data Prima
            </div>
        </div>

    </main>

</body>
</html>
