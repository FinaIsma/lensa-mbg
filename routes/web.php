<?php

use App\Http\Controllers\Admin\AuditTrailController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\SppgManagementController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\KepalaSPPG\CorrectionRequestController as KepalaSPPGCorrectionController;
use App\Http\Controllers\KepalaSPPG\DashboardController as KepalaSPPGDashboardController;
use App\Http\Controllers\KepalaSPPG\ProfileController;
use App\Http\Controllers\KepalaSPPG\StaffManagementController;
use App\Http\Controllers\Public\PublicPortalController;
use App\Http\Controllers\Staff\BatchController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\Staff\DestinationController;
use App\Http\Controllers\Staff\HasilController;
use App\Http\Controllers\Staff\LimbahController;
use App\Http\Controllers\Staff\LotController;
use App\Http\Controllers\Staff\MaterialController;
use App\Http\Controllers\Staff\MenuResepController;
use App\Http\Controllers\Staff\PengirimanController;
use App\Http\Controllers\Staff\PengolahanController;
use App\Http\Controllers\Staff\PurchaseController;
use App\Http\Controllers\Staff\ReceivingController;
use App\Http\Controllers\Staff\RiwayatController;
use App\Http\Controllers\Staff\SupplierController;
use App\Http\Controllers\WilayahController;
use Illuminate\Support\Facades\Route;

// Halaman Publik (Penerima, Radar MBG, & Traceability)
Route::get('/', [PublicPortalController::class, 'index'])->name('public.home');
Route::get('/s/{kode}', [PublicPortalController::class, 'sppgDetail'])->name('public.sppg');
Route::get('/telusur/{batch_code?}', [PublicPortalController::class, 'traceBatch'])->name('public.trace');
Route::get('/api/public/destinations', [PublicPortalController::class, 'searchDestinations'])->name('api.public.destinations');

Route::middleware('guest:web,staff')->group(function () {
    Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.process');

    Route::get('/register', [RegisterController::class, 'showRegister'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->name('register.process');
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Local API routes for Wilayah Indonesia
Route::get('/api/wilayah/provinces', [WilayahController::class, 'getProvinces']);
Route::get('/api/wilayah/regencies/{provinceId}', [WilayahController::class, 'getRegencies']);
Route::get('/api/wilayah/districts/{regencyId}', [WilayahController::class, 'getDistricts']);
Route::get('/api/wilayah/villages/{districtId}', [WilayahController::class, 'getVillages']);
Route::get('/api/check-email', [RegisterController::class, 'checkEmail'])->name('api.check-email');

Route::middleware(['role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::redirect('/users', '/admin/sppg')->name('users.index');
    Route::get('/sppg', [SppgManagementController::class, 'index'])->name('sppg.index');
    Route::get('/sppg/{id}', [SppgManagementController::class, 'show'])->name('sppg.show');
    Route::post('/sppg/{id}/status', [SppgManagementController::class, 'updateStatus'])->name('sppg.updateStatus');
    Route::get('/sppg/{id}/status', fn () => redirect()->route('admin.sppg.index'));

    Route::get('/monitoring', function () {
        return redirect()->route('admin.dashboard')->with('info', 'Fitur Monitoring sedang dalam tahap pengembangan.');
    })->name('monitoring');

    Route::redirect('/correction-requests', '/admin/dashboard')->name('correction-requests.index');
    Route::redirect('/correction-request', '/admin/dashboard')->name('correction');

    Route::get('/audit-trail', [AuditTrailController::class, 'index'])->name('audit');
    Route::get('/audit', [AuditTrailController::class, 'index'])->name('audit-trail.index');
    Route::get('/audit-trail/export/csv', [AuditTrailController::class, 'exportCsv'])->name('audit.export.csv');
    Route::get('/audit-trail/export/pdf', [AuditTrailController::class, 'exportPdf'])->name('audit.export.pdf');
});

Route::middleware(['role:kepala_sppg'])->prefix('sppg')->name('sppg.')->group(function () {
    Route::get('/dashboard', [KepalaSPPGDashboardController::class, 'index'])->name('dashboard');
    Route::get('/correction-requests', [KepalaSPPGCorrectionController::class, 'index'])->name('correction-requests.index');
    Route::get('/correction-request', [KepalaSPPGCorrectionController::class, 'index'])->name('correction');
    Route::post('/correction-request/{id}/approve', [KepalaSPPGCorrectionController::class, 'approve'])->name('correction.approve');
    Route::post('/correction-request/{id}/reject', [KepalaSPPGCorrectionController::class, 'reject'])->name('correction.reject');
    Route::get('/audit-trail', [AuditTrailController::class, 'index'])->name('audit');
    Route::get('/audit', [AuditTrailController::class, 'index'])->name('audit-trail.index');
    Route::get('/audit-trail/export/csv', [AuditTrailController::class, 'exportCsv'])->name('audit.export.csv');
    Route::get('/audit-trail/export/pdf', [AuditTrailController::class, 'exportPdf'])->name('audit.export.pdf');

    // Staff Manajemen
    Route::get('/staff', [StaffManagementController::class, 'index'])->name('staff.index');
    Route::post('/staff', [StaffManagementController::class, 'store'])->name('staff.store');
    Route::get('/staff/{id}', [StaffManagementController::class, 'show'])->name('staff.show');
    Route::post('/staff/{id}/deactivate', [StaffManagementController::class, 'deactivate'])->name('staff.deactivate');

    // Profil & Ubah Kata Sandi Kepala SPPG
    Route::get('/profil', [ProfileController::class, 'getProfile'])->name('profile.show');
    Route::post('/profil/ajukan-perubahan', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::post('/ubah-kata-sandi', [ProfileController::class, 'updatePassword'])->name('password.update');
});

Route::middleware(['role:staff,kepala_sppg'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/dashboard', [StaffDashboardController::class, 'index'])->name('dashboard');

    // Data Master - Pemasok
    Route::get('/pemasok', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::post('/pemasok', [SupplierController::class, 'store'])->name('suppliers.store');
    Route::get('/pemasok/{id}', [SupplierController::class, 'show'])->name('suppliers.show');
    Route::put('/pemasok/{id}', [SupplierController::class, 'update'])->name('suppliers.update');
    Route::post('/pemasok/{id}/toggle-status', [SupplierController::class, 'toggleStatus'])->name('suppliers.toggle');

    // Data Master - Bahan
    Route::get('/bahan', [MaterialController::class, 'index'])->name('materials.index');
    Route::post('/bahan', [MaterialController::class, 'store'])->name('materials.store');
    Route::get('/bahan/{id}', [MaterialController::class, 'show'])->name('materials.show');
    Route::put('/bahan/{id}', [MaterialController::class, 'update'])->name('materials.update');
    Route::post('/bahan/{id}/toggle-status', [MaterialController::class, 'toggleStatus'])->name('materials.toggle');

    // Data Master - Tujuan
    Route::get('/tujuan', [DestinationController::class, 'index'])->name('destinations.index');
    Route::post('/tujuan', [DestinationController::class, 'store'])->name('destinations.store');
    Route::get('/tujuan/{id}', [DestinationController::class, 'show'])->name('destinations.show');
    Route::put('/tujuan/{id}', [DestinationController::class, 'update'])->name('destinations.update');
    Route::delete('/tujuan/{id}', [DestinationController::class, 'destroy'])->name('destinations.destroy');

    // Data Master - Menu & Resep
    Route::get('/menu-resep', [MenuResepController::class, 'index'])->name('menu-resep.index');
    Route::get('/menu', [MenuResepController::class, 'menus'])->name('menus.index');
    Route::post('/menu', [MenuResepController::class, 'storeMenu'])->name('menus.store');
    Route::put('/menu/{id}', [MenuResepController::class, 'updateMenu'])->name('menus.update');
    Route::post('/menu/{id}/toggle-status', [MenuResepController::class, 'toggleMenuStatus'])->name('menus.toggle');

    Route::get('/resep', [MenuResepController::class, 'recipes'])->name('recipes.index');
    Route::post('/resep', [MenuResepController::class, 'storeRecipe'])->name('recipes.store');
    Route::get('/resep/{id}', [MenuResepController::class, 'showRecipe'])->name('recipes.show');
    Route::put('/resep/{id}', [MenuResepController::class, 'updateRecipe'])->name('recipes.update');
    Route::post('/resep/{id}/version', [MenuResepController::class, 'createVersion'])->name('recipes.createVersion');
    Route::post('/resep/{id}/toggle-status', [MenuResepController::class, 'toggleRecipeStatus'])->name('recipes.toggle');
    Route::post('/nutrition-types', [MenuResepController::class, 'storeNutritionType'])->name('nutrition-types.store');

    // Pengadaan - Pembelian
    Route::get('/pembelian', [PurchaseController::class, 'index'])->name('purchases.index');
    Route::get('/pembelian/create', [PurchaseController::class, 'create'])->name('purchases.create');
    Route::post('/pembelian', [PurchaseController::class, 'store'])->name('purchases.store');
    Route::get('/pembelian/{id}', [PurchaseController::class, 'show'])->name('purchases.show');
    Route::get('/pembelian/{id}/edit', [PurchaseController::class, 'edit'])->name('purchases.edit');
    Route::put('/pembelian/{id}', [PurchaseController::class, 'update'])->name('purchases.update');
    Route::post('/pembelian/{id}/order', [PurchaseController::class, 'order'])->name('purchases.order');
    Route::post('/pembelian/{id}/cancel', [PurchaseController::class, 'cancel'])->name('purchases.cancel');
    Route::get('/pembelian/{id}/print', [PurchaseController::class, 'print'])->name('purchases.print');
    Route::get('/pembelian/{id}/pdf', [PurchaseController::class, 'exportPdf'])->name('purchases.pdf');

    // Pengadaan - Penerimaan
    Route::get('/penerimaan', [ReceivingController::class, 'index'])->name('receivings.index');
    Route::get('/penerimaan/create', [ReceivingController::class, 'create'])->name('receivings.create');
    Route::get('/penerimaan/po/{id}/items', [ReceivingController::class, 'getPurchaseItems'])->name('receivings.po-items');
    Route::post('/penerimaan', [ReceivingController::class, 'store'])->name('receivings.store');
    Route::get('/penerimaan/{id}', [ReceivingController::class, 'show'])->name('receivings.show');
    Route::post('/penerimaan/{id}/confirm', [ReceivingController::class, 'confirm'])->name('receivings.confirm');
    Route::post('/penerimaan/{id}/void', [ReceivingController::class, 'void'])->name('receivings.void');
    Route::post('/penerimaan/{id}/koreksi', [ReceivingController::class, 'requestCorrection'])->name('receivings.koreksi');
    Route::get('/penerimaan/{id}/barcode', [ReceivingController::class, 'printAllBarcodes'])->name('receivings.barcode-all');
    Route::get('/penerimaan/{id}/barcode/{lotId}', [ReceivingController::class, 'printBarcode'])->name('receivings.barcode');

    // Stok - Lot Bahan & Riwayat
    Route::get('/lot', [LotController::class, 'index'])->name('lots.index');
    Route::get('/lot/barcode/{barcode?}', [LotController::class, 'findByBarcode'])->name('lots.find-by-barcode')->where('barcode', '.*');
    Route::get('/lot/{id}', [LotController::class, 'show'])->name('lots.show')->whereNumber('id');
    Route::get('/lot/{id}/print', [LotController::class, 'print'])->name('lots.print')->whereNumber('id');
    Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');

    // Produksi - Batch
    Route::get('/batch', [BatchController::class, 'index'])->name('batches.index');
    Route::get('/batch/create', [BatchController::class, 'create'])->name('batches.create');
    Route::get('/batch/recipe-materials', [BatchController::class, 'getRecipeMaterials'])->name('batches.recipe-materials');
    Route::get('/batch/material-lots', [BatchController::class, 'getMaterialLots'])->name('batches.material-lots');
    Route::post('/batch', [BatchController::class, 'store'])->name('batches.store');
    Route::get('/batch/{id}', [BatchController::class, 'show'])->name('batches.show');
    Route::get('/batch/{id}/edit', [BatchController::class, 'edit'])->name('batches.edit');
    Route::put('/batch/{id}', [BatchController::class, 'update'])->name('batches.update');
    Route::post('/batch/{id}/confirm', [BatchController::class, 'confirm'])->name('batches.confirm');
    Route::post('/batch/{id}/cancel', [BatchController::class, 'cancel'])->name('batches.cancel');

    // Produksi - Pengolahan
    Route::get('/pengolahan', [PengolahanController::class, 'index'])->name('pengolahan.index');
    Route::post('/pengolahan/tahap', [PengolahanController::class, 'storeStep'])->name('pengolahan.step.store');
    Route::post('/pengolahan/tahap/{id}/selesaikan', [PengolahanController::class, 'completeStep'])->name('pengolahan.step.complete');
    Route::post('/pengolahan/tahap/{id}/evidences', [PengolahanController::class, 'uploadStepEvidences'])->name('pengolahan.step.evidences');
    Route::post('/pengolahan/batch/{id}/selesaikan', [PengolahanController::class, 'completeBatch'])->name('pengolahan.batch.complete');

    // Produksi - Hasil
    Route::get('/hasil', [HasilController::class, 'index'])->name('hasil.index');
    Route::get('/hasil/batch/{id}', [HasilController::class, 'getBatchInfo'])->name('hasil.batch-info');
    Route::post('/hasil', [HasilController::class, 'store'])->name('hasil.store');
    Route::post('/hasil/susut', [HasilController::class, 'storeSusut'])->name('hasil.susut.store');

    // Distribusi - Pengiriman
    Route::get('/pengiriman', [PengirimanController::class, 'index'])->name('pengiriman.index');
    Route::get('/pengiriman/batch-info/{id}', [PengirimanController::class, 'getBatchInfo'])->name('pengiriman.batch-info');
    Route::post('/pengiriman', [PengirimanController::class, 'store'])->name('pengiriman.store');
    Route::get('/pengiriman/{id}', [PengirimanController::class, 'show'])->name('pengiriman.show');
    Route::put('/pengiriman/{id}', [PengirimanController::class, 'update'])->name('pengiriman.update');
    Route::post('/pengiriman/{id}/kirim', [PengirimanController::class, 'markAsSent'])->name('pengiriman.mark-sent');
    Route::post('/pengiriman/{id}/terima', [PengirimanController::class, 'markAsReceived'])->name('pengiriman.mark-received');
    Route::post('/pengiriman/{id}/batal', [PengirimanController::class, 'cancel'])->name('pengiriman.cancel');

    // Distribusi - Limbah
    Route::get('/limbah', [LimbahController::class, 'index'])->name('limbah.index');
    Route::get('/limbah/batch-info/{id}', [LimbahController::class, 'getBatchInfo'])->name('limbah.batch-info');
    Route::get('/limbah/lot-info/{id}', [LimbahController::class, 'getLotInfo'])->name('limbah.lot-info');
    Route::post('/limbah', [LimbahController::class, 'store'])->name('limbah.store');
    Route::post('/limbah/koreksi', [LimbahController::class, 'ajukanKoreksi'])->name('limbah.koreksi');

    // Ubah Kata Sandi Staff
    Route::post('/ubah-kata-sandi', [ProfileController::class, 'updatePassword'])->name('password.update');
});

// Route untuk melayani file storage public secara andal (fallback symlink di Windows/Local)
Route::get('/storage/{path}', function ($path) {
    $filePath = storage_path('app/public/'.$path);
    if (file_exists($filePath)) {
        return response()->file($filePath);
    }

    $publicPath = public_path('storage/'.$path);
    if (file_exists($publicPath)) {
        return response()->file($publicPath);
    }

    // Fallback andal jika file fisik tidak berada di disk lokal (database cloud / seeder)
    if (str_contains($path, 'hasil') || str_contains($path, 'pre-distribution')) {
        return redirect('https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=800&q=80');
    }
    if (str_contains($path, 'processing')) {
        return redirect('https://images.unsplash.com/photo-1556910103-1c02745aae4d?auto=format&fit=crop&w=800&q=80');
    }
    if (str_contains($path, 'receivings') || str_contains($path, 'receiving')) {
        return redirect('https://images.unsplash.com/photo-1610348725531-843dff563e2c?auto=format&fit=crop&w=800&q=80');
    }
    if (str_contains($path, 'pengiriman') || str_contains($path, 'distribution')) {
        return redirect('https://images.unsplash.com/photo-1580582932707-520aed937b7b?auto=format&fit=crop&w=800&q=80');
    }

    return redirect('https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=800&q=80');
})->where('path', '.*');
