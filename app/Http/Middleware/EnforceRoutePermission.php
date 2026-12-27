<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceRoutePermission
{
    public const SUPER_ADMIN_ONLY = '__super_admin__';

    /**
     * Maps named routes to the Spatie permission(s) required (OR semantics).
     * Routes not listed here are accessible to any authenticated user.
     *
     * @var array<string, list<string>>
     */
    private const ROUTE_PERMISSIONS = [
        // Client Management
        'resellers.index' => ['View:DaftarReseller'],
        'resellers.show' => ['View:DaftarReseller'],

        'activity-logs.index' => ['ViewAny:ActivityLogs', 'View:ActivityLogs'],
        'activity-logs.export' => ['ViewAny:ActivityLogs', 'View:ActivityLogs'],
        'activity-logs.export-metro' => ['ViewAny:ActivityLogs', 'View:ActivityLogs'],
        'activity-logs.import-template' => ['ViewAny:ActivityLogs', 'View:ActivityLogs'],
        'activity-logs.store' => ['Create:ActivityLogs'],
        'activity-logs.import' => ['Create:ActivityLogs'],
        'activity-logs.update' => ['Update:ActivityLogs'],
        'activity-logs.destroy' => ['Delete:ActivityLogs'],
        'activity-logs.bulk-destroy' => ['DeleteAny:ActivityLogs', 'Delete:ActivityLogs'],

        'aktivasi-client.index' => ['ViewAny:DaftarAktivasiClient', 'View:DaftarAktivasiClient'],
        'aktivasi-client.store' => ['Create:DaftarAktivasiClient'],
        'aktivasi-client.update' => ['Update:DaftarAktivasiClient'],
        'aktivasi-client.update-post' => ['Update:DaftarAktivasiClient'],
        'aktivasi-client.destroy' => ['Delete:DaftarAktivasiClient'],
        'aktivasi-client.bulk-destroy' => ['DeleteAny:DaftarAktivasiClient', 'Delete:DaftarAktivasiClient'],

        'end-user-logs.index' => ['ViewAny:EndUserLog', 'View:EndUserLog'],
        'end-user-logs.export' => ['ViewAny:EndUserLog', 'View:EndUserLog'],
        'end-user-logs.store' => ['Create:EndUserLog'],
        'end-user-logs.update' => ['Update:EndUserLog'],
        'end-user-logs.destroy' => ['Delete:EndUserLog'],
        'end-user-logs.bulk-destroy' => ['DeleteAny:EndUserLog', 'Delete:EndUserLog'],

        'pemasangan-end-user.index' => ['ViewAny:PemasanganEndUser', 'View:PemasanganEndUser'],
        'pemasangan-end-user.store' => ['Create:PemasanganEndUser'],
        'pemasangan-end-user.update' => ['Update:PemasanganEndUser'],
        'pemasangan-end-user.destroy' => ['Delete:PemasanganEndUser'],
        'pemasangan-end-user.bulk-destroy' => ['DeleteAny:PemasanganEndUser', 'Delete:PemasanganEndUser'],

        'daftar-metro.index' => ['ViewAny:DaftarMetro', 'View:DaftarMetro'],
        'daftar-metro.store' => ['Create:DaftarMetro'],
        'daftar-metro.update' => ['Update:DaftarMetro'],
        'daftar-metro.destroy' => ['Delete:DaftarMetro'],
        'daftar-metro.bulk-destroy' => ['DeleteAny:DaftarMetro', 'Delete:DaftarMetro'],

        'daftar-vendor.index' => ['ViewAny:DaftarVendor', 'View:DaftarVendor'],
        'daftar-vendor.store' => ['Create:DaftarVendor'],
        'daftar-vendor.update' => ['Update:DaftarVendor'],
        'daftar-vendor.destroy' => ['Delete:DaftarVendor'],
        'daftar-vendor.bulk-destroy' => ['DeleteAny:DaftarVendor', 'Delete:DaftarVendor'],

        'emails.index' => ['ViewAny:Email', 'View:Email'],
        'emails.store' => ['Create:Email'],
        'emails.update' => ['Update:Email'],
        'emails.send' => ['Update:Email'],
        'emails.destroy' => ['Delete:Email'],
        'emails.bulk-destroy' => ['DeleteAny:Email', 'Delete:Email'],

        'metro-reminders.index' => ['ViewAny:MetroFollowUpReminder', 'View:MetroFollowUpReminder'],
        'metro-reminders.store' => ['Create:MetroFollowUpReminder'],
        'metro-reminders.check-schedule' => ['Update:MetroFollowUpReminder'],
        'metro-reminders.update' => ['Update:MetroFollowUpReminder'],
        'metro-reminders.send-wa' => ['Update:MetroFollowUpReminder'],
        'metro-reminders.follow-up' => ['Update:MetroFollowUpReminder'],
        'metro-reminders.close' => ['Update:MetroFollowUpReminder'],
        'metro-reminders.destroy' => ['Delete:MetroFollowUpReminder'],

        // Data Center
        'goods-in.index' => ['ViewAny:GoodsIn', 'View:GoodsIn'],
        'goods-in.store' => ['Create:GoodsIn'],
        'goods-in.update' => ['Update:GoodsIn'],
        'goods-in.destroy' => ['Delete:GoodsIn'],
        'goods-in.bulk-destroy' => ['DeleteAny:GoodsIn', 'Delete:GoodsIn'],

        'goods-out.index' => ['ViewAny:GoodsOut', 'View:GoodsOut'],
        'goods-out.store' => ['Create:GoodsOut'],
        'goods-out.update' => ['Update:GoodsOut'],
        'goods-out.destroy' => ['Delete:GoodsOut'],
        'goods-out.bulk-destroy' => ['DeleteAny:GoodsOut', 'Delete:GoodsOut'],

        'data-center-visits.index' => ['ViewAny:DataCenterVisit', 'View:DataCenterVisit'],
        'data-center-visits.store' => ['Create:DataCenterVisit'],
        'data-center-visits.send-wa' => ['Update:DataCenterVisit'],
        'data-center-visits.update' => ['Update:DataCenterVisit'],
        'data-center-visits.update-post' => ['Update:DataCenterVisit'],
        'data-center-visits.destroy' => ['Delete:DataCenterVisit'],
        'data-center-visits.bulk-destroy' => ['DeleteAny:DataCenterVisit', 'Delete:DataCenterVisit'],

        'data-otb.index' => ['ViewAny:DataOTB', 'View:DataOTB'],
        'data-otb.show' => ['ViewAny:DataOTB', 'View:DataOTB'],
        'data-otb.ports.update' => ['Update:DataOTB', 'Create:DataOTB'],
        'data-otb.ports.destroy' => ['Update:DataOTB', 'Delete:DataOTB'],
        'data-otb.store' => ['Create:DataOTB'],
        'data-otb.update' => ['Update:DataOTB'],
        'data-otb.destroy' => ['Delete:DataOTB'],
        'data-otb.bulk-destroy' => ['DeleteAny:DataOTB', 'Delete:DataOTB'],

        'data-interkoneksi.index' => ['ViewAny:DataInterkoneksi', 'View:DataInterkoneksi'],
        'data-interkoneksi.store' => ['Create:DataInterkoneksi'],
        'data-interkoneksi.update' => ['Update:DataInterkoneksi'],
        'data-interkoneksi.destroy' => ['Delete:DataInterkoneksi'],
        'data-interkoneksi.bulk-destroy' => ['DeleteAny:DataInterkoneksi', 'Delete:DataInterkoneksi'],

        'konfirmasi-cross-connect.index' => ['ViewAny:DataInterkoneksi', 'View:DataInterkoneksi'],

        // Data Inventory
        'data-inventory.index' => ['ViewAny:DataInventory', 'View:DataInventory'],
        'data-inventory.store' => ['Create:DataInventory'],
        'data-inventory.update' => ['Update:DataInventory'],
        'data-inventory.destroy' => ['Delete:DataInventory'],
        'data-inventory.bulk-destroy' => ['DeleteAny:DataInventory', 'Delete:DataInventory'],

        'data-barang-keluar.index' => ['ViewAny:DataBarangKeluar', 'View:DataBarangKeluar'],
        'data-barang-keluar.store' => ['Create:DataBarangKeluar'],
        'data-barang-keluar.update' => ['Update:DataBarangKeluar'],
        'data-barang-keluar.update-post' => ['Update:DataBarangKeluar'],
        'data-barang-keluar.destroy' => ['Delete:DataBarangKeluar'],
        'data-barang-keluar.bulk-destroy' => ['DeleteAny:DataBarangKeluar', 'Delete:DataBarangKeluar'],

        // Request List
        'pemutusan-layanan.index' => ['ViewAny:PemutusanLayananPelanggan', 'View:PemutusanLayananPelanggan'],
        'pemutusan-layanan.store' => ['Create:PemutusanLayananPelanggan'],
        'pemutusan-layanan.update' => ['Update:PemutusanLayananPelanggan'],
        'pemutusan-layanan.destroy' => ['Delete:PemutusanLayananPelanggan'],
        'pemutusan-layanan.bulk-destroy' => ['DeleteAny:PemutusanLayananPelanggan', 'Delete:PemutusanLayananPelanggan'],

        'purchase-orders.index' => ['ViewAny:PurchaseOrder', 'View:PurchaseOrder'],
        'purchase-orders.store' => ['Create:PurchaseOrder'],
        'purchase-orders.update' => ['Update:PurchaseOrder'],
        'purchase-orders.update-post' => ['Update:PurchaseOrder'],
        'purchase-orders.destroy' => ['Delete:PurchaseOrder'],
        'purchase-orders.bulk-destroy' => ['DeleteAny:PurchaseOrder', 'Delete:PurchaseOrder'],

        'perubahan-data-pelanggan.index' => ['ViewAny:PerubahanDataPelanggan', 'View:PerubahanDataPelanggan'],
        'perubahan-data-pelanggan.store' => ['Create:PerubahanDataPelanggan'],
        'perubahan-data-pelanggan.update' => ['Update:PerubahanDataPelanggan'],
        'perubahan-data-pelanggan.update-post' => ['Update:PerubahanDataPelanggan'],
        'perubahan-data-pelanggan.destroy' => ['Delete:PerubahanDataPelanggan'],
        'perubahan-data-pelanggan.bulk-destroy' => ['DeleteAny:PerubahanDataPelanggan', 'Delete:PerubahanDataPelanggan'],

        'kunjungan-perusahaan.index' => ['ViewAny:KunjunganPerusahaan', 'View:KunjunganPerusahaan'],
        'kunjungan-perusahaan.store' => ['Create:KunjunganPerusahaan'],
        'kunjungan-perusahaan.update' => ['Update:KunjunganPerusahaan'],
        'kunjungan-perusahaan.destroy' => ['Delete:KunjunganPerusahaan'],
        'kunjungan-perusahaan.bulk-destroy' => ['DeleteAny:KunjunganPerusahaan', 'Delete:KunjunganPerusahaan'],

        'invoice-pembelian.index' => ['ViewAny:InvoicePembelian', 'View:InvoicePembelian'],
        'invoice-pembelian.store' => ['Create:InvoicePembelian'],
        'invoice-pembelian.update' => ['Update:InvoicePembelian'],
        'invoice-pembelian.destroy' => ['Delete:InvoicePembelian'],
        'invoice-pembelian.bulk-destroy' => ['DeleteAny:InvoicePembelian', 'Delete:InvoicePembelian'],

        'kwitansi.index' => ['ViewAny:Kwitansi', 'View:Kwitansi'],
        'kwitansi.store' => ['Create:Kwitansi'],
        'kwitansi.update' => ['Update:Kwitansi'],
        'kwitansi.destroy' => ['Delete:Kwitansi'],
        'kwitansi.bulk-destroy' => ['DeleteAny:Kwitansi', 'Delete:Kwitansi'],

        'order-barang.index' => ['ViewAny:OrderBarang', 'View:OrderBarang'],
        'order-barang.admin-store' => ['Create:OrderBarang'],
        'order-barang.admin-send-wa' => ['Update:OrderBarang'],
        'order-barang.approve-manual' => ['Update:OrderBarang'],
        'order-barang.update' => ['Update:OrderBarang'],
        'order-barang.destroy' => ['Delete:OrderBarang'],
        'order-barang.bulk-destroy' => ['DeleteAny:OrderBarang', 'Delete:OrderBarang'],

        // User Management & Admin
        'users.index' => ['ViewAny:User', 'View:User'],
        'users.store' => ['Create:User'],
        'users.toggle-active' => ['Update:User'],
        'users.update' => ['Update:User'],
        'users.destroy' => ['Delete:User'],
        'users.bulk-destroy' => ['DeleteAny:User', 'Delete:User'],

        'roles.index' => ['ViewAny:Role', 'View:Role'],
        'roles.store' => ['Create:Role'],
        'roles.update' => ['Update:Role'],
        'roles.destroy' => ['Delete:Role'],
        'roles.bulk-destroy' => ['DeleteAny:Role', 'Delete:Role'],

        'audit-logs.index' => ['ViewAny:Activity', 'View:Activity'],

        'settings.index' => [self::SUPER_ADMIN_ONLY],
        'settings.update' => [self::SUPER_ADMIN_ONLY],

        'system-health.index' => [self::SUPER_ADMIN_ONLY],
        'system-health.clear-cache' => [self::SUPER_ADMIN_ONLY],

        'whatsapp-messages.index' => ['ViewAny:WhatsappMessage', 'View:WhatsappMessage'],
        'whatsapp-messages.destroy' => ['Delete:WhatsappMessage'],
        'whatsapp-messages.bulk-destroy' => ['DeleteAny:WhatsappMessage', 'Delete:WhatsappMessage'],
        'whatsapp-messages.to-activity-log' => ['Create:ActivityLogs'],

        'whatsapp-gateway.index' => [self::SUPER_ADMIN_ONLY],
        'whatsapp-gateway.devices.store' => [self::SUPER_ADMIN_ONLY],
        'whatsapp-gateway.devices.default' => [self::SUPER_ADMIN_ONLY],
        'whatsapp-gateway.devices.connect' => [self::SUPER_ADMIN_ONLY],
        'whatsapp-gateway.devices.status' => [self::SUPER_ADMIN_ONLY],
        'whatsapp-gateway.devices.pair-code' => [self::SUPER_ADMIN_ONLY],
        'whatsapp-gateway.devices.logout' => [self::SUPER_ADMIN_ONLY],
        'whatsapp-gateway.devices.destroy' => [self::SUPER_ADMIN_ONLY],
        'whatsapp-gateway.send' => [self::SUPER_ADMIN_ONLY],

        'announcements.index' => [self::SUPER_ADMIN_ONLY],
        'announcements.store' => [self::SUPER_ADMIN_ONLY],
        'announcements.update' => [self::SUPER_ADMIN_ONLY],
        'announcements.toggle' => [self::SUPER_ADMIN_ONLY],
        'announcements.destroy' => [self::SUPER_ADMIN_ONLY],

        // Operational
        'trouble-directory.index' => ['ViewAny:TroubleCompany', 'View:TroubleCompany'],
        'trouble-directory.companies.store' => ['Create:TroubleCompany'],
        'trouble-directory.companies.update' => ['Update:TroubleCompany'],
        'trouble-directory.companies.destroy' => ['Delete:TroubleCompany'],
        'trouble-directory.procedures.store' => ['Create:TroubleCompany', 'Update:TroubleCompany'],
        'trouble-directory.procedures.update-post' => ['Update:TroubleCompany'],
        'trouble-directory.procedures.update' => ['Update:TroubleCompany'],
        'trouble-directory.procedures.destroy' => ['Delete:TroubleCompany', 'Update:TroubleCompany'],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();
        if (! $routeName || ! isset(self::ROUTE_PERMISSIONS[$routeName])) {
            return $next($request);
        }

        $required = self::ROUTE_PERMISSIONS[$routeName];

        if (in_array(self::SUPER_ADMIN_ONLY, $required, true)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman atau aksi ini.');
        }

        foreach ($required as $permission) {
            if ($user->can($permission)) {
                return $next($request);
            }
        }

        abort(403, 'Anda tidak memiliki izin untuk mengakses halaman atau aksi ini.');
    }
}
