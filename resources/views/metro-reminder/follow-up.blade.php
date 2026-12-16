<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>Catat Update Progress Metro &bull; {{ $record->nama_pelanggan }} - SuperNOC</title>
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

    <div class="max-w-lg w-full bg-white border border-white/60 rounded-2xl sm:rounded-3xl shadow-[0_20px_40px_rgba(0,0,0,0.06)] overflow-hidden my-auto">
        <!-- Header -->
        <div class="bg-[#030302] px-4 sm:px-6 py-4 sm:py-6 text-white flex items-center justify-between gap-3">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[10px] font-bold uppercase tracking-widest text-[#fde99b] block">SuperNOC &bull; Follow Up Progres</span>
                <h1 class="text-lg sm:text-2xl font-serif-headline font-normal text-white break-words">Catat Update Progress Metro</h1>
            </div>
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-[#164e72] text-white flex items-center justify-center shrink-0 shadow-sm">
                <svg class="w-4 h-4 sm:w-5 sm:h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
            </div>
        </div>

        <form action="{{ request()->fullUrl() }}" method="POST" class="p-4 sm:p-7 md:p-8 space-y-4 sm:space-y-5">
            @csrf

            <!-- Ringkasan Sirkit (Deep Marine Sky #164e72) -->
            <div class="bg-[#164e72] text-white p-3.5 sm:p-5 rounded-xl sm:rounded-2xl shadow-sm text-xs space-y-2.5">
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-baseline gap-0.5 sm:gap-2 border-b border-sky-400/20 pb-2">
                    <span class="text-sky-200 text-[11px] shrink-0">Pelanggan:</span>
                    <span class="font-bold text-white text-xs sm:text-sm break-words text-left sm:text-right">{{ $record->nama_pelanggan }}</span>
                </div>
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-baseline gap-0.5 sm:gap-2 border-b border-sky-400/20 pb-2">
                    <span class="text-sky-200 text-[11px] shrink-0">Vendor Metro:</span>
                    <span class="font-bold text-white text-xs sm:text-sm break-words text-left sm:text-right">{{ $record->nama_metro }}</span>
                </div>
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-baseline gap-0.5 sm:gap-2 border-b border-sky-400/20 pb-2">
                    <span class="text-sky-200 text-[11px] shrink-0">ID Metro / Circuit:</span>
                    <span class="font-mono-code text-white font-semibold text-xs sm:text-sm break-all text-left sm:text-right">{{ $record->id_metro ?: '-' }}</span>
                </div>
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-baseline gap-0.5 sm:gap-2">
                    <span class="text-sky-200 text-[11px] shrink-0">Durasi Gangguan:</span>
                    <span class="text-[#fde99b] font-bold text-xs sm:text-sm text-left sm:text-right">{{ $record->duration_string }}</span>
                </div>
            </div>

            <!-- Nama Petugas -->
            <div>
                <label for="user_name" class="block text-xs font-semibold text-[#030302] mb-1.5">
                    Nama Petugas NOC / Pengupdate:
                </label>
                <input type="text" id="user_name" name="user_name" 
                    value="{{ auth()->check() ? auth()->user()->name : '' }}" 
                    placeholder="Contoh: Iwan Susilo / NOC Shift 1" 
                    required
                    class="w-full px-3.5 sm:px-4 py-3 text-sm rounded-xl sm:rounded-2xl bg-[#f7f7f7] border border-[#e1e1e1] text-[#030302] placeholder-[#bebbba] focus:outline-none focus:ring-2 focus:ring-[#164e72] focus:border-[#164e72] transition">
            </div>

            <!-- Catatan Progress -->
            <div>
                <label for="note" class="block text-xs font-semibold text-[#030302] mb-1.5">
                    Catatan Perkembangan / Estimasi Terkini:
                </label>
                <textarea id="note" name="note" rows="4" required
                    placeholder="Tuliskan perkembangan perbaikan, estimasi dari vendor, atau update yang telah disampaikan ke pelanggan..."
                    class="w-full px-3.5 sm:px-4 py-3 text-sm rounded-xl sm:rounded-2xl bg-[#f7f7f7] border border-[#e1e1e1] text-[#030302] placeholder-[#bebbba] focus:outline-none focus:ring-2 focus:ring-[#164e72] focus:border-[#164e72] transition leading-relaxed"></textarea>

                <!-- Quick Chips -->
                <div class="mt-2.5 space-y-1.5">
                    <span class="text-[10px] text-[#41413f] font-medium block">Templat Cepat:</span>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" onclick="setNote('Sudah koordinasi dengan PIC vendor metro, tim teknisi sedang otw menuju lokasi kabel FO yang terindikasi putus.')" class="text-[11px] bg-[#e2f1f8] hover:bg-[#cdeaf7] active:scale-95 text-[#164e72] px-2.5 sm:px-3 py-1.5 rounded-full border border-[#bfe2f5] font-medium transition text-left">
                            Teknisi OTW Lokasi
                        </button>
                        <button type="button" onclick="setNote('Sedang proses penyambungan (splicing core FO) oleh vendor di tiang terdekat. Estimasi selesai 30-45 menit.')" class="text-[11px] bg-[#e2f1f8] hover:bg-[#cdeaf7] active:scale-95 text-[#164e72] px-2.5 sm:px-3 py-1.5 rounded-full border border-[#bfe2f5] font-medium transition text-left">
                            Splicing Core FO
                        </button>
                        <button type="button" onclick="setNote('Update status telah disampaikan kepada pihak pelanggan via email dan WA. Tim memantau stabilitas link.')" class="text-[11px] bg-[#e2f1f8] hover:bg-[#cdeaf7] active:scale-95 text-[#164e72] px-2.5 sm:px-3 py-1.5 rounded-full border border-[#bfe2f5] font-medium transition text-left">
                            Update ke Pelanggan
                        </button>
                    </div>
                </div>
            </div>

            <!-- Submit Buttons -->
            <div class="pt-2 sm:pt-3 flex flex-col gap-2.5">
                <button type="submit" class="w-full min-h-[46px] py-3 px-5 bg-[#164e72] hover:bg-[#0f3650] active:scale-[0.99] text-white font-bold text-xs sm:text-sm rounded-full transition shadow-md flex items-center justify-center space-x-2">
                    <svg class="w-4 h-4 text-white shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                    <span>Simpan & Tandai Sudah Follow Up</span>
                </button>
                <a href="{{ $record->getSignedViewUrl() }}" class="w-full min-h-[40px] py-2.5 px-4 text-center text-xs text-[#41413f] hover:text-[#030302] font-semibold transition flex items-center justify-center">
                    Kembali ke Halaman Progress
                </a>
            </div>
        </form>
    </div>

    <script>
        function setNote(text) {
            const textarea = document.getElementById('note');
            textarea.value = text;
            textarea.focus();
        }
    </script>

</body>
</html>
