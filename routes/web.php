<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PublicPaymentController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::post('/demo/leads', [DashboardController::class, 'submitLead'])->name('demo.leads.submit');
Route::post('/demo/leads/{lead}/invoice', [DashboardController::class, 'createInvoice'])->name('demo.leads.invoice');
Route::post('/demo/chaser/run', [DashboardController::class, 'runChaser'])->name('demo.chaser.run');
Route::post('/demo/invoices/{invoice}/toggle-dispute', [DashboardController::class, 'toggleDispute'])->name('demo.invoices.toggle-dispute');
Route::post('/demo/invoices/{invoice}/mark-paid', [DashboardController::class, 'markPaid'])->name('demo.invoices.mark-paid');
Route::post('/demo/webhooks/{delivery}/replay', [DashboardController::class, 'replayWebhook'])->name('demo.webhooks.replay');
Route::post('/demo/settings', [DashboardController::class, 'updateWebhookSettings'])->name('demo.settings.update');
Route::post('/demo/reset', [DashboardController::class, 'resetDemo'])->name('demo.reset');

Route::get('/pay/{token}', [PublicPaymentController::class, 'show'])->name('pay.show');
Route::post('/pay/{token}/confirm', [PublicPaymentController::class, 'pay'])->name('pay.confirm');
Route::post('/pay/{token}/dispute', [PublicPaymentController::class, 'dispute'])->name('pay.dispute');
