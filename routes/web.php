<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\ProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WilayahController;
use App\Http\Controllers\OrderHistoryController;
use App\Http\Controllers\HomeController;

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminProductController;
use App\Http\Controllers\AdminBrandController;
use App\Http\Controllers\AdminStockController;
use App\Http\Controllers\AdminOrderController;
use App\Http\Controllers\AdminHomepageController;
use App\Http\Controllers\AdminSalesReportController;
use App\Http\Controllers\AdminPaymentReportController;


// =====================================================
// ADMIN ROUTES
// =====================================================

Route::prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Login admin
        Route::get('/login', [AdminAuthController::class, 'showLogin'])
            ->name('login');

        Route::post('/login', [AdminAuthController::class, 'login'])
            ->name('login.process');

        // Halaman khusus admin yang sudah login
        Route::middleware('admin')->group(function () {

            // Dashboard
            Route::get('/dashboard', [AdminDashboardController::class, 'index'])
                ->name('dashboard');

            // Manajemen konten homepage berbasis database.
            Route::get('/homepage-content', [AdminHomepageController::class, 'index'])
                ->name('homepage.index');

            Route::put('/homepage-content', [AdminHomepageController::class, 'update'])
                ->name('homepage.update');
            // Laporan Penjualan
            Route::get('/reports/sales', [AdminSalesReportController::class, 'index'])
                ->name('sales-report.index');

            Route::get('/reports/sales/export', [AdminSalesReportController::class, 'export'])
                ->name('sales-report.export');

            // Laporan Payment Gateway (berdasarkan catatan Midtrans di database)
            Route::get('/reports/payment-gateway', [AdminPaymentReportController::class, 'index'])
                ->name('payment-report.index');

            Route::get('/reports/payment-gateway/export', [AdminPaymentReportController::class, 'export'])
                ->name('payment-report.export');

            Route::get('/reports/payment-gateway/{id}', [AdminPaymentReportController::class, 'show'])
                ->name('payment-report.show');

            // Logout
            Route::post('/logout', [AdminAuthController::class, 'logout'])
                ->name('logout');

            // Manajemen Produk
            Route::resource('products', AdminProductController::class)
                ->except(['show'])
                ->names('products');

            // Manajemen Merek
            Route::resource('brands', AdminBrandController::class)
                ->except(['show'])
                ->names('brands');

            // Manajemen Stok
            Route::get('/stocks', [AdminStockController::class, 'index'])
                ->name('stocks.index');

            Route::put('/stocks/{id}', [AdminStockController::class, 'update'])
                ->name('stocks.update');

            // Manajemen Pesanan
            Route::get('/orders', [AdminOrderController::class, 'index'])
                ->name('orders.index');

            Route::get('/orders/{id}', [AdminOrderController::class, 'show'])
                ->name('orders.show');

            Route::post('/orders/{id}/cod-payment/confirm', [
                AdminOrderController::class,
                'confirmCodPayment',
            ])->name('orders.cod-payment.confirm');

            // Update status pengiriman dan nomor resi
            Route::put('/orders/{id}/shipping', [
                AdminOrderController::class,
                'updateShipping'
            ])->name('orders.shipping.update');

            // Manajemen Pengiriman
            Route::get('/shipping', [AdminOrderController::class, 'shippingIndex'])
                ->name('shipping.index');

            Route::get('/shipping/{id}', [AdminOrderController::class, 'shippingShow'])
                ->name('shipping.show');

            Route::put('/shipping/{id}', [
                AdminOrderController::class,
                'updateShipping'
            ])->name('shipping.update');

        });
    });


// =====================================================
// CUSTOMER HOMEPAGE
// =====================================================

Route::get('/', [HomeController::class, 'index'])
    ->name('home');


// =====================================================
// CUSTOMER PRODUCT ROUTES
// =====================================================

Route::get('/products', [ProductController::class, 'index'])
    ->name('products.index');

Route::get('/products/{slug}', [ProductController::class, 'show'])
    ->name('products.show');


// =====================================================
// SHOPPING CART ROUTES
// =====================================================

Route::post('/cart/add/{slug}', [CartController::class, 'add'])
    ->name('cart.add');

Route::get('/cart', [CartController::class, 'index'])
    ->name('cart.index');

Route::post('/cart/update/{key}', [CartController::class, 'update'])
    ->name('cart.update');

Route::post('/cart/remove/{key}', [CartController::class, 'remove'])
    ->name('cart.remove');


// =====================================================
// CUSTOMER AUTHENTICATION
// =====================================================

Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.process');

    Route::get('/register', [AuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [AuthController::class, 'register'])
        ->name('register.process');

});


// =====================================================
// CUSTOMER ACCOUNT / PROFILE
// =====================================================

Route::middleware('auth')->group(function () {

    // Menampilkan halaman profil pelanggan
    Route::get('/account', [ProfileController::class, 'index'])
        ->name('account');

    // Mengubah informasi pribadi
    Route::put('/account/profile', [
        ProfileController::class,
        'updateProfile'
    ])->name('account.profile.update');

    // Menambah alamat pengiriman
    Route::post('/account/address', [
        ProfileController::class,
        'storeAddress'
    ])->name('account.address.store');

    // Mengubah alamat pengiriman
    Route::put('/account/address/{id}', [
        ProfileController::class,
        'updateAddress'
    ])->name('account.address.update');

    // Menghapus alamat pengiriman
    Route::delete('/account/address/{id}', [
        ProfileController::class,
        'deleteAddress'
    ])->name('account.address.delete');

    // Mengubah password
    Route::put('/account/password', [
        ProfileController::class,
        'updatePassword'
    ])->name('account.password.update');

});


// =====================================================
// CHECKOUT ROUTES
// =====================================================

Route::middleware('auth')->group(function () {

    Route::get('/checkout', [CheckoutController::class, 'index'])
        ->name('checkout');

    Route::post('/checkout/customer-details', [
        CheckoutController::class,
        'updateCustomerDetails'
    ])->name('checkout.customer.update');

    Route::post('/checkout/payment-method', [
        CheckoutController::class,
        'savePaymentMethod'
    ])->name('checkout.payment.update');

    Route::post('/checkout/place-order', [
        CheckoutController::class,
        'placeOrder'
    ])->name('checkout.place');

    Route::get('/checkout/success/{id}', [
        CheckoutController::class,
        'success'
    ])->name('checkout.success');

    Route::post('/checkout/{id}/cancel', [
        CheckoutController::class,
        'cancelOrder'
    ])->name('checkout.cancel');

    Route::post('/checkout/{id}/pay', [
        CheckoutController::class,
        'payWithMidtrans'
    ])->name('checkout.pay');

    // Riwayat Pesanan Pelanggan
    Route::get('/account/orders', [OrderHistoryController::class, 'index'])
        ->name('account.orders');

    Route::get('/account/orders/{id}', [OrderHistoryController::class, 'show'])
        ->name('account.orders.show');
});


// =====================================================
// MIDTRANS WEBHOOK
// =====================================================

Route::post('/midtrans/notification', [
    CheckoutController::class,
    'handleNotification'
])->name('midtrans.notification');


// =====================================================
// CUSTOMER LOGOUT
// =====================================================

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// API Wilayah untuk dropdown alamat StepUp
Route::get('/wilayah/provinsi', [WilayahController::class, 'provinces']);

Route::get('/wilayah/kabupaten/{code}', [WilayahController::class, 'regencies']);

Route::get('/wilayah/kecamatan/{code}', [WilayahController::class, 'districts']);

Route::get('/wilayah/desa/{code}', [WilayahController::class, 'villages']);
