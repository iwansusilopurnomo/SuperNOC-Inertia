<?php

use App\Models\OrderBarang;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    Http::fake();
});

test('halaman form order barang dapat diakses dengan sukses', function () {
    $response = get(route('order-barang.form'));

    $response->assertStatus(200);
    $response->assertSee('FORM PERMINTAAN BARANG');
    $response->assertSee('PT. GLOBAL MEDIA DATA PRIMA');
    $response->assertSee('Pembuat / Penanggung Jawab');
    $response->assertSee('Departemen');
    $response->assertSee('Lokasi');
    $response->assertSee('Tanda Tangan Manual Digital');
});

test('routing nomor approval sesuai spesifikasi departemen dan lokasi', function () {
    // Teknisi Tangerang
    $apprTekTng = OrderBarang::getApproversFor('Teknisi', 'Tangerang');
    expect($apprTekTng)->toHaveCount(1);
    expect($apprTekTng[0]['nomor'])->toBe('+62 821-1242-8434');

    // Teknisi Kebumen (Wajib 2 PIC)
    $apprTekKbm = OrderBarang::getApproversFor('Teknisi', 'Kebumen');
    expect($apprTekKbm)->toHaveCount(2);
    expect($apprTekKbm[0]['nomor'])->toBe('+62 821-1242-8434');
    expect($apprTekKbm[1]['nomor'])->toBe('+62 857-2620-1381');

    // Teknisi Karanganyar/Palur
    $apprTekKra = OrderBarang::getApproversFor('Teknisi', 'Karanganyar/Palur');
    expect($apprTekKra)->toHaveCount(1);
    expect($apprTekKra[0]['nomor'])->toBe('+62 819-0603-6230');

    // NOC
    $apprNoc = OrderBarang::getApproversFor('NOC');
    expect($apprNoc)->toHaveCount(1);
    expect($apprNoc[0]['nomor'])->toBe('+62 838-0634-7718');

    // Admin
    $apprAdm = OrderBarang::getApproversFor('Admin');
    expect($apprAdm)->toHaveCount(1);
    expect($apprAdm[0]['nomor'])->toBe('+62 896-0156-6813');
});

test('form order barang dapat disubmit dan otomatis menginisialisasi approval serta mengirim wa', function () {
    $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class);

    $fakeSignature = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    $payload = [
        'nama_pembuat' => 'Wahyu',
        'departemen'   => 'Teknisi',
        'lokasi'       => 'Kebumen',
        'tanggal'      => '2026-10-20',
        'nomor_surat'  => '001/PB-GMDP/X/2026',
        'catatan'      => 'Pengadaan unit router urgent',
        'tanda_tangan' => $fakeSignature,
        'items'        => [
            [
                'nama_barang'  => 'CCR2004-16G-2S+',
                'jumlah'       => 1,
                'satuan'       => 'pcs',
                'harga_satuan' => 7750000,
                'keterangan'   => 'budi utomo',
            ],
        ],
    ];

    $response = post(route('order-barang.store'), $payload);

    $this->assertDatabaseHas('order_barangs', [
        'nama_pembuat'    => 'Wahyu',
        'departemen'      => 'Teknisi',
        'lokasi'          => 'Kebumen',
        'grand_total'     => 7750000,
        'nomor_surat'     => '001/PB-GMDP/X/2026',
        'status_approval' => 'pending',
    ]);

    $order = OrderBarang::where('nama_pembuat', 'Wahyu')->latest('id')->first();
    expect($order)->not->toBeNull();
    expect($order->approval_data)->toHaveCount(2);
    expect($order->approval_data[0]['nomor'])->toBe('+62 821-1242-8434');
    expect($order->approval_data[1]['nomor'])->toBe('+62 857-2620-1381');

    // Memastikan redirect ke halaman preview/status
    $response->assertRedirect(route('order-barang.preview', $order));
});

test('untuk pengajuan kebumen dengan 2 approver harus disetujui keduanya sebelum pdf dapat diakses', function () {
    $fakeSignature = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    $order = OrderBarang::create([
        'nomor_surat'     => '002/PB-GMDP/X/2026',
        'tanggal'         => '2026-10-20',
        'nama_pembuat'    => 'Wahyu',
        'departemen'      => 'Teknisi',
        'lokasi'          => 'Kebumen',
        'catatan'         => 'Kebutuhan urgent',
        'tanda_tangan'    => $fakeSignature,
        'items'           => [
            [
                'nama_barang'  => 'CCR2004-16G-2S+',
                'jumlah'       => 1,
                'satuan'       => 'pcs',
                'harga_satuan' => 7750000,
                'total'        => 7750000,
                'keterangan'   => 'project blora',
            ],
        ],
        'grand_total'     => 7750000,
        'status_approval' => 'pending',
    ]);

    $order->initializeApprovals();
    expect($order->approval_data)->toHaveCount(2);

    // KONDISI 1: Belum ada yang approve -> Akses PDF harus ditolak / redirect ke preview
    $respPdfBefore = get(route('order-barang.print-pdf', $order));
    $respPdfBefore->assertRedirect(route('order-barang.preview', $order));

    // KONDISI 2: PIC 1 approve -> Status menjadi partially_approved, PDF masih belum bisa diakses
    $order->recordApproval(0, 'Disetujui oleh PIC 1 Kebumen');
    $order->refresh();

    expect($order->status_approval)->toBe('partially_approved');
    expect($order->isFullyApproved())->toBeFalse();

    $respPdfPartial = get(route('order-barang.print-pdf', $order));
    $respPdfPartial->assertRedirect(route('order-barang.preview', $order));

    // KONDISI 3: PIC 2 approve -> Status menjadi approved, PDF sekarang BERHASIL diakses (200)
    $order->recordApproval(1, 'Disetujui oleh PIC 2 Kebumen');
    $order->refresh();

    expect($order->status_approval)->toBe('approved');
    expect($order->isFullyApproved())->toBeTrue();

    $respPdfApproved = get(route('order-barang.print-pdf', $order));
    $respPdfApproved->assertStatus(200);
    $respPdfApproved->assertHeader('Content-Type', 'application/pdf');

    // Download PDF juga sukses 200
    $respDownload = get(route('order-barang.download-pdf', $order));
    $respDownload->assertStatus(200);
    $respDownload->assertHeader('Content-Type', 'application/pdf');
    expect($respDownload->headers->get('content-disposition'))->toContain('attachment');
});

test('halaman review approval pic menampilkan detail barang lengkap dan dapat diproses approve', function () {
    $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class);

    $fakeSignature = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    $order = OrderBarang::create([
        'nomor_surat'     => '003/PB-GMDP/X/2026',
        'tanggal'         => '2026-10-20',
        'nama_pembuat'    => 'Wahyu',
        'departemen'      => 'NOC',
        'lokasi'          => 'Tangerang',
        'tanda_tangan'    => $fakeSignature,
        'items'           => [
            [
                'nama_barang'  => 'SFP+ 10G LR',
                'jumlah'       => 2,
                'satuan'       => 'pcs',
                'harga_satuan' => 500000,
                'total'        => 1000000,
                'keterangan'   => 'Link OTB',
            ],
        ],
        'grand_total'     => 1000000,
    ]);

    $order->initializeApprovals();
    expect($order->approval_data)->toHaveCount(1);
    expect($order->approval_data[0]['nomor'])->toBe('+62 838-0634-7718');

    // Signed URL untuk PIC 0
    $signedReviewUrl = URL::temporarySignedRoute(
        'order-barang.approval.view',
        now()->addDays(7),
        ['record' => $order->id, 'approver' => 0]
    );

    $responseView = get($signedReviewUrl);
    $responseView->assertStatus(200);
    $responseView->assertSee('PERMINTAAN PERSETUJUAN (APPROVAL) BARANG');
    $responseView->assertSee('SFP+ 10G LR');
    $responseView->assertSee('Rp 1.000.000');
    $responseView->assertSee('PIC NOC');

    // Submit POST approve
    $signedProcessUrl = URL::temporarySignedRoute(
        'order-barang.approval.process',
        now()->addDays(7),
        ['record' => $order->id, 'approver' => 0]
    );

    $responseProcess = post($signedProcessUrl, [
        'action' => 'approve',
        'notes'  => 'ACC Pengadaan NOC',
    ]);

    $responseProcess->assertStatus(200);
    $responseProcess->assertSee('Permintaan Barang Berhasil Disetujui');

    $order->refresh();
    expect($order->isFullyApproved())->toBeTrue();
    expect($order->status_approval)->toBe('approved');
});

test('quick approve via signed whatsapp link berhasil menyetujui pengajuan', function () {
    $fakeSignature = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    $order = OrderBarang::create([
        'nomor_surat'     => '004/PB-GMDP/X/2026',
        'nama_pembuat'    => 'Wahyu',
        'departemen'      => 'Admin',
        'lokasi'          => 'Tangerang',
        'tanda_tangan'    => $fakeSignature,
        'items'           => [
            [
                'nama_barang'  => 'Kertas A4',
                'jumlah'       => 5,
                'satuan'       => 'rim',
                'harga_satuan' => 50000,
                'total'        => 250000,
                'keterangan'   => 'Operasional Kantor',
            ],
        ],
        'grand_total'     => 250000,
    ]);

    $order->initializeApprovals();
    expect($order->approval_data[0]['nomor'])->toBe('+62 896-0156-6813');

    $signedQuickApprove = URL::temporarySignedRoute(
        'order-barang.approval.quick',
        now()->addDays(7),
        ['record' => $order->id, 'approver' => 0, 'action' => 'approve']
    );

    $response = get($signedQuickApprove);
    $response->assertStatus(200);
    $response->assertSee('Persetujuan Penuh Berhasil');

    $order->refresh();
    expect($order->isFullyApproved())->toBeTrue();
});

test('super_admin dapat melihat semua menu sidebar di filament', function () {
    \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('admin'));

    $user = User::factory()->create([
        'is_active' => true,
    ]);
    $role = \Spatie\Permission\Models\Role::findOrCreate('super_admin', 'web');
    $user->assignRole($role);

    actingAs($user);

    $nav = \Filament\Facades\Filament::getNavigation();
    $labels = [];
    foreach ($nav as $group) {
        foreach ($group->getItems() as $item) {
            $labels[] = $item->getLabel();
        }
    }

    expect($labels)->toContain('Permintaan Barang');
    expect($labels)->toContain('Purchase Order');
    expect($labels)->toContain('Invoice Penjualan');
    expect($labels)->toContain('Surat Masuk Barang');
    expect($labels)->toContain('Surat Keluar Barang');
});
