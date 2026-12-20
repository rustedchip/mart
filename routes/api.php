<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BarcodeController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\InventoryController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\LogController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PriceListController;
use App\Http\Controllers\Api\V1\PurchaseOrderController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\SettingController;
use App\Http\Controllers\Api\V1\SupplierController;
use App\Http\Controllers\Api\V1\TagBatchController;
use App\Http\Controllers\Api\V1\TrashController;
use App\Http\Controllers\Api\V1\UserController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::prefix('v1')->group(function () {

    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('api.locale');
    Route::get('/public/business-profile', [SettingController::class, 'publicProfile'])->middleware('api.locale');
    Route::post('/auth/register', [AuthController::class, 'register'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::post('/auth/logout', [AuthController::class, 'logout'])->middleware(['auth:sanctum', 'api.locale']);
    Route::get('/auth/me', [AuthController::class, 'me'])->middleware(['auth:sanctum', 'api.locale']);
    Route::post('/auth/email/verify', [AuthController::class, 'verifyEmail'])->middleware('api.locale');
    Route::post('/auth/email/resend', [AuthController::class, 'resendVerification'])->middleware(['auth:sanctum', 'api.locale']);
    Route::post('/auth/password/email', [AuthController::class, 'forgotPassword'])->middleware('api.locale');
    Route::post('/auth/password/reset', [AuthController::class, 'resetPassword'])->middleware('api.locale');

    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth:sanctum', 'api.locale']);
    Route::get('/notifications', [NotificationController::class, 'index'])->middleware(['auth:sanctum', 'api.locale']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])->middleware(['auth:sanctum', 'api.locale']);

    Route::get('/customers', [CustomerController::class, 'index'])->middleware(['auth:sanctum', 'api.locale']);
    Route::post('/customers', [CustomerController::class, 'store'])->middleware(['auth:sanctum', 'api.locale']);
    Route::get('/customers/{id}', [CustomerController::class, 'show'])->middleware(['auth:sanctum', 'api.locale']);
    Route::put('/customers/{id}', [CustomerController::class, 'update'])->middleware(['auth:sanctum', 'api.locale']);
    Route::put('/customers/{id}/delete', [CustomerController::class, 'softDelete'])->middleware(['auth:sanctum', 'api.locale']);
    Route::put('/customers/{id}/restore', [CustomerController::class, 'restore'])->middleware(['auth:sanctum', 'api.locale']);
    Route::delete('/customers/{id}', [CustomerController::class, 'destroy'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);

    Route::get('/inventory/categories', [InventoryController::class, 'categoriesIndex'])->middleware(['auth:sanctum', 'api.locale']);
    Route::post('/inventory/categories', [InventoryController::class, 'categoriesCreate'])->middleware(['auth:sanctum', 'api.locale']);
    Route::put('/inventory/categories/{id}', [InventoryController::class, 'categoriesUpdate'])->middleware(['auth:sanctum', 'api.locale']);
    Route::delete('/inventory/categories/{id}', [InventoryController::class, 'categoriesDelete'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);

    Route::get('/inventory/products', [InventoryController::class, 'productsIndex'])->middleware(['auth:sanctum', 'api.locale']);
    Route::post('/inventory/products', [InventoryController::class, 'productsCreate'])->middleware(['auth:sanctum', 'api.locale']);
    Route::get('/inventory/products/{id}', [InventoryController::class, 'productsShow'])->middleware(['auth:sanctum', 'api.locale']);
    Route::put('/inventory/products/{id}', [InventoryController::class, 'productsUpdate'])->middleware(['auth:sanctum', 'api.locale']);
    Route::delete('/inventory/products/{id}', [InventoryController::class, 'productsDelete'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::post('/inventory/products/{id}/restock', [InventoryController::class, 'restock'])->middleware(['auth:sanctum', 'api.locale']);
    Route::post('/inventory/products/{id}/quick-sell', [InventoryController::class, 'quickSell'])->middleware(['auth:sanctum', 'api.locale']);

    Route::get('/inventory/transactions', [InventoryController::class, 'transactionsIndex'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::get('/inventory/transactions/{id}', [InventoryController::class, 'transactionsShow'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::put('/inventory/transactions/{id}', [InventoryController::class, 'transactionsUpdate'])->middleware(['auth:sanctum', 'api.locale']);
    Route::delete('/inventory/transactions/{id}', [InventoryController::class, 'transactionsDelete'])->middleware(['auth:sanctum', 'api.locale']);

    Route::post('/inventory/invoices/{invoice}/products/{product}/sell', [InventoryController::class, 'sellOnInvoice'])->middleware(['auth:sanctum', 'api.locale']);
    Route::delete('/inventory/{task}/{id}/transactions/{transaction}', [InventoryController::class, 'cancelTransaction'])->middleware(['auth:sanctum', 'api.locale']);
    Route::put('/inventory/{task}/{id}/transactions/{transaction}', [InventoryController::class, 'updateTransactionQuantity'])->middleware(['auth:sanctum', 'api.locale']);

    Route::post('/barcode', [BarcodeController::class, 'scan'])->middleware(['auth:sanctum', 'api.locale']);
    Route::post('/barcode/invoice', [BarcodeController::class, 'scanInvoice'])->middleware(['auth:sanctum', 'api.locale']);

    Route::get('/invoices', [InvoiceController::class, 'index'])->middleware(['auth:sanctum', 'api.locale']);
    Route::post('/invoices', [InvoiceController::class, 'create'])->middleware(['auth:sanctum', 'api.locale']);
    Route::get('/invoices/{id}', [InvoiceController::class, 'show'])->middleware(['auth:sanctum', 'api.locale']);
    Route::put('/invoices/{id}', [InvoiceController::class, 'update'])->middleware(['auth:sanctum', 'api.locale']);
    Route::put('/invoices/{id}/delete', [InvoiceController::class, 'softDelete'])->middleware(['auth:sanctum', 'api.locale']);
    Route::put('/invoices/{id}/restore', [InvoiceController::class, 'restore'])->middleware(['auth:sanctum', 'api.locale']);
    Route::delete('/invoices/{id}', [InvoiceController::class, 'destroy'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::put('/invoices/{id}/update-customer/{customer}', [InvoiceController::class, 'updateCustomer'])->middleware(['auth:sanctum', 'api.locale']);
    Route::get('/invoices/{id}/print/{task}', [InvoiceController::class, 'print'])->middleware(['auth:sanctum', 'api.locale']);
    Route::post('/invoices/{id}/email', [InvoiceController::class, 'email'])->middleware(['auth:sanctum', 'api.locale']);
    Route::get('/invoices/{id}/items', [InvoiceController::class, 'itemsIndex'])->middleware(['auth:sanctum', 'api.locale']);
    Route::post('/invoices/{id}/items', [InvoiceController::class, 'createItem'])->middleware(['auth:sanctum', 'api.locale']);
    Route::put('/invoices/{invoiceId}/items/{itemId}', [InvoiceController::class, 'updateItem'])->middleware(['auth:sanctum', 'api.locale']);
    Route::delete('/invoices/{invoiceId}/items/{itemId}', [InvoiceController::class, 'deleteItem'])->middleware(['auth:sanctum', 'api.locale']);

    Route::get('/invoice-settings', [InvoiceController::class, 'settingsIndex'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::post('/invoice-settings', [InvoiceController::class, 'createSetting'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::put('/invoice-settings/tax', [InvoiceController::class, 'updateTaxSetting'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::put('/invoice-settings/{id}', [InvoiceController::class, 'updateSetting'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::delete('/invoice-settings/{id}', [InvoiceController::class, 'deleteSetting'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);

    Route::get('/payments', [PaymentController::class, 'index'])->middleware(['auth:sanctum', 'api.locale']);
    Route::post('/payments/{id?}', [PaymentController::class, 'store'])->middleware(['auth:sanctum', 'api.locale']);
    Route::get('/payments/{id}', [PaymentController::class, 'show'])->middleware(['auth:sanctum', 'api.locale']);
    Route::put('/payments/{id}', [PaymentController::class, 'update'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::delete('/payments/{id}', [PaymentController::class, 'destroy'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);

    Route::post('/reports/preview', [ReportController::class, 'preview'])->middleware(['auth:sanctum', 'api.locale']);
    Route::get('/reports/print', [ReportController::class, 'print'])->middleware(['auth:sanctum', 'api.locale']);
    Route::post('/reports/register', [ReportController::class, 'register'])->middleware(['auth:sanctum', 'api.locale']);
    Route::post('/reports/register/insert', [ReportController::class, 'registerInsert'])->middleware(['auth:sanctum', 'api.locale']);

    Route::get('/suppliers', [SupplierController::class, 'index'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::post('/suppliers', [SupplierController::class, 'store'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::get('/suppliers/{id}', [SupplierController::class, 'show'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::put('/suppliers/{id}', [SupplierController::class, 'update'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::put('/suppliers/{id}/toggle-active', [SupplierController::class, 'toggleActive'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);

    Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::get('/purchase-orders/{id}', [PurchaseOrderController::class, 'show'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::put('/purchase-orders/{id}', [PurchaseOrderController::class, 'update'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::delete('/purchase-orders/{id}', [PurchaseOrderController::class, 'destroy'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::put('/purchase-orders/{id}/send', [PurchaseOrderController::class, 'send'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::put('/purchase-orders/{id}/cancel', [PurchaseOrderController::class, 'cancel'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);

    Route::post('/purchase-orders/{id}/receive', [PurchaseOrderController::class, 'receive'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::put('/purchase-orders/{id}/close', [PurchaseOrderController::class, 'close'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::get('/purchase-orders/{id}/print', [PurchaseOrderController::class, 'print'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::post('/purchase-orders/{id}/email', [PurchaseOrderController::class, 'email'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::get('/price-lists', [PriceListController::class, 'index'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::post('/price-lists', [PriceListController::class, 'store'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::get('/price-lists/{id}', [PriceListController::class, 'show'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::put('/price-lists/{id}', [PriceListController::class, 'update'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::delete('/price-lists/{id}', [PriceListController::class, 'destroy'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::post('/price-lists/{id}/items', [PriceListController::class, 'upsertItem'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::delete('/price-list-items/{itemId}', [PriceListController::class, 'destroyItem'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::get('/inventory/products/{id}/prices', [PriceListController::class, 'productPrices'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::get('/pricing/resolve', [PriceListController::class, 'resolve'])->middleware(['auth:sanctum', 'api.locale']);
    Route::get('/pricing/options', [PriceListController::class, 'options'])->middleware(['auth:sanctum', 'api.locale']);
    Route::put('/invoices/{id}/price-list', [InvoiceController::class, 'changePriceList'])->middleware(['auth:sanctum', 'api.locale']);

    Route::get('/tag-batches/current', [TagBatchController::class, 'current'])->middleware(['auth:sanctum', 'api.locale']);
    Route::get('/tag-batches/{id}', [TagBatchController::class, 'show'])->middleware(['auth:sanctum', 'api.locale']);
    Route::post('/tag-batches/{id}/scan', [TagBatchController::class, 'scan'])->middleware(['auth:sanctum', 'api.locale']);
    Route::post('/tag-batches/{id}/items', [TagBatchController::class, 'addProduct'])->middleware(['auth:sanctum', 'api.locale']);
    Route::put('/tag-batches/{id}/items/{itemId}', [TagBatchController::class, 'setCount'])->middleware(['auth:sanctum', 'api.locale']);
    Route::put('/tag-batches/{id}/clear', [TagBatchController::class, 'clear'])->middleware(['auth:sanctum', 'api.locale']);
    Route::get('/tag-batches/{id}/print', [TagBatchController::class, 'print'])->middleware(['auth:sanctum', 'api.locale']);

    Route::get('/logs', [LogController::class, 'index'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);

    Route::get('/trash', [TrashController::class, 'index'])->middleware(['auth:sanctum', 'api.locale']);

    Route::get('/users/profile', [UserController::class, 'profile'])->middleware(['auth:sanctum', 'api.locale']);
    Route::put('/users/profile/password', [UserController::class, 'updatePassword'])->middleware(['auth:sanctum', 'api.locale']);
    Route::get('/users', [UserController::class, 'index'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::put('/users/{id}', [UserController::class, 'update'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::put('/users/{id}/password', [UserController::class, 'resetPassword'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::delete('/users/{id}', [UserController::class, 'destroy'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);

    Route::get('/settings', [SettingController::class, 'index'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::put('/settings/business-profile', [SettingController::class, 'updateProfile'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);
    Route::put('/settings/{id}', [SettingController::class, 'update'])->middleware(['auth:sanctum', 'api.admin', 'api.locale']);

    Route::post('/public-new-customer', [CustomerController::class, 'publicNewCustomer'])->middleware('api.locale');
});
