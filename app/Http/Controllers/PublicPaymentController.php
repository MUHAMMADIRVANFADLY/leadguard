<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\InvoiceChaserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicPaymentController extends Controller
{
    public function show(string $token): View
    {
        $invoice = Invoice::with(['workspace', 'lead'])->where('payment_token', $token)->firstOrFail();

        return view('pay', compact('invoice'));
    }

    public function pay(string $token, InvoiceChaserService $chaser): RedirectResponse
    {
        $invoice = Invoice::where('payment_token', $token)->firstOrFail();
        $chaser->markPaid($invoice);

        return redirect()
            ->route('pay.show', $token)
            ->with('status', 'Payment confirmed! Automated reminders have been stopped.');
    }

    public function dispute(Request $request, string $token, InvoiceChaserService $chaser): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $invoice = Invoice::where('payment_token', $token)->firstOrFail();
        $chaser->pauseForDispute($invoice, $validated['reason']);

        return redirect()
            ->route('pay.show', $token)
            ->with('status', 'Question logged. Automated payment reminders have been paused immediately for human review.');
    }
}
