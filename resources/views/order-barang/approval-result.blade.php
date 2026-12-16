<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>{{ $title ?? 'Hasil Keputusan Approval' }} &bull; SuperNOC</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400;0,500;0,600;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(180deg, rgb(158, 212, 239) 0%, rgb(209, 238, 249) 100%);
            background: linear-gradient(in oklab, rgb(158, 212, 239) 0px, rgb(209, 238, 249) 100%);
            background-attachment: fixed;
            min-height: 100vh;
            color: #030302;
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
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-3 sm:p-5 selection:bg-[#fde99b] selection:text-[#030302]">

    <div class="max-w-md w-full bg-white border border-white/60 rounded-2xl sm:rounded-3xl p-5 sm:p-8 md:p-9 shadow-[0_20px_40px_rgba(0,0,0,0.06)] text-center space-y-5 sm:space-y-6 my-auto">
        <!-- Status Icon / Pill -->
        <div class="w-14 h-14 sm:w-16 sm:h-16 mx-auto rounded-full flex items-center justify-center text-xl font-bold shadow-sm
            @if ($status === 'approved') bg-[#9bd8a9] text-[#030302]
            @elseif ($status === 'rejected') bg-[#ff4500] text-white
            @elseif ($status === 'partially_approved') bg-[#fde99b] text-[#030302]
            @else bg-[#164e72] text-white @endif">
            @if ($status === 'approved')
                <svg class="w-7 h-7 sm:w-8 sm:h-8 text-[#030302]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
            @elseif ($status === 'rejected')
                <svg class="w-7 h-7 sm:w-8 sm:h-8 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            @elseif ($status === 'partially_approved')
                <svg class="w-7 h-7 sm:w-8 sm:h-8 text-[#030302]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
            @else
                <svg class="w-7 h-7 sm:w-8 sm:h-8 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
            @endif
        </div>

        <!-- Title & Message -->
        <div class="space-y-2 sm:space-y-2.5">
            <h1 class="text-lg sm:text-2xl font-serif-headline font-normal text-[#030302] leading-snug break-words">
                {{ $title }}
            </h1>
            <p class="text-xs sm:text-sm text-[#41413f] leading-relaxed break-words">
                {{ $message }}
            </p>
        </div>

        @if(!empty($record))
            <!-- Order Summary Card (Deep Marine Sky #164e72) -->
            <div class="bg-[#164e72] text-white p-3.5 sm:p-5 rounded-xl sm:rounded-2xl shadow-sm text-xs space-y-2 text-left">
                <div class="flex justify-between items-baseline gap-2 border-b border-sky-400/20 pb-2">
                    <span class="text-sky-200 text-[11px] shrink-0">No. Surat:</span>
                    <span class="font-mono-code font-bold text-white text-xs break-all text-right">{{ $record->nomor_surat ?: '-' }}</span>
                </div>
                <div class="flex justify-between items-baseline gap-2 border-b border-sky-400/20 pb-2">
                    <span class="text-sky-200 text-[11px] shrink-0">Pemohon:</span>
                    <span class="font-bold text-white text-xs text-right">{{ $record->nama_pembuat }}</span>
                </div>
                <div class="flex justify-between items-baseline gap-2 border-b border-sky-400/20 pb-2">
                    <span class="text-sky-200 text-[11px] shrink-0">Dept / Lokasi:</span>
                    <span class="text-sky-100 text-xs text-right">{{ $record->departemen }} &bull; {{ $record->lokasi }}</span>
                </div>
                <div class="flex justify-between items-baseline gap-2 border-b border-sky-400/20 pb-2">
                    <span class="text-sky-200 text-[11px] shrink-0">Grand Total:</span>
                    <span class="text-[#fde99b] font-mono-code font-bold text-xs sm:text-sm text-right">{{ $record->formatted_grand_total }}</span>
                </div>
                <div class="flex justify-between items-center pt-1">
                    <span class="text-sky-200 text-[11px] shrink-0">Status:</span>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $record->status_approval === 'approved' ? 'bg-[#9bd8a9] text-[#030302]' : ($record->status_approval === 'rejected' ? 'bg-[#ff4500] text-white' : 'bg-[#fde99b] text-[#030302]') }}">
                        {{ $record->approval_status_label }}
                    </span>
                </div>
            </div>
        @endif

        <!-- Buttons -->
        <div class="pt-2 flex flex-col gap-2.5">
            @if(!empty($record) && $record->isFullyApproved())
                <a href="{{ route('order-barang.preview', $record) }}" 
                    class="w-full min-h-[46px] py-3 px-5 bg-[#164e72] hover:bg-[#0f3650] active:scale-[0.99] text-white font-bold text-xs sm:text-sm rounded-full transition shadow-md flex items-center justify-center space-x-2">
                    <span>Buka & Cetak PDF Resmi</span>
                    <span class="text-[#fde99b]">&rarr;</span>
                </a>
            @elseif(!empty($record))
                <a href="{{ route('order-barang.preview', $record) }}" 
                    class="w-full min-h-[46px] py-3 px-5 bg-[#164e72] hover:bg-[#0f3650] active:scale-[0.99] text-white font-bold text-xs sm:text-sm rounded-full transition shadow-md flex items-center justify-center space-x-2">
                    <span>Lihat Halaman Status Lengkap</span>
                    <span class="text-[#fde99b]">&rarr;</span>
                </a>
            @endif

            <button onclick="window.close();" 
                class="w-full min-h-[40px] py-2.5 px-4 text-xs font-semibold text-[#41413f] hover:text-[#030302] bg-[#f7f7f7] hover:bg-[#efefef] active:scale-[0.99] rounded-full border border-[#e1e1e1] transition flex items-center justify-center">
                Tutup Jendela Ini
            </button>
        </div>

        <div class="pt-3 border-t border-[#efefef] text-[11px] text-[#bebbba]">
            SuperNOC &bull; PT Global Media Data Prima
        </div>
    </div>

</body>
</html>
