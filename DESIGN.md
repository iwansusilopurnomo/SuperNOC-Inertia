# SuperNOC React — Design System & UI/UX Guidelines (`DESIGN.md`)

> Panduan desain, UI/UX, komponen, dan performa resmi untuk **SuperNOC React** (`D:\Laravel\supernoc-react`).  
> Semua modul di **Fase 2 (Data Center & Data Inventory)**, **Fase 3 (Request List)**, dan **Fase 4 (Support, Operational & User Management)** WAJIB mengikuti standar ini agar tampilan dan interaksi 100% konsisten dengan Fase 1.

---

## 1. Visual Identity & Theme System

SuperNOC menggabungkan **Arcade Editorial Light** (kanvas putih bersih + aksen tunggal Electric Voltage Blue) dengan **Filament-Style True-Black Dark Mode** (Zinc 950/900/800, tanpa tint biru).

### Light Mode Tokens
| Role | Hex | Usage |
|---|---|---|
| Voltage Blue (Primary CTA & Accent) | `#2142e7` | Tombol utama (`.arcade-btn-primary`), active nav, focus border, icon highlight |
| Deep Voltage | `#182fa5` | Hover primary CTA, 1px inset ring |
| Midnight Ink | `#111827` | Heading utama, dark filter button (`.arcade-btn-dark`) |
| Slate 700 / 600 | `#374151` / `#4b5563` | Label form, body text, table cells |
| Slate 500 | `#70747d` | Subtitle, helper text, placeholder, muted icon |
| Paper White | `#ffffff` | Card, sidebar, topbar, modal, input background |
| Fog 50 | `#f9fafb` | Page canvas, toolbar tint, table header |
| Fog 100 | `#f3f4f6` | Tab track, icon container, subtle hover |
| Mist 200 | `#e5e7eb` | Hairline border (border only, bukan fill) |

### Dark Mode Tokens (`html.dark`, tersimpan di `localStorage.supernoc_theme`)
- **Canvas, Sidebar, Header, Inputs:** `#09090b` (Zinc 950 — hitam pekat)
- **Card, Modal, Dropdown:** `#18181b` (Zinc 900)
- **Nested Surface, Ghost Button, Active Tab:** `#27272a` (Zinc 800)
- **Borders / Dividers:** `rgba(255, 255, 255, 0.08)`
- **Headings / Body / Muted:** `#fafafa` / `#a1a1aa` / `#71717a`
- Inisialisasi dark mode dijalankan inline di `<head>` [app.blade.php](resources/views/app.blade.php) untuk mencegah white-flash saat reload.

### Semantic Status Badges
- **Closed / Aktif / Terkirim / Success:** Hijau (`bg-emerald-50 text-emerald-700 border border-emerald-200` + dot `bg-emerald-500`). Di dark mode otomatis menjadi translucent `emerald-500/14` + `emerald-400`.
- **Open / Nonaktif / Error:** Merah (`bg-rose-50 text-rose-700 border border-rose-200` + dot `bg-rose-500`). Di dark mode otomatis menjadi translucent `rose-500/14` + `rose-400`.

---

## 2. Typography & Icons

### Font
- **Primary UI Font:** `Plus Jakarta Sans` (`400, 500, 600, 700, 800`) dimuat via Google Fonts di [app.blade.php](resources/views/app.blade.php) dan diset pada `--font-sans` & `--font-jakarta` di [app.css](resources/css/app.css).
- **Monospace Font:** `JetBrains Mono` (`400, 500`) untuk ID Metro, kode reseller, nomor tiket, VLAN, IP address, dan kredensial.

### Icons (WAJIB Reicon)
- **100% menggunakan `reicon-react` (https://reicon.dev/)**, diekspor terpusat melalui [resources/js/components/icons.ts](resources/js/components/icons.ts).
- **JANGAN** mengimpor `lucide-react` atau `@remixicon/react` secara langsung. Jika butuh icon baru, tambahkan export-nya di `icons.ts` dari `reicon-react`.
- **Setiap tipe kartu/metrik** harus memakai icon Reicon yang berbeda & relevan (contoh di Dashboard: Juniper MX204 → `Server`, SFP 10G → `CpuBolt`, QSFP 40G → `Zap`, QSFP100G LR4 → `Global`, QSFP100G CWDM4 → `ArrowSwapHorizontal`, Kabel Patch Core → `CableLink`).

---

## 3. App Shell & Navigation ([AppLayout.tsx](resources/js/layouts/AppLayout.tsx))

- **Sidebar:** Lebar `w-64`, `lg:sticky lg:top-0 lg:h-screen` (tetap diam di tempat saat halaman di-scroll), latar putih (light) / `#09090b` (dark), tanpa footer profil di bawah sidebar. Grup menu selain `General` bersifat **collapsible** dengan label title-case + chevron kanan.
  - Light mode active: `bg-[#2142e7]/[0.08] text-[#2142e7] font-semibold`.
  - Dark mode (ala Filament): active item memakai fill `rgba(255, 255, 255, 0.05)` + teks & icon biru terang `#38bdf8`; item non-aktif teks putih `#e4e4e7` + icon `#71717a` + hover `rgba(255, 255, 255, 0.05)`.
- **Top Header (`h-16` sticky):**
  - Kiri: Tombol hamburger (mobile) + judul halaman (`text-[18px] font-semibold`).
  - Kanan: Tombol Global Search (`Cari cepat... Ctrl K`, `h-9`) + **Avatar-only circular profile button (`h-9 w-9 rounded-full`)**.
- **Profile Dropdown Menu (saat avatar diklik):**
  1. Info user (avatar, nama, email).
  2. Segmented **Light / Dark Mode** switcher (`Sun` & `Moon`).
  3. **Ganti Foto Profil** (modal upload + preview + hapus foto, endpoint `/profile/avatar`).
  4. **Ganti Password** (modal dengan validasi password saat ini & konfirmasi, endpoint `/profile/password`).
  5. **Sign Out** (`POST /logout`).

---

## 4. Standard CRUD Page Layout (WAJIB untuk Semua Modul)

Setiap halaman resource/CRUD WAJIB mengikuti struktur berikut:

1. **Tab Filter (opsional, misal tab bulan/status):**
   - Selalu **rata tengah** (`flex justify-center overflow-x-auto pb-0.5`) menggunakan `.arcade-tab-track` dengan `.arcade-tab-active` / `.arcade-tab-inactive`.
2. **Main Card (`.arcade-card`):**
   - **JANGAN** tambahkan `overflow-hidden` di `.arcade-card` agar dropdown custom tidak pernah terpotong. Terapkan `overflow-x-auto` hanya pada wrapper `<table>`.
3. **Card Header Row (`px-5 py-4 rounded-t-[16px] border-b border-[#e5e7eb]`):**
   - **WAJIB ada Heading & Deskripsi** di sisi kiri (`<h2 className="text-[15px] font-semibold">` + `<p className="mt-0.5 text-xs text-[#70747d]">`).
   - Sisi kanan: Tombol Bulk Delete (muncul saat ada baris dipilih), tombol aksi sekunder (`.arcade-btn-ghost h-9`), dan Primary CTA (`.arcade-btn-primary h-9`).
4. **Search & Filter Toolbar (`px-5 py-3.5 bg-[#f9fafb]/60 border-b border-[#e5e7eb]`):**
   - **Tinggi seragam `h-9` (36px)** dan radius `rounded-[10px]` untuk semua search input, `<Select size="sm" />`, date input, dan tombol toolbar.
   - Jika halaman memiliki **≥ 4 filter**: gunakan tombol **Filter Lanjutan** (collapsible grid 5–6 kolom dengan label jelas + badge jumlah filter aktif + tombol `Reset`).
   - Jika halaman memiliki **1–3 filter**: tampilkan sejajar rapi di kanan search bar + tombol `Reset` jika ada filter aktif.

---

## 5. Dropdowns (`native(false)` WAJIB)

- **0 elemen `<select>` native browser** di seluruh aplikasi.
- Selalu gunakan komponen [resources/js/components/Select.tsx](resources/js/components/Select.tsx):
  - `size="sm"` (`h-9`) untuk toolbar & filter.
  - `size="md"` (`h-10`) untuk form dalam modal.
  - `align="right"` untuk dropdown yang berada di tepi kanan layar (seperti `10 / hal` atau filter paling kanan).
  - `searchable={false}` untuk daftar singkat (≤ 5 opsi); otomatis searchable jika ≥ 6 opsi.

---

## 6. Tables

- **Semua header (`<th>`) dan isi kolom (`<td>`) rata tengah (`text-center`)**, termasuk badge status, tombol aksi, kode/ID copyable (`justify-center`), dan teks yang dipotong (`mx-auto`).
- Pagination menggunakan [Pagination.tsx](resources/js/components/Pagination.tsx) dengan `preserveState: true` dan `preserveScroll: true`.
- Sediakan checkbox seleksi baris + **Bulk Delete** untuk semua modul CRUD.

---

## 7. Modals (Create/Edit & View Detail)

Gunakan [resources/js/components/Modal.tsx](resources/js/components/Modal.tsx) (mendukung `headerBadge`, `footer`, `maxWidth`, tutup `Esc`, backdrop blur, dan body scroll lock).

### Create / Edit Modal (1:1 Filament Parity)
- Kelompokkan field ke dalam section card (`rounded-[14px] border border-[#e5e7eb] bg-[#f9fafb]/60 p-4`) lengkap dengan icon Reicon.
- Pertahankan 100% parity dengan schema Filament lama: auto-calculate durasi, conditional toggle + repeater, upload gambar/lampiran, auto-fill relasi, dan side-effect bisnis.
- Untuk form input berulang (seperti Log / Barang Masuk / Barang Keluar), sediakan tombol **Buat & Buat Lainnya** (`Create & create another`) di sebelah tombol primary **Simpan / Buat** agar user bisa input data berikutnya tanpa menutup modal.

### View Detail Modal
- **Header:** Judul utama (nama pelanggan/item) + subtitle + `headerBadge` (status hijau/merah atau badge kode).
- **Body:** Bar metrik cepat (3–4 kartu ringkas), diikuti kartu putih terstruktur (`rounded-[14px] border border-[#e5e7eb] bg-white`) memakai `<dl>` key-value atau blok narasi/timeline vertikal.
- **Sticky Footer:** Tombol aksi langsung (Preview PDF, Edit, Follow-Up/Close, Tutup).

---

## 8. Performance & Backend Conventions

- **Tanpa polling agresif:** Jangan pernah gunakan auto-poll 5 detik; gunakan `Cache::remember` + tombol manual **Refresh Data** dan invalidasi cache saat `store`/`update`/`destroy`.
- **Single Grouped Query:** Untuk tab badge / statistik / chart, gunakan 1 query `GROUP BY` + cache (bukan N+1 `COUNT(*)`).
- **External API → Local DB Sync:** Data dari API eksternal (seperti `Reseller` dari Invoice GMDP) disimpan di tabel lokal, di-sync otomatis harian via Laravel Scheduler (`routes/console.php`) dalam `DB::transaction()` (hapus data lama & ganti hasil sync terbaru, hanya jika API sukses dan tidak kosong), serta fallback `syncIfStale()`.
- **Kompatibilitas Route Lama:** Semua route PDF DomPDF (`/print-*`), approval signed URLs, webhook GoWA, dan SSO di `routes/web.php` tetap dipertahankan tanpa perubahan URL.
