<?php

use App\Http\Controllers\Admin\BillingInvoiceController;
use App\Http\Controllers\Admin\CabangController;
use App\Http\Controllers\Admin\CstInternalController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LanggananController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\MitraController;
use App\Http\Controllers\Admin\NetworkOperatorController;
use App\Http\Controllers\Admin\NetworkWidgetController;
use App\Http\Controllers\Admin\PackageServiceController;
use App\Http\Controllers\Admin\PaketInternetController;
use App\Http\Controllers\Admin\PartnerNetworkController;
use App\Http\Controllers\Admin\PaymentGatewayController;
use App\Http\Controllers\Admin\PelangganController;
use App\Http\Controllers\Admin\PengingatTagihanController;
use App\Http\Controllers\Admin\ProfileMitraAccountController;
use App\Http\Controllers\Admin\RouterNasController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\TagihanController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));
Route::get('/dashboard', fn () => redirect()->route('admin.dashboard'))
    ->middleware('auth')
    ->name('dashboard');

Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('network/partner', [PartnerNetworkController::class, 'index'])->middleware('role:super_admin,admin,mitra')->name('network.partner');
    Route::get('network/operator', [NetworkOperatorController::class, 'index'])->middleware('role:super_admin,admin')->name('network.operator');
    Route::post('network/outbox/{command}/retry', [NetworkOperatorController::class, 'retry'])->middleware('role:super_admin,admin')->name('network.outbox.retry');
    Route::get('pengaturan', [SettingsController::class, 'edit'])->middleware('permission:settings.manage')->name('settings.edit');
    Route::put('pengaturan/domain', [SettingsController::class, 'updateDomain'])->middleware('permission:settings.manage')->name('settings.domain');
    Route::put('pengaturan/database', [SettingsController::class, 'updateDatabase'])->middleware('permission:settings.manage')->name('settings.database');
    Route::post('pengaturan/database/test', [SettingsController::class, 'testDatabase'])->middleware('permission:settings.manage')->name('settings.database.test');
    Route::put('pengaturan/network', [SettingsController::class, 'updateNetwork'])->middleware('permission:settings.manage')->name('settings.network');
    Route::get('mikrotik', fn () => redirect()->route('admin.network.routers.index'))->middleware('role:super_admin,admin,network_operator');
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('permission.any:customer.view,invoice.view,payment.view,partner.view,laporan.view')->name('dashboard');
    Route::get('/dashboard/chart', [DashboardController::class, 'chart'])->name('dashboard.chart');
    Route::get('/development/{feature}', function (string $feature) {
        $features = [
            'cabang-area' => 'Data Cabang / Area',
            'mikrotik' => 'Integrasi MikroTik',
            'pengaturan' => 'Pengaturan',
        ];

        abort_unless(isset($features[$feature]), 404);

        if ($feature === 'mikrotik') {
            return redirect()->route('admin.network.routers.index');
        }

        return view('admin.development', ['feature' => $features[$feature]]);
    })->name('development');

    Route::get('pajak', [MenuController::class, 'pajak'])->middleware('permission:pajak.view')->name('pajak.index');
    Route::get('pajak/rekap-cetak', [MenuController::class, 'pajakRekapCetak'])->middleware('permission:pajak.view')->name('pajak.rekap');
    Route::get('laporan', [MenuController::class, 'laporan'])->middleware('permission:laporan.view')->name('laporan.index');
    Route::get('audit-log', [MenuController::class, 'audit'])->middleware('permission:audit.view')->name('audit.index');

    // Data Cabang / Area. Grup manage didaftarkan lebih dulu agar
    // `cabang-area/create` tidak tertangkap route `{cabang}`.
    Route::middleware('permission:cabang.manage')->group(function () {
        Route::get('cabang-area/create', [CabangController::class, 'create'])->name('cabang-area.create');
        Route::get('cabang-area/next-kode', [CabangController::class, 'nextKode'])->name('cabang-area.next-kode');
        Route::post('cabang-area', [CabangController::class, 'store'])->name('cabang-area.store');
        Route::delete('cabang-area/bulk', [CabangController::class, 'bulkDelete'])->name('cabang-area.bulkDelete');
        Route::get('cabang-area/{cabang}/edit', [CabangController::class, 'edit'])->name('cabang-area.edit');
        Route::put('cabang-area/{cabang}', [CabangController::class, 'update'])->name('cabang-area.update');
        Route::put('cabang-area/{cabang}/status', [CabangController::class, 'updateStatus'])->name('cabang-area.status');
    });

    Route::middleware('permission:cabang.view')->group(function () {
        Route::get('cabang-area', [CabangController::class, 'index'])->name('cabang-area.index');
        Route::get('cabang-area/{cabang}', [CabangController::class, 'show'])->name('cabang-area.show');
    });

    Route::middleware('permission:customer.view,invoice.view')->group(function () {
        Route::get('cst-internal', [CstInternalController::class, 'index'])->name('cst-internal.index');
        Route::post('cst-internal', [CstInternalController::class, 'store'])->name('cst-internal.store');
        Route::get('cst-internal/export', [CstInternalController::class, 'export'])->name('cst-internal.export');
        // ponytail: CST External = view yang sama, hanya aksen warna beda; jadikan modul penuh bila datanya beda.
        Route::get('cst-external', [CstInternalController::class, 'index'])->name('cst-external.index');
        Route::get('cst-internal/{cst}', [CstInternalController::class, 'show'])->name('cst-internal.show');
        Route::put('cst-internal/{cst}', [CstInternalController::class, 'update'])->name('cst-internal.update');
        Route::post('cst-internal/{cst}/status', [CstInternalController::class, 'updateStatus'])->name('cst-internal.status');
        // Export/import/bulk harus didaftarkan sebelum resource agar
        // `pelanggan/export` tidak tertangkap route `{pelanggan}`.
        Route::get('pelanggan/export', [PelangganController::class, 'export'])->name('pelanggan.export');
        Route::post('pelanggan/import', [PelangganController::class, 'import'])
            ->middleware('permission:customer.create')->name('pelanggan.import');
        Route::post('pelanggan/bulk', [PelangganController::class, 'bulk'])
            ->middleware('permission:customer.update')->name('pelanggan.bulk');
        Route::delete('pelanggan/bulk', [PelangganController::class, 'bulkDelete'])
            ->middleware('permission:customer.update')->name('pelanggan.bulkDelete');
        Route::resource('pelanggan', PelangganController::class);
        Route::delete('regis-aktivasi/bulk', [LanggananController::class, 'bulkDelete'])->name('langganan.bulkDelete');
        Route::resource('regis-aktivasi', LanggananController::class)
            ->except(['show', 'destroy'])
            ->parameters(['regis-aktivasi' => 'langganan'])
            ->names('langganan');
        Route::get('tagihan', [TagihanController::class, 'index'])->name('tagihan.index');
        Route::get('tagihan/create', [TagihanController::class, 'create'])->name('tagihan.create');
        Route::post('tagihan', [TagihanController::class, 'store'])->name('tagihan.store');
        Route::get('tagihan/{tagihan}', [TagihanController::class, 'show'])->name('tagihan.show');
        Route::post('tagihan/{tagihan}/pembayaran', [TagihanController::class, 'storePayment'])->name('tagihan.pembayaran.store');
        Route::get('pengingat-tagihan', [PengingatTagihanController::class, 'index'])->name('pengingat.index');
        Route::get('network/widget', [NetworkWidgetController::class, 'widget'])->name('network.widget');
    });

    // Router & NAS page. Unlike operator/partner pages above, this one also
    // admits `network_operator`; write actions check device.manage in controller.
    Route::middleware('role:super_admin,admin,network_operator')
        ->prefix('network/routers')
        ->name('network.routers.')
        ->group(function () {
            Route::get('/', [RouterNasController::class, 'index'])->name('index');
            Route::post('/', [RouterNasController::class, 'store'])->name('store');
            Route::post('nas/{nas}/secret', [RouterNasController::class, 'rotateSecret'])->name('secret');
            Route::post('nas/{nas}/probe', [RouterNasController::class, 'probe'])->name('probe');
        });

    Route::middleware('permission:partner.view')->group(function () {
        Route::resource('mitra', MitraController::class)->except(['show', 'destroy']);
        Route::delete('mitra/bulk', [MitraController::class, 'bulkDelete'])->name('mitra.bulkDelete');
        Route::get('mitra/{mitra}', [MitraController::class, 'show'])->name('mitra.show');
        Route::post('mitra/{mitra}/users', [MitraController::class, 'storeLoginUser'])->name('mitra.users.store');
        Route::put('mitra/{mitra}/users/{user}', [MitraController::class, 'updateLoginUser'])->name('mitra.users.update');
        Route::delete('mitra/{mitra}/users/{user}', [MitraController::class, 'destroyLoginUser'])->name('mitra.users.destroy');
        Route::get('mitra/{partner}/usage', [NetworkWidgetController::class, 'partnerUsageSummary'])->name('partner.usage');
        Route::middleware('permission:package.view')->group(function () {
            Route::get('paket', [PaketInternetController::class, 'index'])->name('paket.index');
            Route::get('paket/create', [PaketInternetController::class, 'create'])->name('paket.create');
            Route::get('paket/{paket}', [PaketInternetController::class, 'show'])->name('paket.show');
            Route::get('paket/{paket}/edit', [PaketInternetController::class, 'edit'])->name('paket.edit');
        });
        Route::middleware('permission:package.manage')->group(function () {
            Route::post('paket', [PaketInternetController::class, 'store'])->name('paket.store');
            Route::put('paket/{paket}', [PaketInternetController::class, 'update'])->name('paket.update');
            Route::delete('paket/bulk', [PaketInternetController::class, 'bulkDelete'])->name('paket.bulkDelete');
        });

        Route::get('packages', [PackageServiceController::class, 'index'])->name('packages.index');
        Route::post('packages', [PackageServiceController::class, 'store'])->name('packages.store');
        Route::put('packages/{package}', [PackageServiceController::class, 'update'])->name('packages.update');
        Route::delete('packages/{package}', [PackageServiceController::class, 'destroy'])->name('packages.destroy');
        Route::post('packages/{package}/toggle', [PackageServiceController::class, 'toggleStatus'])->name('packages.toggle');

        Route::get('billing', [BillingInvoiceController::class, 'index'])->name('billing.index');
        Route::get('billing/export', [BillingInvoiceController::class, 'exportCsv'])->name('billing.export');
        Route::post('billing', [BillingInvoiceController::class, 'store'])->name('billing.store');
        Route::post('billing/generate', [BillingInvoiceController::class, 'generateBatch'])->name('billing.generate');
        Route::get('billing/generate/preview', [BillingInvoiceController::class, 'previewBatch'])->name('billing.preview');
        Route::post('billing/wa-reminder', [BillingInvoiceController::class, 'sendWaReminder'])->name('billing.wa');
        Route::get('billing/{billing}', [BillingInvoiceController::class, 'show'])->name('billing.show');
        Route::post('billing/{billing}/payment', [BillingInvoiceController::class, 'recordPayment'])->name('billing.payment');
        Route::post('billing/{billing}/pending', [BillingInvoiceController::class, 'markPending'])->name('billing.pending');
        Route::delete('billing/{billing}/void', [BillingInvoiceController::class, 'void'])->name('billing.void');

        Route::get('payment-gateways', [PaymentGatewayController::class, 'index'])->middleware('role:super_admin,admin')->name('gateways.index');
        Route::put('payment-gateways/{gateway}', [PaymentGatewayController::class, 'update'])->middleware('role:super_admin,admin')->name('gateways.update');
        Route::post('payment-gateways/{gateway}/toggle', [PaymentGatewayController::class, 'toggle'])->middleware('role:super_admin,admin')->name('gateways.toggle');

        // Menu tanpa halaman sitemap: placeholder "dalam pengembangan".
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/mitra-accounts', [ProfileMitraAccountController::class, 'store'])->name('profile.mitra-accounts.store');
    Route::patch('/profile/mitra-accounts/{user}/toggle', [ProfileMitraAccountController::class, 'toggle'])->name('profile.mitra-accounts.toggle');
    Route::delete('/profile/mitra-accounts/{user}', [ProfileMitraAccountController::class, 'destroy'])->name('profile.mitra-accounts.destroy');
    Route::delete('/profile/mitra-accounts', [ProfileMitraAccountController::class, 'bulkDestroy'])->name('profile.mitra-accounts.bulk-destroy');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
