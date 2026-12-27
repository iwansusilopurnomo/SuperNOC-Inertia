<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SystemHealthController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WhatsappGatewayController;
use App\Http\Controllers\Admin\WhatsappMessageController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ClientManagement\ActivityLogController;
use App\Http\Controllers\ClientManagement\AktivasiClientController;
use App\Http\Controllers\ClientManagement\DaftarMetroController;
use App\Http\Controllers\ClientManagement\DaftarVendorController;
use App\Http\Controllers\ClientManagement\EmailController;
use App\Http\Controllers\ClientManagement\EndUserLogController;
use App\Http\Controllers\ClientManagement\MetroReminderController;
use App\Http\Controllers\ClientManagement\PemasanganEndUserController;
use App\Http\Controllers\ClientManagement\ResellerController;
use App\Http\Controllers\ClientManagement\ResellerProfileController;
use App\Http\Controllers\DataCenter\DataCenterVisitController;
use App\Http\Controllers\DataCenter\DataInterkoneksiController;
use App\Http\Controllers\DataCenter\DataOtbController;
use App\Http\Controllers\DataCenter\GoodsInController;
use App\Http\Controllers\DataCenter\GoodsOutController;
use App\Http\Controllers\DataCenter\KonfirmasiCrossConnectController;
use App\Http\Controllers\DataInventory\DataBarangKeluarController;
use App\Http\Controllers\DataInventory\DataInventoryController;
use App\Http\Controllers\Operational\CalendarController;
use App\Http\Controllers\Operational\TroubleDirectoryController;
use App\Http\Controllers\RequestList\InvoicePembelianController;
use App\Http\Controllers\RequestList\KunjunganPerusahaanController;
use App\Http\Controllers\RequestList\KwitansiController;
use App\Http\Controllers\RequestList\OrderBarangController as RequestListOrderBarangController;
use App\Http\Controllers\RequestList\PemutusanLayananController;
use App\Http\Controllers\RequestList\PerubahanDataPelangganController;
use App\Http\Controllers\RequestList\PurchaseOrderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataCenterVisitApprovalController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MetroFollowUpController;
use App\Http\Controllers\PurchaseOrderAttachmentController;
use App\Http\Controllers\SsoRedirectController;
use App\Http\Middleware\EnforceRoutePermission;
use App\Models\PemutusanLayananPelanggan;
use App\Models\PerubahanDataPelanggan;
use App\Models\PurchaseOrder;
use App\Models\DataCenterVisit;
use App\Models\ActivityLogs;
use App\Models\GoodsIn;
use App\Models\GoodsOut;
use App\Models\InvoicePembelian;
use App\Models\Kwitansi;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;

// =========================================================================
// Auth Routes (Inertia + React)
// =========================================================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// =========================================================================
// Authenticated App Routes (Inertia + React — Phase 1: Dashboard & Client Management)
// =========================================================================
Route::middleware(['auth', EnforceRoutePermission::class])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/api-web/global-search', GlobalSearchController::class)->name('global-search');
    Route::get('/api-web/resellers/search', [ActivityLogController::class, 'searchResellers'])->name('resellers.search');

    // Profile (Avatar & Password)
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // Client Management
    Route::get('/data-reseller', [ResellerController::class, 'index'])->name('resellers.index');
    Route::get('/data-reseller/{reseller}', [ResellerProfileController::class, 'show'])
        ->whereNumber('reseller')
        ->name('resellers.show');

    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
    Route::post('/activity-logs', [ActivityLogController::class, 'store'])->name('activity-logs.store');
    Route::get('/activity-logs/import-template', [ActivityLogController::class, 'downloadImportTemplate'])->name('activity-logs.import-template');
    Route::post('/activity-logs/import', [ActivityLogController::class, 'importExcel'])->name('activity-logs.import');
    Route::get('/activity-logs/export', [ActivityLogController::class, 'exportExcel'])->name('activity-logs.export');
    Route::get('/activity-logs/export-metro', [ActivityLogController::class, 'exportMetroKendala'])->name('activity-logs.export-metro');
    Route::post('/activity-logs/bulk-delete', [ActivityLogController::class, 'bulkDestroy'])->name('activity-logs.bulk-destroy');
    Route::put('/activity-logs/{activityLog}', [ActivityLogController::class, 'update'])->name('activity-logs.update');
    Route::delete('/activity-logs/{activityLog}', [ActivityLogController::class, 'destroy'])->name('activity-logs.destroy');

    Route::get('/aktivasi-client', [AktivasiClientController::class, 'index'])->name('aktivasi-client.index');
    Route::post('/aktivasi-client', [AktivasiClientController::class, 'store'])->name('aktivasi-client.store');
    Route::post('/aktivasi-client/bulk-delete', [AktivasiClientController::class, 'bulkDestroy'])->name('aktivasi-client.bulk-destroy');
    Route::post('/aktivasi-client/{aktivasiClient}', [AktivasiClientController::class, 'update'])->name('aktivasi-client.update-post');
    Route::put('/aktivasi-client/{aktivasiClient}', [AktivasiClientController::class, 'update'])->name('aktivasi-client.update');
    Route::delete('/aktivasi-client/{aktivasiClient}', [AktivasiClientController::class, 'destroy'])->name('aktivasi-client.destroy');

    Route::get('/end-user-logs', [EndUserLogController::class, 'index'])->name('end-user-logs.index');
    Route::post('/end-user-logs', [EndUserLogController::class, 'store'])->name('end-user-logs.store');
    Route::get('/end-user-logs/export', [EndUserLogController::class, 'exportExcel'])->name('end-user-logs.export');
    Route::post('/end-user-logs/bulk-delete', [EndUserLogController::class, 'bulkDestroy'])->name('end-user-logs.bulk-destroy');
    Route::put('/end-user-logs/{endUserLog}', [EndUserLogController::class, 'update'])->name('end-user-logs.update');
    Route::delete('/end-user-logs/{endUserLog}', [EndUserLogController::class, 'destroy'])->name('end-user-logs.destroy');

    Route::get('/pemasangan-end-user', [PemasanganEndUserController::class, 'index'])->name('pemasangan-end-user.index');
    Route::post('/pemasangan-end-user', [PemasanganEndUserController::class, 'store'])->name('pemasangan-end-user.store');
    Route::post('/pemasangan-end-user/bulk-delete', [PemasanganEndUserController::class, 'bulkDestroy'])->name('pemasangan-end-user.bulk-destroy');
    Route::put('/pemasangan-end-user/{pemasanganEndUser}', [PemasanganEndUserController::class, 'update'])->name('pemasangan-end-user.update');
    Route::delete('/pemasangan-end-user/{pemasanganEndUser}', [PemasanganEndUserController::class, 'destroy'])->name('pemasangan-end-user.destroy');

    Route::get('/daftar-metro', [DaftarMetroController::class, 'index'])->name('daftar-metro.index');
    Route::post('/daftar-metro', [DaftarMetroController::class, 'store'])->name('daftar-metro.store');
    Route::post('/daftar-metro/bulk-delete', [DaftarMetroController::class, 'bulkDestroy'])->name('daftar-metro.bulk-destroy');
    Route::put('/daftar-metro/{daftarMetro}', [DaftarMetroController::class, 'update'])->name('daftar-metro.update');
    Route::delete('/daftar-metro/{daftarMetro}', [DaftarMetroController::class, 'destroy'])->name('daftar-metro.destroy');

    Route::get('/daftar-vendor', [DaftarVendorController::class, 'index'])->name('daftar-vendor.index');
    Route::post('/daftar-vendor', [DaftarVendorController::class, 'store'])->name('daftar-vendor.store');
    Route::post('/daftar-vendor/bulk-delete', [DaftarVendorController::class, 'bulkDestroy'])->name('daftar-vendor.bulk-destroy');
    Route::put('/daftar-vendor/{daftarVendor}', [DaftarVendorController::class, 'update'])->name('daftar-vendor.update');
    Route::delete('/daftar-vendor/{daftarVendor}', [DaftarVendorController::class, 'destroy'])->name('daftar-vendor.destroy');

    Route::get('/emails', [EmailController::class, 'index'])->name('emails.index');
    Route::post('/emails', [EmailController::class, 'store'])->name('emails.store');
    Route::put('/emails/{email}', [EmailController::class, 'update'])->name('emails.update');
    Route::post('/emails/{email}/send', [EmailController::class, 'sendEmail'])->name('emails.send');
    Route::post('/emails/bulk-delete', [EmailController::class, 'bulkDestroy'])->name('emails.bulk-destroy');
    Route::delete('/emails/{email}', [EmailController::class, 'destroy'])->name('emails.destroy');

    Route::get('/metro-reminders', [MetroReminderController::class, 'index'])->name('metro-reminders.index');
    Route::post('/metro-reminders', [MetroReminderController::class, 'store'])->name('metro-reminders.store');
    Route::post('/metro-reminders/check-schedule', [MetroReminderController::class, 'checkSchedule'])->name('metro-reminders.check-schedule');
    Route::put('/metro-reminders/{metroReminder}', [MetroReminderController::class, 'update'])->name('metro-reminders.update');
    Route::post('/metro-reminders/{metroReminder}/send-wa', [MetroReminderController::class, 'sendWaNow'])->name('metro-reminders.send-wa');
    Route::post('/metro-reminders/{metroReminder}/follow-up', [MetroReminderController::class, 'followUp'])->name('metro-reminders.follow-up');
    Route::post('/metro-reminders/{metroReminder}/close', [MetroReminderController::class, 'close'])->name('metro-reminders.close');
    Route::delete('/metro-reminders/{metroReminder}', [MetroReminderController::class, 'destroy'])->name('metro-reminders.destroy');

    // Data Center (Phase 2)
    Route::get('/goods-in', [GoodsInController::class, 'index'])->name('goods-in.index');
    Route::post('/goods-in', [GoodsInController::class, 'store'])->name('goods-in.store');
    Route::post('/goods-in/bulk-delete', [GoodsInController::class, 'bulkDestroy'])->name('goods-in.bulk-destroy');
    Route::put('/goods-in/{goodsIn}', [GoodsInController::class, 'update'])->name('goods-in.update');
    Route::delete('/goods-in/{goodsIn}', [GoodsInController::class, 'destroy'])->name('goods-in.destroy');

    Route::get('/goods-out', [GoodsOutController::class, 'index'])->name('goods-out.index');
    Route::post('/goods-out', [GoodsOutController::class, 'store'])->name('goods-out.store');
    Route::post('/goods-out/bulk-delete', [GoodsOutController::class, 'bulkDestroy'])->name('goods-out.bulk-destroy');
    Route::put('/goods-out/{goodsOut}', [GoodsOutController::class, 'update'])->name('goods-out.update');
    Route::delete('/goods-out/{goodsOut}', [GoodsOutController::class, 'destroy'])->name('goods-out.destroy');

    Route::get('/data-center-visits', [DataCenterVisitController::class, 'index'])->name('data-center-visits.index');
    Route::post('/data-center-visits', [DataCenterVisitController::class, 'store'])->name('data-center-visits.store');
    Route::post('/data-center-visits/bulk-delete', [DataCenterVisitController::class, 'bulkDestroy'])->name('data-center-visits.bulk-destroy');
    Route::post('/data-center-visits/{dataCenterVisit}/send-wa', [DataCenterVisitController::class, 'sendWhatsappApproval'])->name('data-center-visits.send-wa');
    Route::post('/data-center-visits/{dataCenterVisit}', [DataCenterVisitController::class, 'update'])->name('data-center-visits.update-post');
    Route::put('/data-center-visits/{dataCenterVisit}', [DataCenterVisitController::class, 'update'])->name('data-center-visits.update');
    Route::delete('/data-center-visits/{dataCenterVisit}', [DataCenterVisitController::class, 'destroy'])->name('data-center-visits.destroy');

    Route::get('/data-otb', [DataOtbController::class, 'index'])->name('data-otb.index');
    Route::post('/data-otb', [DataOtbController::class, 'store'])->name('data-otb.store');
    Route::post('/data-otb/bulk-delete', [DataOtbController::class, 'bulkDestroy'])->name('data-otb.bulk-destroy');
    Route::get('/data-otb/{dataOtb}', [DataOtbController::class, 'show'])->whereNumber('dataOtb')->name('data-otb.show');
    Route::put('/data-otb/{dataOtb}/ports/{portNumber}', [DataOtbController::class, 'updatePort'])->whereNumber(['dataOtb', 'portNumber'])->name('data-otb.ports.update');
    Route::delete('/data-otb/{dataOtb}/ports/{portNumber}', [DataOtbController::class, 'destroyPort'])->whereNumber(['dataOtb', 'portNumber'])->name('data-otb.ports.destroy');
    Route::put('/data-otb/{dataOtb}', [DataOtbController::class, 'update'])->name('data-otb.update');
    Route::delete('/data-otb/{dataOtb}', [DataOtbController::class, 'destroy'])->name('data-otb.destroy');

    Route::get('/data-interkoneksi', [DataInterkoneksiController::class, 'index'])->name('data-interkoneksi.index');
    Route::post('/data-interkoneksi', [DataInterkoneksiController::class, 'store'])->name('data-interkoneksi.store');
    Route::post('/data-interkoneksi/bulk-delete', [DataInterkoneksiController::class, 'bulkDestroy'])->name('data-interkoneksi.bulk-destroy');
    Route::put('/data-interkoneksi/{dataInterkoneksi}', [DataInterkoneksiController::class, 'update'])->name('data-interkoneksi.update');
    Route::delete('/data-interkoneksi/{dataInterkoneksi}', [DataInterkoneksiController::class, 'destroy'])->name('data-interkoneksi.destroy');

    Route::get('/konfirmasi-cross-connect', [KonfirmasiCrossConnectController::class, 'index'])->name('konfirmasi-cross-connect.index');

    // Data Inventory (Phase 2)
    Route::get('/data-inventory', [DataInventoryController::class, 'index'])->name('data-inventory.index');
    Route::post('/data-inventory', [DataInventoryController::class, 'store'])->name('data-inventory.store');
    Route::post('/data-inventory/bulk-delete', [DataInventoryController::class, 'bulkDestroy'])->name('data-inventory.bulk-destroy');
    Route::put('/data-inventory/{dataInventory}', [DataInventoryController::class, 'update'])->name('data-inventory.update');
    Route::delete('/data-inventory/{dataInventory}', [DataInventoryController::class, 'destroy'])->name('data-inventory.destroy');

    Route::get('/data-barang-keluar', [DataBarangKeluarController::class, 'index'])->name('data-barang-keluar.index');
    Route::post('/data-barang-keluar', [DataBarangKeluarController::class, 'store'])->name('data-barang-keluar.store');
    Route::post('/data-barang-keluar/bulk-delete', [DataBarangKeluarController::class, 'bulkDestroy'])->name('data-barang-keluar.bulk-destroy');
    Route::post('/data-barang-keluar/{dataBarangKeluar:id}', [DataBarangKeluarController::class, 'update'])->name('data-barang-keluar.update-post');
    Route::put('/data-barang-keluar/{dataBarangKeluar:id}', [DataBarangKeluarController::class, 'update'])->name('data-barang-keluar.update');
    Route::delete('/data-barang-keluar/{dataBarangKeluar:id}', [DataBarangKeluarController::class, 'destroy'])->name('data-barang-keluar.destroy');

    // Request List (Phase 3)
    Route::get('/api-web/resellers/lookup', [PerubahanDataPelangganController::class, 'lookupResellers'])->name('resellers.lookup');

    Route::get('/pemutusan-layanan', [PemutusanLayananController::class, 'index'])->name('pemutusan-layanan.index');
    Route::post('/pemutusan-layanan', [PemutusanLayananController::class, 'store'])->name('pemutusan-layanan.store');
    Route::post('/pemutusan-layanan/bulk-delete', [PemutusanLayananController::class, 'bulkDestroy'])->name('pemutusan-layanan.bulk-destroy');
    Route::put('/pemutusan-layanan/{pemutusanLayanan}', [PemutusanLayananController::class, 'update'])->name('pemutusan-layanan.update');
    Route::delete('/pemutusan-layanan/{pemutusanLayanan}', [PemutusanLayananController::class, 'destroy'])->name('pemutusan-layanan.destroy');

    Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
    Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])->name('purchase-orders.store');
    Route::post('/purchase-orders/bulk-delete', [PurchaseOrderController::class, 'bulkDestroy'])->name('purchase-orders.bulk-destroy');
    Route::post('/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'update'])->name('purchase-orders.update-post');
    Route::put('/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'update'])->name('purchase-orders.update');
    Route::delete('/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'destroy'])->name('purchase-orders.destroy');

    Route::get('/perubahan-data-pelanggan', [PerubahanDataPelangganController::class, 'index'])->name('perubahan-data-pelanggan.index');
    Route::post('/perubahan-data-pelanggan', [PerubahanDataPelangganController::class, 'store'])->name('perubahan-data-pelanggan.store');
    Route::post('/perubahan-data-pelanggan/bulk-delete', [PerubahanDataPelangganController::class, 'bulkDestroy'])->name('perubahan-data-pelanggan.bulk-destroy');
    Route::post('/perubahan-data-pelanggan/{perubahanDataPelanggan}', [PerubahanDataPelangganController::class, 'update'])->name('perubahan-data-pelanggan.update-post');
    Route::put('/perubahan-data-pelanggan/{perubahanDataPelanggan}', [PerubahanDataPelangganController::class, 'update'])->name('perubahan-data-pelanggan.update');
    Route::delete('/perubahan-data-pelanggan/{perubahanDataPelanggan}', [PerubahanDataPelangganController::class, 'destroy'])->name('perubahan-data-pelanggan.destroy');

    Route::get('/kunjungan-perusahaan', [KunjunganPerusahaanController::class, 'index'])->name('kunjungan-perusahaan.index');
    Route::post('/kunjungan-perusahaan', [KunjunganPerusahaanController::class, 'store'])->name('kunjungan-perusahaan.store');
    Route::post('/kunjungan-perusahaan/bulk-delete', [KunjunganPerusahaanController::class, 'bulkDestroy'])->name('kunjungan-perusahaan.bulk-destroy');
    Route::put('/kunjungan-perusahaan/{kunjunganPerusahaan}', [KunjunganPerusahaanController::class, 'update'])->name('kunjungan-perusahaan.update');
    Route::delete('/kunjungan-perusahaan/{kunjunganPerusahaan}', [KunjunganPerusahaanController::class, 'destroy'])->name('kunjungan-perusahaan.destroy');

    Route::get('/invoice-pembelian', [InvoicePembelianController::class, 'index'])->name('invoice-pembelian.index');
    Route::post('/invoice-pembelian', [InvoicePembelianController::class, 'store'])->name('invoice-pembelian.store');
    Route::post('/invoice-pembelian/bulk-delete', [InvoicePembelianController::class, 'bulkDestroy'])->name('invoice-pembelian.bulk-destroy');
    Route::put('/invoice-pembelian/{invoicePembelian}', [InvoicePembelianController::class, 'update'])->name('invoice-pembelian.update');
    Route::delete('/invoice-pembelian/{invoicePembelian}', [InvoicePembelianController::class, 'destroy'])->name('invoice-pembelian.destroy');

    Route::get('/kwitansi', [KwitansiController::class, 'index'])->name('kwitansi.index');
    Route::post('/kwitansi', [KwitansiController::class, 'store'])->name('kwitansi.store');
    Route::post('/kwitansi/bulk-delete', [KwitansiController::class, 'bulkDestroy'])->name('kwitansi.bulk-destroy');
    Route::put('/kwitansi/{kwitansi}', [KwitansiController::class, 'update'])->name('kwitansi.update');
    Route::delete('/kwitansi/{kwitansi}', [KwitansiController::class, 'destroy'])->name('kwitansi.destroy');

    Route::get('/order-barang', [RequestListOrderBarangController::class, 'index'])->name('order-barang.index');
    Route::post('/order-barang', [RequestListOrderBarangController::class, 'store'])->name('order-barang.admin-store');
    Route::post('/order-barang/bulk-delete', [RequestListOrderBarangController::class, 'bulkDestroy'])->name('order-barang.bulk-destroy');
    Route::post('/order-barang/{orderBarang}/send-wa', [RequestListOrderBarangController::class, 'resendWa'])->name('order-barang.admin-send-wa');
    Route::post('/order-barang/{orderBarang}/approve-manual', [RequestListOrderBarangController::class, 'approveManual'])->name('order-barang.approve-manual');
    Route::put('/order-barang/{orderBarang}', [RequestListOrderBarangController::class, 'update'])->name('order-barang.update');
    Route::delete('/order-barang/{orderBarang}', [RequestListOrderBarangController::class, 'destroy'])->name('order-barang.destroy');

    // User Management, Audit Logs & WhatsApp Messages (Phase 4)
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::post('/users/bulk-delete', [UserController::class, 'bulkDestroy'])->name('users.bulk-destroy');
    Route::post('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::post('/roles/bulk-delete', [RoleController::class, 'bulkDestroy'])->name('roles.bulk-destroy');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');

    Route::get('/admin/system-health', [SystemHealthController::class, 'index'])->name('system-health.index');
    Route::post('/admin/system-health/clear-cache', [SystemHealthController::class, 'clearCache'])->name('system-health.clear-cache');

    Route::get('/admin/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::post('/admin/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
    Route::put('/admin/announcements/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
    Route::post('/admin/announcements/{announcement}/toggle', [AnnouncementController::class, 'toggleActive'])->name('announcements.toggle');
    Route::delete('/admin/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
    Route::post('/announcements/read-all', [AnnouncementController::class, 'markAllRead'])->name('announcements.read-all');
    Route::post('/announcements/{announcement}/read', [AnnouncementController::class, 'markRead'])->name('announcements.read');

    Route::get('/whatsapp-messages', [WhatsappMessageController::class, 'index'])->name('whatsapp-messages.index');
    Route::post('/whatsapp-messages/bulk-delete', [WhatsappMessageController::class, 'bulkDestroy'])->name('whatsapp-messages.bulk-destroy');
    Route::post('/whatsapp-messages/{whatsappMessage}/to-activity-log', [WhatsappMessageController::class, 'toActivityLog'])->name('whatsapp-messages.to-activity-log');
    Route::delete('/whatsapp-messages/{whatsappMessage}', [WhatsappMessageController::class, 'destroy'])->name('whatsapp-messages.destroy');

    Route::get('/whatsapp-gateway', [WhatsappGatewayController::class, 'index'])->name('whatsapp-gateway.index');
    Route::post('/whatsapp-gateway/devices', [WhatsappGatewayController::class, 'storeDevice'])->name('whatsapp-gateway.devices.store');
    Route::post('/whatsapp-gateway/devices/{device}/default', [WhatsappGatewayController::class, 'setDefault'])->name('whatsapp-gateway.devices.default');
    Route::post('/whatsapp-gateway/devices/{device}/connect', [WhatsappGatewayController::class, 'connectDevice'])->name('whatsapp-gateway.devices.connect');
    Route::get('/whatsapp-gateway/devices/{device}/status', [WhatsappGatewayController::class, 'deviceStatus'])->name('whatsapp-gateway.devices.status');
    Route::post('/whatsapp-gateway/devices/{device}/pair-code', [WhatsappGatewayController::class, 'pairCode'])->name('whatsapp-gateway.devices.pair-code');
    Route::post('/whatsapp-gateway/devices/{device}/logout', [WhatsappGatewayController::class, 'logoutDevice'])->name('whatsapp-gateway.devices.logout');
    Route::delete('/whatsapp-gateway/devices/{device}', [WhatsappGatewayController::class, 'destroyDevice'])->name('whatsapp-gateway.devices.destroy');
    Route::post('/whatsapp-gateway/send', [WhatsappGatewayController::class, 'sendMessage'])->name('whatsapp-gateway.send');

    // Operational: Kalender Operasional & Direktori Eskalasi / SOP Gangguan
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::post('/calendar/events', [CalendarController::class, 'store'])->name('calendar.events.store');
    Route::post('/calendar/events/{calendarEvent}/test-wa', [CalendarController::class, 'testWhatsapp'])->name('calendar.events.test-wa');
    Route::put('/calendar/events/{calendarEvent}', [CalendarController::class, 'update'])->name('calendar.events.update');
    Route::delete('/calendar/events/{calendarEvent}', [CalendarController::class, 'destroy'])->name('calendar.events.destroy');
    Route::get('/trouble-directory', [TroubleDirectoryController::class, 'index'])->name('trouble-directory.index');
    Route::post('/trouble-directory/companies', [TroubleDirectoryController::class, 'storeCompany'])->name('trouble-directory.companies.store');
    Route::put('/trouble-directory/companies/{troubleCompany}', [TroubleDirectoryController::class, 'updateCompany'])->name('trouble-directory.companies.update');
    Route::delete('/trouble-directory/companies/{troubleCompany}', [TroubleDirectoryController::class, 'destroyCompany'])->name('trouble-directory.companies.destroy');
    Route::post('/trouble-directory/companies/{troubleCompany}/procedures', [TroubleDirectoryController::class, 'storeProcedure'])->name('trouble-directory.procedures.store');
    Route::post('/trouble-directory/procedures/{troubleProcedure}', [TroubleDirectoryController::class, 'updateProcedure'])->name('trouble-directory.procedures.update-post');
    Route::put('/trouble-directory/procedures/{troubleProcedure}', [TroubleDirectoryController::class, 'updateProcedure'])->name('trouble-directory.procedures.update');
    Route::delete('/trouble-directory/procedures/{troubleProcedure}', [TroubleDirectoryController::class, 'destroyProcedure'])->name('trouble-directory.procedures.destroy');
});


Route::get('/approval/data-center-visit/{record}/{action}', [DataCenterVisitApprovalController::class, 'respond'])
    ->name('data-center-visit.approval')
    ->middleware('signed');

Route::prefix('metro-reminder')->name('metro-reminder.')->group(function () {
    Route::get('/{record}/view', [MetroFollowUpController::class, 'viewProgress'])
        ->name('view');
    Route::get('/{record}/follow-up', [MetroFollowUpController::class, 'showFollowUpForm'])
        ->name('follow-up');
    Route::post('/{record}/follow-up', [MetroFollowUpController::class, 'processFollowUp'])
        ->name('follow-up.process');
    Route::get('/{record}/close', [MetroFollowUpController::class, 'showCloseForm'])
        ->name('close');
    Route::post('/{record}/close', [MetroFollowUpController::class, 'processClose'])
        ->name('close.process');
});

Route::get('/print-pemutusan-layanan/{record}', function (PemutusanLayananPelanggan $record) {
    $tanggal = $record->tanggal_surat ? Carbon::parse($record->tanggal_surat) : Carbon::now();
    $bulan = str_pad($tanggal->month, 2, '0', STR_PAD_LEFT);

    // compute numeric part as id + 21
    $numPart = str_pad(((int) $record->id) + 21, 3, '0', STR_PAD_LEFT);

    $year = $tanggal->year;

    $vendor = $record->vendorTujuan->nama_vendor ?? 'unknown-vendor';
    $lokasi = $record->lokasi_pemasangan ?? 'unknown-lokasi';

    // sanitize parts for filenames (remove slashes and control chars)
    $sanitize = function ($s) {
        $s = preg_replace('/[\/\\\:\?\%\*\"\<\>\|]/', '-', $s);
        $s = preg_replace('/\s+/', ' ', trim($s));
        return $s;
    };

    // extract short location from long address (prefer token without kec/kab/prov/jawa)
    $extractLocation = function ($s) {
        $parts = array_map('trim', explode(',', $s));
        $stopwords = ['kec', 'kecamatan', 'kab', 'kabupaten', 'kota', 'prov', 'provinsi', 'jawa'];

        // Prefer second part if available and not empty
        if (isset($parts[1]) && $parts[1] !== '') {
            $candidate = mb_strtolower($parts[1]);
            // remove common prefixes like 'kec.'
            $candidate = preg_replace('/^kec\.?\s*/i', '', $candidate);
            $candidate = trim(preg_replace('/[^\p{L}\p{N}\s-]/u', ' ', $candidate));
            if ($candidate !== '') {
                return $candidate;
            }
        }

        foreach ($parts as $part) {
            $lower = mb_strtolower($part);
            $clean = preg_replace('/\b(' . implode('|', $stopwords) . ')\b/ui', '', $lower);
            $clean = trim(preg_replace('/[^\p{L}\p{N}\s-]/u', ' ', $clean));
            if ($clean !== '' && mb_strlen($clean) <= 40) {
                return $clean;
            }
        }

        // fallback: first part
        return mb_strtolower($parts[0] ?? 'unknown-lokasi');
    };

    // preserve vendor name casing from input but normalize leading PT to uppercase
    $vendorRaw = trim($vendor);
    // remove problematic characters but keep casing
    $vendorRaw = preg_replace('/[\/\\\:\?\%\*\"\<\>\|]/', '-', $vendorRaw);
    // normalize whitespace
    $vendorRaw = preg_replace('/\s+/', ' ', $vendorRaw);
    // normalize leading PT or PT. to 'PT'
    $vendorClean = preg_replace('/^\s*(pt\.?)(\s+)/i', 'PT ', $vendorRaw);

    $lokasiShort = $extractLocation($lokasi);
    $lokasiClean = $sanitize($lokasiShort);
    $lokasiClean = mb_convert_case($lokasiClean, MB_CASE_TITLE, "UTF-8");

    $fileName = sprintf('%s_Surat Pemutusan Layanan %s_%s_%s_%d.pdf', $bulan, $vendorClean, $lokasiClean, $numPart, $year);

    return Pdf::loadView('pdf.pemutusan-layanan', ['record' => $record])
        ->setPaper('a4', 'portrait')
        ->stream($fileName);
})->name('print.pemutusan-layanan')->middleware(['auth']);

Route::get('/print-gmdp/{record}', function (ActivityLogs $record) {
    return Pdf::loadView('pdf.daily-report-rfo', ['report' => $record])
        ->setPaper('a4', 'portrait')
        ->stream("RFO-GMDP-{$record->nama_pelanggan}.pdf");
})->name('print.gmdp')->middleware(['auth']);

Route::get('/print-datakom/{record}', function (ActivityLogs $record) {
    return Pdf::loadView('pdf.daily-report-datakom', ['report' => $record])
        ->setPaper('a4', 'portrait')
        ->stream("RFO-DatakomNAP-{$record->nama_pelanggan}.pdf");
})->name('print.datakom')->middleware(['auth']);

Route::get('/print-surat-tugas-gmis/{record}', function (DataCenterVisit $record) {
    $namaPics = collect(array_merge((array) ($record->pic_internal ?? []), (array) ($record->pic_external ?? [])))
        ->pluck('name')
        ->filter()
        ->implode(', ');

    $rack = is_array($record->nama_rack)
        ? implode(', ', $record->nama_rack)
        : ($record->nama_rack ?? '-');

    $tanggalKunjungan = $record->tanggal_kunjungan
        ? Carbon::parse($record->tanggal_kunjungan)->translatedFormat('l, d F Y')
        : '-';

    $tanggalSurat = Carbon::now()->translatedFormat('d F Y');

    $companyCode = 'GMIS';
    $locationCode = match ($record->lokasi_datacenter) {
        'IDC-3D' => 'D3',
        default => strtoupper(str_replace(' ', '', preg_replace('/[^A-Za-z0-9]/', '', $record->lokasi_datacenter ?? ''))),
    };

    $year = Carbon::now()->year;
    $month = Carbon::now()->month;
    $romanMonths = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
    $romanMonth = $romanMonths[$month - 1];

    $seq = DataCenterVisit::whereYear('created_at', $year)->count() + 1;

    $nomorSurat = sprintf('%d-%d/%s/%s/%s/%d', $seq, $year, $companyCode, $locationCode, $romanMonth, $year);

    $tanggalFile = Carbon::now()->format('dmY');
    $fileName = "{$tanggalFile}-Surat Tugas Maintenance Rack GMIS.pdf";
    return Pdf::loadView('pdf.surat-tugas-gmis', [
        'tanggalSurat' => $tanggalSurat,
        'nomorSurat' => $nomorSurat,
        'namaPics' => $namaPics,
        'tanggalKunjungan' => $tanggalKunjungan,
        'rack' => $rack,
    ])
        ->setPaper('a4', 'portrait')
        ->stream($fileName);
})->name('print.surat-tugas-gmis')->middleware(['auth']);

Route::get('/print-surat-tugas-gmdp/{record}', function (DataCenterVisit $record) {
    $namaPics = collect(array_merge((array) ($record->pic_internal ?? []), (array) ($record->pic_external ?? [])))
        ->pluck('name')
        ->filter()
        ->implode(', ');

    $rack = is_array($record->nama_rack)
        ? implode(', ', $record->nama_rack)
        : ($record->nama_rack ?? '-');

    $tanggalKunjungan = $record->tanggal_kunjungan
        ? Carbon::parse($record->tanggal_kunjungan)->translatedFormat('l, d F Y')
        : '-';

    $tanggalSurat = Carbon::now()->translatedFormat('d F Y');

    $companyCode = 'GMDP';
    $locationCode = match ($record->lokasi_datacenter) {
        'IDC-3D' => 'D3',
        default => strtoupper(str_replace(' ', '', preg_replace('/[^A-Za-z0-9]/', '', $record->lokasi_datacenter ?? ''))),
    };

    $year = Carbon::now()->year;
    $month = Carbon::now()->month;
    $romanMonths = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
    $romanMonth = $romanMonths[$month - 1];

    $seq = DataCenterVisit::whereYear('created_at', $year)->count() + 19;
    $nomorSurat = sprintf('%d-%d/%s/%s/%s/%d', $seq, $year, $companyCode, $locationCode, $romanMonth, $year);

    $tanggalFile = Carbon::now()->format('dmY');
    $fileName = "{$tanggalFile}-Surat Tugas Maintenance Rack GMDP.pdf";
    return Pdf::loadView('pdf.surat-tugas-gmdp', [
        'tanggalSurat' => $tanggalSurat,
        'nomorSurat' => $nomorSurat,
        'namaPics' => $namaPics,
        'tanggalKunjungan' => $tanggalKunjungan,
        'rack' => $rack,
    ])
        ->setPaper('a4', 'portrait')
        ->stream($fileName);
})->name('print.surat-tugas-gmdp')->middleware(['auth']);

// Goods In PDF routes
Route::get('/print-goods-in-gmdp/{record}', function (GoodsIn $record) {
    $tanggalSurat = Carbon::now()->translatedFormat('d F Y');
    $tanggal_masuk = $record->tanggal_perangkat ? Carbon::parse($record->tanggal_perangkat)->translatedFormat('l, d F Y') : '-';
    $rack = is_array($record->rack_perangkat) ? implode(', ', $record->rack_perangkat) : ($record->rack_perangkat ?? '-');

    $rawItems = is_array($record->items) && count($record->items) > 0
        ? $record->items
        : [[
            'jenis_perangkat' => $record->jenis_perangkat,
            'vendor_perangkat' => $record->vendor_perangkat,
            'tipe_perangkat' => $record->tipe_perangkat,
            'sn_perangkat' => $record->sn_perangkat,
            'jumlah' => 1,
        ]];

    $items = collect($rawItems)->map(fn ($it) => [
        'nama' => trim(($it['jenis_perangkat'] ?? '') . ' ' . ($it['vendor_perangkat'] ?? '')) ?: '-',
        'seri' => $it['tipe_perangkat'] ?? '-',
        'sn' => $it['sn_perangkat'] ?? '-',
        'jumlah' => (int) ($it['jumlah'] ?? 1),
    ])->values()->all();

    $companyCode = 'GMDP';
    $year = Carbon::now()->year;
    $month = Carbon::now()->month;
    $romanMonths = ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];
    $romanMonth = $romanMonths[$month - 1];

    $locationCode = match ($record->dc_perangkat) {
        'IDC-3D' => 'D3',
        default => strtoupper(str_replace(' ', '', preg_replace('/[^A-Za-z0-9]/', '', $record->dc_perangkat ?? ''))),
    };

    $seq = GoodsIn::whereYear('created_at', $year)->count() + 1;
    $nomorSurat = sprintf('%d-%d/%s/%s/%s/%d', $seq, $year, $companyCode, $locationCode, $romanMonth, $year);

    $tanggalFile = Carbon::now()->format('dmY');
    $fileName = "{$tanggalFile}-Surat-Masuk-Barang-GMDP.pdf";

    return Pdf::loadView('pdf.goods-in-letter-gmdp', [
        'tanggalSurat' => $tanggalSurat,
        'nomorSurat' => $nomorSurat,
        'perihal' => 'Surat Masuk Barang',
        'tanggal_masuk' => $tanggal_masuk,
        'rack' => $rack,
        'items' => $items,
        'company' => 'GMDP',
    ])
    ->setPaper('a4', 'portrait')
    ->stream($fileName);
})->name('print.goods-in-gmdp')->middleware(['auth']);

Route::get('/print-goods-in-gmis/{record}', function (GoodsIn $record) {
    $tanggalSurat = Carbon::now()->translatedFormat('d F Y');
    $tanggal_masuk = $record->tanggal_perangkat ? Carbon::parse($record->tanggal_perangkat)->translatedFormat('l, d F Y') : '-';
    $rack = is_array($record->rack_perangkat) ? implode(', ', $record->rack_perangkat) : ($record->rack_perangkat ?? '-');

    $rawItems = is_array($record->items) && count($record->items) > 0
        ? $record->items
        : [[
            'jenis_perangkat' => $record->jenis_perangkat,
            'vendor_perangkat' => $record->vendor_perangkat,
            'tipe_perangkat' => $record->tipe_perangkat,
            'sn_perangkat' => $record->sn_perangkat,
            'jumlah' => 1,
        ]];

    $items = collect($rawItems)->map(fn ($it) => [
        'nama' => trim(($it['jenis_perangkat'] ?? '') . ' ' . ($it['vendor_perangkat'] ?? '')) ?: '-',
        'seri' => $it['tipe_perangkat'] ?? '-',
        'sn' => $it['sn_perangkat'] ?? '-',
        'jumlah' => (int) ($it['jumlah'] ?? 1),
    ])->values()->all();

    $companyCode = 'GMIS';
    $year = Carbon::now()->year;
    $month = Carbon::now()->month;
    $romanMonths = ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];
    $romanMonth = $romanMonths[$month - 1];

    $locationCode = match ($record->dc_perangkat) {
        'IDC-3D' => 'D3',
        default => strtoupper(str_replace(' ', '', preg_replace('/[^A-Za-z0-9]/', '', $record->dc_perangkat ?? ''))),
    };

    $seq = GoodsIn::whereYear('created_at', $year)->count() + 1;
    $nomorSurat = sprintf('%d-%d/%s/%s/%s/%d', $seq, $year, $companyCode, $locationCode, $romanMonth, $year);

    $tanggalFile = Carbon::now()->format('dmY');
    $fileName = "{$tanggalFile}-Surat-Masuk-Barang-GMIS.pdf";

    return Pdf::loadView('pdf.goods-in-letter-gmis', [
        'tanggalSurat' => $tanggalSurat,
        'nomorSurat' => $nomorSurat,
        'perihal' => 'Surat Masuk Barang',
        'tanggal_masuk' => $tanggal_masuk,
        'rack' => $rack,
        'items' => $items,
        'company' => 'GMIS',
    ])
    ->setPaper('a4', 'portrait')
    ->stream($fileName);
})->name('print.goods-in-gmis')->middleware(['auth']);

// Goods Out PDF routes
Route::get('/print-goods-out-gmdp/{record}', function (GoodsOut $record) {
    $tanggalSurat = Carbon::now()->translatedFormat('d F Y');
    $tanggal_keluar = $record->tanggal_perangkat ? Carbon::parse($record->tanggal_perangkat)->translatedFormat('l, d F Y') : '-';
    $rack = is_array($record->rack_perangkat) ? implode(', ', $record->rack_perangkat) : ($record->rack_perangkat ?? '-');

    $companyCode = 'GMDP';
    $year = Carbon::now()->year;
    $month = Carbon::now()->month;
    $romanMonths = ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];
    $romanMonth = $romanMonths[$month - 1];

    $locationCode = match ($record->dc_perangkat) {
        'IDC-3D' => 'D3',
        default => strtoupper(str_replace(' ', '', preg_replace('/[^A-Za-z0-9]/', '', $record->dc_perangkat ?? ''))),
    };

    $seq = GoodsOut::whereYear('created_at', $year)->count() + 1;
    $nomorSurat = sprintf('%d-%d/%s/%s/%s/%d', $seq, $year, $companyCode, $locationCode, $romanMonth, $year);

    // Build a record object with field names expected by the blade template
    $recordData = (object) [
        'tanggal_keluar' => $record->tanggal_perangkat,
        'rack' => $rack,
        'vendor_perangkat' => $record->vendor_perangkat,
        'tipe_perangkat' => $record->tipe_perangkat,
        'sn_perangkat' => $record->sn_perangkat,
    ];

    $tanggalFile = Carbon::now()->format('dmY');
    $fileName = "{$tanggalFile}-Surat-Keluar-Barang-GMDP.pdf";

    return Pdf::loadView('pdf.goods-out-letter-gmdp', [
        'company' => 'gmdp',
        'nomorSurat' => $nomorSurat,
        'record' => $recordData,
    ])
    ->setPaper('a4', 'portrait')
    ->stream($fileName);
})->name('print.goods-out-gmdp')->middleware(['auth']);

Route::get('/print-goods-out-gmis/{record}', function (GoodsOut $record) {
    $tanggalSurat = Carbon::now()->translatedFormat('d F Y');
    $tanggal_keluar = $record->tanggal_perangkat ? Carbon::parse($record->tanggal_perangkat)->translatedFormat('l, d F Y') : '-';
    $rack = is_array($record->rack_perangkat) ? implode(', ', $record->rack_perangkat) : ($record->rack_perangkat ?? '-');

    $namaPerangkat = trim(($record->jenis_perangkat ?? '') . ' ' . ($record->vendor_perangkat ?? '')) ?: '-';

    $items = [[
        'nama' => $namaPerangkat,
        'seri' => $record->tipe_perangkat ?? '-',
        'sn' => $record->sn_perangkat ?? '-',
        'jumlah' => '1 Unit',
    ]];

    $companyCode = 'GMIS';
    $year = Carbon::now()->year;
    $month = Carbon::now()->month;
    $romanMonths = ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];
    $romanMonth = $romanMonths[$month - 1];

    $locationCode = match ($record->dc_perangkat) {
        'IDC-3D' => 'D3',
        default => strtoupper(str_replace(' ', '', preg_replace('/[^A-Za-z0-9]/', '', $record->dc_perangkat ?? ''))),
    };

    $seq = GoodsOut::whereYear('created_at', $year)->count() + 1;
    $nomorSurat = sprintf('%d-%d/%s/%s/%s/%d', $seq, $year, $companyCode, $locationCode, $romanMonth, $year);

    $tanggalFile = Carbon::now()->format('dmY');
    $fileName = "{$tanggalFile}-Surat-Keluar-Barang-GMIS.pdf";

    return Pdf::loadView('pdf.goods-out-letter-gmis', [
        'tanggalSurat' => $tanggalSurat,
        'nomorSurat' => $nomorSurat,
        'perihal' => 'Surat Keterangan Keluar Barang',
        'tanggal_keluar' => $tanggal_keluar,
        'rack' => $rack,
        'items' => $items,
    ])
    ->setPaper('a4', 'portrait')
    ->stream($fileName);
})->name('print.goods-out-gmis')->middleware(['auth']);

Route::get('/print-purchase-order/{record}', function (PurchaseOrder $record) {
    $displayId = $record->id + 62;

    $tanggal = $record->created_at ? Carbon::parse($record->created_at) : Carbon::now();
    $bulan = str_pad($tanggal->month, 2, '0', STR_PAD_LEFT);
    $year = $tanggal->year;

    // sanitize filename parts
    $sanitize = function ($s) {
        $s = trim((string) $s);
        $s = preg_replace('/[\/\\:\?%\*\"\<\>\|]/', '-', $s);
        $s = preg_replace('/\s+/', ' ', $s);
        return $s;
    };

    // extract short site name from alamat_lastmile
    $extractSite = function ($addr) {
        $addr = (string) $addr;
        if ($addr === '') return 'unknown-site';
        $parts = array_map('trim', explode(',', $addr));
        // prefer second part if it's meaningful (often kabupaten/kota)
        if (isset($parts[1]) && $parts[1] !== '') {
            $candidate = preg_replace('/^kec\.?\s*/i', '', $parts[1]);
            $candidate = preg_replace('/\b(kab|kabupaten|kota|prov|provinsi|jawa)\b/ui', '', $candidate);
            $candidate = trim(preg_replace('/[^\p{L}\p{N}\s-]/u', ' ', $candidate));
            if ($candidate !== '') {
                return 'Site ' . mb_convert_case($candidate, MB_CASE_TITLE, 'UTF-8');
            }
        }
        // fallback to first part
        $first = preg_replace('/\b(kec|kecamatan|kab|kabupaten|kota|prov|provinsi|jawa)\b/ui', '', $parts[0] ?? '');
        $first = trim(preg_replace('/[^\p{L}\p{N}\s-]/u', ' ', $first));
        if ($first !== '') {
            return 'Site ' . mb_convert_case($first, MB_CASE_TITLE, 'UTF-8');
        }
        return 'Site Unknown';
    };

    $vendorRaw = $record->nama_vendor ?? 'unknown-vendor';
    $vendorRaw = $sanitize($vendorRaw);
    // remove SUB tokens like SUB, SUB123, SUB-123
    $vendorRaw = preg_replace('/\bSUB(?:[-_ ]?\d+)?\b/iu', '', $vendorRaw);
    $vendorClean = preg_replace('/^\s*(pt\.?)(\s+)/i', 'PT. ', $vendorRaw);

    $kapasitas = $sanitize($record->kapasitas_po ?? 'unknown');
    $kapasitas = preg_replace('/\bSUB(?:[-_ ]?\d+)?\b/iu', '', $kapasitas);

    $site = $extractSite($record->alamat_lastmile ?? '');
    $siteClean = $sanitize($site);
    $siteClean = preg_replace('/\bSUB(?:[-_ ]?\d+)?\b/iu', '', $siteClean);

    $customer = $sanitize($record->nama_pelanggan ?? 'unknown-customer');
    $customer = preg_replace('/\bSUB(?:[-_ ]?\d+)?\b/iu', '', $customer);
    $customer = trim(preg_replace('/\s+/', ' ', $customer));

    $nomorSurat = str_pad($displayId, 3, '0', STR_PAD_LEFT);

    $fileName = sprintf('%s_Purchase Order PT GMDP_%s_%s_%s(%s)_%s_%d.pdf',
        $bulan,
        $vendorClean,
        $kapasitas,
        $siteClean,
        $customer,
        $nomorSurat,
        $year
    );

    return Pdf::loadView('pdf.purchase-order-gmdp', ['po' => $record, 'displayId' => $displayId])
        ->setPaper('a4', 'portrait')
        ->stream($fileName);
})->name('print.purchase-order')->middleware(['auth']);

Route::get('/print-fpdp/{record}', function (PerubahanDataPelanggan $record) {
    $tanggal = Carbon::now();
    $bulan = str_pad($tanggal->month, 2, '0', STR_PAD_LEFT);
    $year = $tanggal->year;

    $romanMonths = ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];
    $romanMonth = $romanMonths[$tanggal->month - 1];
    $offset = 79;
    $seq = ($record->id ?? (PerubahanDataPelanggan::whereYear('created_at', $year)->count() + 1)) + $offset;
    $generatedNomor = sprintf('%03d/FPDP-GMDP/%s/%d', $seq, $romanMonth, $year);
    $nomorForm = $record->nomor_form ?? $generatedNomor;

    $sanitize = function ($s) {
        $s = trim((string) $s);
        $s = preg_replace('/[\/\\:\?%\*\"\<\>\|]/', '-', $s);
        $s = preg_replace('/\s+/', ' ', $s);
        return $s;
    };

    $customer = $record->nama_pelanggan_baru ?? $record->nama_pelanggan_lama ?? 'unknown-customer';
    $customer = $sanitize($customer);
    $customer = preg_replace('/\bSUB(?:[-_ ]?\d+)?\b/iu', '', $customer);
    $customer = trim(preg_replace('/\s+/', ' ', $customer));

    $nomorSafe = str_pad($seq, 3, '0', STR_PAD_LEFT);

$formatRepeater = function($data, $type = 'text') {
        if (is_array($data)) {
            $items = collect($data)->pluck('item')->filter()->values();
            if ($items->isEmpty()) {
                return '-';
            }
            if ($type === 'rupiah') {
                $items = $items->map(function($v) {
                    $n = preg_replace('/[^0-9]/', '', (string)$v);
                    return $n === '' ? 'Rp.,-' : 'Rp. ' . number_format((int)$n, 0, ',', '.');
                });
            } elseif ($type === 'mbps') {
                $items = $items->map(function($v) {
                    $n = preg_replace('/[^0-9]/', '', (string)$v);
                    return $n === '' ? '-' : number_format((int)$n, 0, ',', '.') . ' Mbps';
                });
            }
            return $items->implode('<br>');
        }
        // fallback for old string data
        if ($data === null || $data === '') {
            return '-';
        }
        if ($type === 'rupiah') {
            $n = preg_replace('/[^0-9]/', '', (string)$data);
            return $n === '' ? 'Rp.,-' : 'Rp. ' . number_format((int)$n, 0, ',', '.');
        } elseif ($type === 'mbps') {
            $n = preg_replace('/[^0-9]/', '', (string)$data);
            return $n === '' ? '-' : number_format((int)$n, 0, ',', '.') . ' Mbps';
        }
        return $data;
    };

    $data = [
        'nomorForm' => $nomorForm,
        'idPelanggan' => $record->id_pelanggan_lama,
        'idPelangganBaru' => $record->id_pelanggan_baru,
        'namaPelanggan' => $record->nama_pelanggan_lama,
        'namaPelangganBaru' => $record->nama_pelanggan_baru,
        'npwpLama' => $record->npwp_lama,
        'npwpBaru' => $record->npwp_baru,
        'alamatPelanggan' => $record->alamat_pelanggan_lama,
        'alamatPelangganBaru' => $record->alamat_pelanggan_baru,
        'alamatInstalasi' => $record->alamat_instalasi_lama,
        'alamatInstalasiBaru' => $record->alamat_instalasi_baru,
        'pic' => $record->pic_lama,
        'picBaru' => $record->pic_baru,
        'jabatan' => $record->jabatan_lama,
        'jabatanBaru' => $record->jabatan_baru,
        'telpKantor' => $record->telp_kantor_lama,
        'telpKantorBaru' => $record->telp_kantor_baru,
        'ext' => $record->ext_lama,
        'extBaru' => $record->ext_baru,
        'handphone' => $record->handphone_lama,
        'handphoneBaru' => $record->handphone_baru,
        'email' => $record->email_lama,
        'emailBaru' => $record->email_baru,
        'layananLama' => $formatRepeater($record->layanan_lama),
        'layananBaru' => $formatRepeater($record->layanan_baru),
        'mediaLama' => $record->media_lama,
        'mediaBaru' => $record->media_baru,
        'kecepatanLama' => $formatRepeater($record->kecepatan_lama, 'mbps'),
        'kecepatanBaru' => $formatRepeater($record->kecepatan_baru, 'mbps'),
        'biayaInstalasiLama' => $formatRepeater($record->biaya_instalasi_lama, 'rupiah'),
        'biayaInstalasiBaru' => $formatRepeater($record->biaya_instalasi_baru, 'rupiah'),
        'biayaBulananLama' => $formatRepeater($record->biaya_bulanan_lama, 'rupiah'),
        'biayaBulananBaru' => $formatRepeater($record->biaya_bulanan_baru, 'rupiah'),
        'catatanLain' => $record->catatan_lain,
        'tanggalEfektif' => optional($record->tanggal_efektif)->translatedFormat('d F Y'),
        'attachments' => $record->attachments ?? [],
    ];

    // try to extract leading numeric part (with optional revision suffix) from nomorForm
    if (preg_match('/^(\d+(?:\.\d+)?)/', $nomorForm, $m)) {
        $nomorSafe = $m[1];
    }

    $fileName = sprintf('%s_Form Perubahan Data Pelanggan_%s_%s_%d.pdf',
        $bulan,
        $customer,
        $nomorSafe,
        $year
    );

    return Pdf::loadView('pdf.fpdp-gmdp', $data)
        ->setPaper('a4', 'portrait')
        ->stream($fileName);
})->name('print.fpdp')->middleware(['auth']);

Route::get('/purchase-orders/{record}/download-kesanggupan/{file}', [PurchaseOrderAttachmentController::class, 'downloadKesanggupan'])
    ->name('purchase-orders.download-kesanggupan')
    ->middleware(['auth']);

Route::get('/attachments/download/{file}', [PurchaseOrderAttachmentController::class, 'downloadAttachment'])
    ->name('attachments.download')
    ->middleware(['auth']);

Route::get('/attachments/preview/{file}', [PurchaseOrderAttachmentController::class, 'previewAttachment'])
    ->name('attachments.preview')
    ->middleware(['auth']);

Route::get('/external/sso/ops-redirect', [SsoRedirectController::class, 'redirectToOps'])
    ->name('sso.ops-redirect')
    ->middleware(['auth']);

Route::get('/print-invoice-pembelian/{record}', function (InvoicePembelian $record) {
    $tanggal = Carbon::parse($record->tanggal_pembelian);
    $bulan = str_pad($tanggal->month, 2, '0', STR_PAD_LEFT);
    $year = $tanggal->year;
    $numPart = str_pad($record->id, 3, '0', STR_PAD_LEFT);

    $sanitize = function ($s) {
        $s = trim((string) $s);
        $s = preg_replace('/[\/\\:\?\%\*\"\<\>\|]/', '-', $s);
        $s = preg_replace('/\s+/', ' ', $s);
        return $s;
    };

    $customer = $sanitize($record->nama_pelanggan ?? 'unknown-customer');

    $fileName = sprintf('%s_Invoice_Pembelian_%s_%s_%d.pdf', $bulan, $customer, $numPart, $year);

    $rawItems = $record->items ?? [];

    return Pdf::loadView('pdf.invoice-pembelian', [
        'invoice' => $record,
        'rawItems' => $rawItems,
    ])
        ->setPaper('a4', 'portrait')
        ->stream($fileName);
})->name('invoice-pembelian.print-pdf')->middleware(['auth']);

Route::get('/print-kwitansi/{record}', function (Kwitansi $record) {
    $tanggal = $record->tanggal ? Carbon::parse($record->tanggal) : Carbon::now();
    $bulan = str_pad((string) $tanggal->month, 2, '0', STR_PAD_LEFT);
    $year = $tanggal->year;
    $nomor = $record->nomor_kwitansi ?: str_pad((string) $record->id, 3, '0', STR_PAD_LEFT);

    $sanitize = function ($s) {
        $s = trim((string) $s);
        $s = preg_replace('/[\/\\:\?\%\*\"\<\>\|]/', '-', $s);
        $s = preg_replace('/\s+/', ' ', $s);
        return $s;
    };

    $pembayar = $sanitize($record->telah_terima_dari ?? 'unknown');
    $fileName = sprintf('%s_Kwitansi_%s_%s_%d.pdf', $bulan, $pembayar, $sanitize($nomor), $year);

    return Pdf::loadView('pdf.kwitansi', [
        'kwitansi' => $record,
    ])
        ->setPaper([0, 0, 680, 420])
        ->stream($fileName);
})->name('kwitansi.print-pdf')->middleware(['auth']);

// Order / Permintaan Barang (Form Publik, Preview & Cetak PDF Resmi)
Route::get('/form-permintaan-barang', [\App\Http\Controllers\OrderBarangController::class, 'showForm'])
    ->name('order-barang.form');
Route::post('/form-permintaan-barang', [\App\Http\Controllers\OrderBarangController::class, 'store'])
    ->name('order-barang.store');
Route::get('/order-barang/{record}/preview', [\App\Http\Controllers\OrderBarangController::class, 'previewPdf'])
    ->name('order-barang.preview');
Route::get('/print-order-barang/{record}', [\App\Http\Controllers\OrderBarangController::class, 'streamPdf'])
    ->name('order-barang.print-pdf');
Route::get('/download-order-barang/{record}', [\App\Http\Controllers\OrderBarangController::class, 'downloadPdf'])
    ->name('order-barang.download-pdf');
Route::post('/order-barang/{record}/resend-wa', [\App\Http\Controllers\OrderBarangController::class, 'resendWhatsApp'])
    ->name('order-barang.resend-wa');

// Approval WhatsApp Order Barang (Signed URLs)
Route::get('/order-barang/{record}/approval/{approver}', [\App\Http\Controllers\OrderBarangApprovalController::class, 'showReview'])
    ->name('order-barang.approval.view')
    ->middleware('signed');
Route::post('/order-barang/{record}/approval/{approver}', [\App\Http\Controllers\OrderBarangApprovalController::class, 'processApproval'])
    ->name('order-barang.approval.process')
    ->middleware('signed');
Route::get('/order-barang/{record}/approval/{approver}/quick/{action}', [\App\Http\Controllers\OrderBarangApprovalController::class, 'quickAction'])
    ->name('order-barang.approval.quick')
    ->middleware('signed');

Route::get('/manifest.webmanifest', function () {
    $branding = \App\Models\AppSetting::branding();
    $name = $branding['brand_name'] ?: 'SuperNOC';
    $subtitle = $branding['brand_subtitle'] ?: 'GMDP Operations';

    $manifest = [
        'name' => "{$name} — {$subtitle}",
        'short_name' => $name,
        'description' => "Aplikasi operasional {$name} ({$subtitle})",
        'id' => '/',
        'start_url' => '/',
        'scope' => '/',
        'display' => 'standalone',
        'orientation' => 'portrait-primary',
        'background_color' => '#f9fafb',
        'theme_color' => '#2142e7',
        'lang' => 'id',
        'icons' => [
            [
                'src' => '/icons/icon-192.png',
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any',
            ],
            [
                'src' => '/icons/icon-512.png',
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any',
            ],
            [
                'src' => '/icons/icon-maskable-512.png',
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'maskable',
            ],
        ],
        'shortcuts' => [
            [
                'name' => 'Dashboard',
                'short_name' => 'Dashboard',
                'url' => '/',
                'icons' => [['src' => '/icons/icon-192.png', 'sizes' => '192x192']],
            ],
            [
                'name' => 'Reseller Logs',
                'short_name' => 'Reseller',
                'url' => '/activity-logs',
                'icons' => [['src' => '/icons/icon-192.png', 'sizes' => '192x192']],
            ],
            [
                'name' => 'End User Logs',
                'short_name' => 'End User',
                'url' => '/end-user-logs',
                'icons' => [['src' => '/icons/icon-192.png', 'sizes' => '192x192']],
            ],
            [
                'name' => 'Kalender',
                'short_name' => 'Kalender',
                'url' => '/calendar',
                'icons' => [['src' => '/icons/icon-192.png', 'sizes' => '192x192']],
            ],
        ],
    ];

    return response()
        ->json($manifest)
        ->header('Content-Type', 'application/manifest+json; charset=utf-8')
        ->header('Cache-Control', 'public, max-age=3600');
})->name('pwa.manifest');


