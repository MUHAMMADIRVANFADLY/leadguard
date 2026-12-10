<?php

use App\Http\Controllers\Api\LeadWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/leads', [LeadWebhookController::class, 'store'])->name('api.webhooks.leads');
Route::post('/webhooks/invoices/{invoice}/dispute', [LeadWebhookController::class, 'disputeInvoice'])->name('api.webhooks.invoices.dispute');
