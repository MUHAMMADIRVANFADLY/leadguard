<!DOCTYPE html>
<html lang="{{ $invoice->workspace->locale === 'id' ? 'id' : 'en' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoice->invoice_number }} — {{ $invoice->workspace->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root,
        [data-theme="warm-teal"] {
            --bg-page: #F6F4EE;
            --bg-subtle: #F3EFE7;
            --border: rgba(31, 27, 22, 0.09);
            --text-primary: #1F1B16;
            --text-secondary: #5A5247;
            --text-muted: #7C7265;
            --accent: #0F766E;
            --accent-hover: #0D5E58;
        }
        [data-theme="sky-cobalt"] {
            --bg-page: #F3F6FA;
            --bg-subtle: #F8FAFC;
            --border: rgba(15, 23, 42, 0.09);
            --text-primary: #0F172A;
            --text-secondary: #475569;
            --text-muted: #64748B;
            --accent: #2563EB;
            --accent-hover: #1D4ED8;
        }
        [data-theme="ivory-sage"] {
            --bg-page: #F8F7F4;
            --bg-subtle: #F3F6F3;
            --border: rgba(28, 25, 23, 0.09);
            --text-primary: #1C1917;
            --text-secondary: #57534E;
            --text-muted: #78716C;
            --accent: #15803D;
            --accent-hover: #166534;
        }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--bg-page);
            color: var(--text-primary);
        }
        .font-mono {
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
        }
        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }
        .theme-btn-primary {
            background-color: var(--accent);
            color: #FFFFFF;
        }
        .theme-btn-primary:hover {
            background-color: var(--accent-hover);
        }
    </style>
    <script>
        (function () {
            const saved = localStorage.getItem('leadguard_theme') || 'sky-cobalt';
            document.documentElement.setAttribute('data-theme', saved);
        })();
    </script>
</head>
@php
    $ws = $invoice->workspace;
    $isId = $ws->locale === 'id';
    $pillStyle = match($invoice->status) {
        'paid' => 'bg-emerald-50 text-emerald-800',
        'disputed' => 'bg-amber-50 text-amber-800',
        'overdue' => 'bg-rose-50 text-rose-800',
        default => 'bg-slate-100 text-slate-700',
    };
    $statusLabel = match($invoice->status) {
        'paid' => $isId ? 'Lunas' : 'Paid',
        'disputed' => $isId ? 'Dijeda' : 'Paused',
        'overdue' => $isId ? 'Terlambat' : 'Overdue',
        default => $isId ? 'Terkirim' : 'Sent',
    };
@endphp
<body class="min-h-screen flex items-center justify-center p-4 sm:p-6 antialiased">
    <div class="max-w-md w-full space-y-4">
        <div class="rounded-2xl bg-white p-6 sm:p-8 space-y-6 shadow-[0_8px_24px_rgba(0,0,0,0.05)]" style="border: 1px solid var(--border);">

            <!-- Header -->
            <div class="flex items-start justify-between gap-4 pb-5 border-b" style="border-color: var(--border);">
                <div>
                    <p class="text-[13px] font-medium" style="color: var(--text-secondary);">{{ $ws->name }}</p>
                    <h1 class="mt-1 font-mono text-[20px] font-semibold tracking-tight" style="color: var(--text-primary);">{{ $invoice->invoice_number }}</h1>
                    <p class="mt-1 text-[13px]" style="color: var(--text-muted);">{{ $invoice->title }}</p>
                </div>
                <span class="px-2.5 py-1 rounded-md text-[12px] font-medium shrink-0 {{ $pillStyle }}">
                    {{ $statusLabel }}
                </span>
            </div>

            @if (session('status'))
                <div class="rounded-lg px-4 py-3 text-[13px]" style="background-color: var(--bg-subtle); border: 1px solid var(--border); color: var(--text-primary);">
                    {{ session('status') }}
                </div>
            @endif

            <!-- Amount Box -->
            <div class="rounded-xl p-4 flex items-end justify-between gap-4" style="background-color: var(--bg-subtle); border: 1px solid var(--border);">
                <div>
                    <p class="text-[12px]" style="color: var(--text-muted);">{{ $isId ? 'Total tagihan' : 'Amount due' }}</p>
                    <p class="mt-1 text-[28px] leading-none font-semibold font-mono tabular-nums" style="color: var(--text-primary);">
                        {{ $ws->formatMoney($invoice->amount) }}
                    </p>
                </div>
                <div class="text-right">
                    <p class="text-[12px]" style="color: var(--text-muted);">{{ $isId ? 'Jatuh tempo' : 'Due date' }}</p>
                    <p class="mt-1 text-[13px] font-mono tabular-nums" style="color: var(--text-primary);">{{ $invoice->due_date->format('Y-m-d') }}</p>
                </div>
            </div>

            @if ($invoice->status !== 'paid')
                <form method="POST" action="{{ route('pay.confirm', $invoice->payment_token) }}">
                    @csrf
                    <button type="submit"
                            class="w-full h-11 rounded-lg theme-btn-primary text-[14px] font-medium transition-colors duration-150">
                        {{ $isId ? 'Konfirmasi pembayaran (simulasi 1-klik)' : 'Confirm payment (1-click demo)' }}
                    </button>
                </form>

                <!-- Dispute / Billing Question Section -->
                <div class="pt-5 border-t" style="border-color: var(--border);">
                    <h2 class="text-[13px] font-semibold" style="color: var(--text-primary);">
                        {{ $isId ? 'Ada pertanyaan atau koreksi tagihan?' : 'Have a billing question?' }}
                    </h2>
                    <p class="mt-1 text-[12px] leading-relaxed" style="color: var(--text-muted);">
                        {{ $isId ? 'Mengirim catatan langsung menjeda pengingat otomatis untuk ditinjau tim kami.' : 'Sending a note immediately pauses automated reminders until reviewed.' }}
                    </p>

                    <form method="POST" action="{{ route('pay.dispute', $invoice->payment_token) }}" class="mt-3 space-y-3">
                        @csrf
                        <textarea name="reason" rows="2" required
                                  placeholder="{{ $isId ? 'Contoh: Mohon konfirmasi rincian biaya item ke-2' : 'Clarify line item #2 before payment' }}"
                                  class="w-full rounded-lg p-3 text-[13px] focus:bg-white focus:outline-none"
                                  style="background-color: var(--bg-subtle); border: 1px solid var(--border); color: var(--text-primary);"></textarea>
                        <button type="submit"
                                class="w-full h-9 rounded-lg bg-white hover:bg-black/[0.03] text-[13px] font-medium transition-colors duration-150"
                                style="border: 1px solid var(--border); color: var(--text-primary);">
                            {{ $isId ? 'Kirim pertanyaan & jeda pengingat' : 'Flag question & pause reminders' }}
                        </button>
                    </form>
                </div>
            @else
                <div class="rounded-lg bg-emerald-50 px-4 py-3 text-[13px] text-emerald-800 text-center">
                    {{ $isId ? 'Tagihan ini telah lunas pada ' : 'Paid on ' }}{{ $invoice->paid_at?->format('Y-m-d H:i') }}
                </div>
            @endif
        </div>

        <div class="text-center">
            <a href="{{ route('dashboard', ['workspace' => $ws->slug]) }}"
               class="text-[12px] hover:underline" style="color: var(--text-muted);">
                ← {{ $isId ? 'Kembali ke dashboard LeadGuard' : 'Back to LeadGuard' }}
            </a>
        </div>
    </div>
</body>
</html>
