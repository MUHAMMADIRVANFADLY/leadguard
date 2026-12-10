<!DOCTYPE html>
<html lang="{{ $workspace->locale === 'id' ? 'id' : 'en' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LeadGuard — {{ $workspace->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }

        :root,
        [data-theme="warm-teal"] {
            --bg-page: #F6F4EE;
            --bg-sidebar: #ECE8DF;
            --bg-card: #FFFFFF;
            --bg-subtle: #F3EFE7;
            --border: rgba(31, 27, 22, 0.09);
            --text-primary: #1F1B16;
            --text-secondary: #5A5247;
            --text-muted: #7C7265;
            --accent: #0F766E;
            --accent-hover: #0D5E58;
            --accent-soft: #E6F4F1;
            --accent-ink: #0F766E;
        }

        [data-theme="sky-cobalt"] {
            --bg-page: #F3F6FA;
            --bg-sidebar: #EBF0F7;
            --bg-card: #FFFFFF;
            --bg-subtle: #F8FAFC;
            --border: rgba(15, 23, 42, 0.09);
            --text-primary: #0F172A;
            --text-secondary: #475569;
            --text-muted: #64748B;
            --accent: #2563EB;
            --accent-hover: #1D4ED8;
            --accent-soft: #EFF6FF;
            --accent-ink: #1D4ED8;
        }

        [data-theme="ivory-sage"] {
            --bg-page: #F8F7F4;
            --bg-sidebar: #EBF1EC;
            --bg-card: #FFFFFF;
            --bg-subtle: #F3F6F3;
            --border: rgba(28, 25, 23, 0.09);
            --text-primary: #1C1917;
            --text-secondary: #57534E;
            --text-muted: #78716C;
            --accent: #15803D;
            --accent-hover: #166534;
            --accent-soft: #DCFCE7;
            --accent-ink: #15803D;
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
        .ease-craft {
            transition-timing-function: cubic-bezier(0.22, 1, 0.36, 1);
        }
        .theme-card {
            background-color: var(--bg-card);
            border: 1px solid var(--border);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        }
        .theme-sidebar {
            background-color: var(--bg-sidebar);
            border-right: 1px solid var(--border);
        }
        .theme-border {
            border-color: var(--border);
        }
        .theme-subtle {
            background-color: var(--bg-subtle);
        }
        .theme-btn-primary {
            background-color: var(--accent);
            color: #FFFFFF;
        }
        .theme-btn-primary:hover {
            background-color: var(--accent-hover);
        }
        .theme-btn-secondary {
            background-color: var(--bg-card);
            border: 1px solid var(--border);
            color: var(--text-primary);
        }
        .theme-btn-secondary:hover {
            background-color: var(--bg-subtle);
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
    $isId = $workspace->locale === 'id';

    $paidTotal = (int) $invoices->where('status', 'paid')->sum('amount');
    $overdueTotal = (int) $invoices->where('status', 'overdue')->sum('amount');
    $disputedTotal = (int) $invoices->where('status', 'disputed')->sum('amount');
    $sentTotal = (int) $invoices->where('status', 'sent')->sum('amount');
    $arTotal = max(1, $paidTotal + $overdueTotal + $disputedTotal + $sentTotal);

    $paidPct = round(($paidTotal / $arTotal) * 100);
    $overduePct = round(($overdueTotal / $arTotal) * 100);
    $disputedPct = round(($disputedTotal / $arTotal) * 100);
    $sentPct = max(0, 100 - $paidPct - $overduePct - $disputedPct);

    $highUrgencyCount = $leads->where('urgency', 'high')->count();
    $actionableInvoices = $invoices->whereIn('status', ['overdue', 'disputed']);
    $firstLeadId = $leads->first()?->id;

    $pageTitles = [
        'overview' => $isId ? 'Ringkasan' : 'Overview',
        'leads' => $isId ? 'Prospek masuk' : 'Leads',
        'invoices' => $isId ? 'Tagihan' : 'Invoices',
        'webhooks' => $isId ? 'Integrasi & API' : 'Integrations',
        'activity' => $isId ? 'Aktivitas' : 'Activity',
    ];

    $formatHumanActivity = function ($log) use ($isId) {
        $desc = (string) $log->description;
        // Strip raw local payment URLs from business-facing summaries
        $cleanDesc = preg_replace('/\s*Payment link:\s*https?:\/\/\S+/i', '', $desc) ?? $desc;

        return match ($log->event) {
            'webhook.delivered' => [
                'label' => $isId ? 'Notifikasi terkirim' : 'Notification sent',
                'tone' => 'emerald',
                'text' => $isId ? 'Pemberitahuan otomatis berhasil diteruskan ke sistem tujuan.' : 'Automated alert delivered to connected destination.',
            ],
            'webhook.failed' => [
                'label' => $isId ? 'Notifikasi tertunda' : 'Delivery delayed',
                'tone' => 'rose',
                'text' => $isId ? 'Pengiriman notifikasi gagal dan menunggu percobaan ulang.' : 'Alert delivery failed and is queued for retry.',
            ],
            'lead.auto_triaged' => [
                'label' => $isId ? 'Prospek ditangani' : 'Lead replied',
                'tone' => 'teal',
                'text' => preg_replace('/\s*in\s+\d+ms\s+via\s+\S+\.?/i', '.', $cleanDesc) ?? $cleanDesc,
            ],
            'lead.webhook_received' => [
                'label' => $isId ? 'Prospek baru masuk' : 'New inquiry',
                'tone' => 'teal',
                'text' => $cleanDesc,
            ],
            'invoice.reminder_sent' => [
                'label' => $isId ? 'Pengingat terkirim' : 'Reminder sent',
                'tone' => 'amber',
                'text' => trim($cleanDesc),
            ],
            'invoice.dispute_paused' => [
                'label' => $isId ? 'Penagihan dijeda' : 'Reminders paused',
                'tone' => 'amber',
                'text' => $cleanDesc,
            ],
            'invoice.resumed' => [
                'label' => $isId ? 'Penagihan aktif lagi' : 'Reminders resumed',
                'tone' => 'slate',
                'text' => $cleanDesc,
            ],
            'invoice.paid' => [
                'label' => $isId ? 'Pembayaran lunas' : 'Payment received',
                'tone' => 'emerald',
                'text' => $cleanDesc,
            ],
            default => [
                'label' => $isId ? 'Pembaruan' : 'Update',
                'tone' => 'slate',
                'text' => $cleanDesc,
            ],
        };
    };
@endphp
<body class="min-h-screen antialiased"
      x-data="{
          activeTab: '{{ $activeTab }}',
          theme: localStorage.getItem('leadguard_theme') || 'sky-cobalt',
          simulatorOpen: false,
          mobileNavOpen: false,
          selectedLeadId: {{ $firstLeadId ? $firstLeadId : 'null' }},
          setTheme(t) {
              this.theme = t;
              localStorage.setItem('leadguard_theme', t);
              document.documentElement.setAttribute('data-theme', t);
          },
          setTab(tab) {
              this.activeTab = tab;
              this.mobileNavOpen = false;
              const url = new URL(window.location.href);
              url.searchParams.set('tab', tab);
              window.history.replaceState({}, '', url);
          }
      }"
      @keydown.escape.window="simulatorOpen = false; mobileNavOpen = false">

    <div class="min-h-screen flex">
        <!-- Mobile Backdrop -->
        <div x-show="mobileNavOpen" x-cloak
             x-transition.opacity.duration.150ms
             @click="mobileNavOpen = false"
             class="fixed inset-0 z-40 bg-black/20 lg:hidden"></div>

        <!-- Left App Sidebar (240px) -->
        <aside :class="mobileNavOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed lg:sticky top-0 left-0 z-50 h-screen w-60 shrink-0 theme-sidebar flex flex-col transition-transform duration-200 ease-craft">

            <!-- Brand Header (56px) -->
            <div class="h-14 px-4 flex items-center justify-between border-b theme-border">
                <a href="{{ route('dashboard', ['workspace' => $workspace->slug]) }}" class="flex items-center gap-2 focus:outline-none">
                    <span class="h-7 w-7 rounded-lg flex items-center justify-center text-white" style="background-color: var(--accent);">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        </svg>
                    </span>
                    <span class="text-[16px] font-semibold tracking-tight" style="color: var(--text-primary);">LeadGuard</span>
                </a>
                <span class="inline-flex items-center gap-1 text-[12px]" style="color: var(--text-muted);">
                    <span class="h-2 w-2 rounded-full bg-[#16a34a]"></span>
                    <span>{{ $isId ? 'Aktif' : 'Active' }}</span>
                </span>
            </div>

            <!-- Workspace Switcher -->
            <div class="px-3 pt-4 pb-2">
                <p class="px-2 mb-2 text-[12px]" style="color: var(--text-muted);">
                    {{ $isId ? 'Bisnis' : 'Workspace' }}
                </p>
                <div class="space-y-1">
                    @foreach ($workspaces as $ws)
                        @php $isCurrent = $ws->id === $workspace->id; @endphp
                        <a href="{{ route('dashboard', ['workspace' => $ws->slug, 'tab' => $activeTab]) }}"
                           class="h-9 px-3 rounded-lg flex items-center justify-between text-[13px] transition-colors duration-150 {{ $isCurrent ? 'bg-white font-semibold shadow-sm' : 'hover:bg-black/[0.04]' }}"
                           style="{{ $isCurrent ? 'color: var(--accent-ink); border: 1px solid var(--border);' : 'color: var(--text-secondary);' }}">
                            <span class="truncate">{{ $ws->currency === 'USD' ? 'Apex Digital' : 'Utama Coating' }}</span>
                            <span class="font-mono text-[11px] ml-2" style="color: var(--text-muted);">{{ $ws->currency }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 px-3 py-4 overflow-y-auto">
                <p class="px-2 mb-2 text-[12px]" style="color: var(--text-muted);">
                    {{ $isId ? 'Menu utama' : 'Menu' }}
                </p>
                <div class="space-y-1">
                    <button type="button" @click="setTab('overview')"
                            :style="activeTab === 'overview' ? 'background-color: var(--accent-soft); color: var(--accent-ink); font-weight: 600;' : 'color: var(--text-secondary);'"
                            class="w-full h-9 px-3 rounded-lg flex items-center justify-between text-[14px] hover:bg-black/[0.04] transition-colors duration-150 focus:outline-none">
                        <span class="flex items-center gap-2">
                            <span class="w-4 flex items-center justify-center">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                            </span>
                            <span>{{ $pageTitles['overview'] }}</span>
                        </span>
                    </button>

                    <button type="button" @click="setTab('leads')"
                            :style="activeTab === 'leads' ? 'background-color: var(--accent-soft); color: var(--accent-ink); font-weight: 600;' : 'color: var(--text-secondary);'"
                            class="w-full h-9 px-3 rounded-lg flex items-center justify-between text-[14px] hover:bg-black/[0.04] transition-colors duration-150 focus:outline-none">
                        <span class="flex items-center gap-2">
                            <span class="w-4 flex items-center justify-center">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>
                            </span>
                            <span>{{ $pageTitles['leads'] }}</span>
                        </span>
                        <span class="font-mono text-[12px] tabular-nums" style="color: var(--text-muted);">{{ $leads->count() }}</span>
                    </button>

                    <button type="button" @click="setTab('invoices')"
                            :style="activeTab === 'invoices' ? 'background-color: var(--accent-soft); color: var(--accent-ink); font-weight: 600;' : 'color: var(--text-secondary);'"
                            class="w-full h-9 px-3 rounded-lg flex items-center justify-between text-[14px] hover:bg-black/[0.04] transition-colors duration-150 focus:outline-none">
                        <span class="flex items-center gap-2">
                            <span class="w-4 flex items-center justify-center">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8"/><path d="M8 11h8"/><path d="M8 15h5"/></svg>
                            </span>
                            <span>{{ $pageTitles['invoices'] }}</span>
                        </span>
                        <span class="font-mono text-[12px] tabular-nums" style="color: var(--text-muted);">{{ $invoices->count() }}</span>
                    </button>

                    <button type="button" @click="setTab('activity')"
                            :style="activeTab === 'activity' ? 'background-color: var(--accent-soft); color: var(--accent-ink); font-weight: 600;' : 'color: var(--text-secondary);'"
                            class="w-full h-9 px-3 rounded-lg flex items-center justify-between text-[14px] hover:bg-black/[0.04] transition-colors duration-150 focus:outline-none">
                        <span class="flex items-center gap-2">
                            <span class="w-4 flex items-center justify-center">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/></svg>
                            </span>
                            <span>{{ $pageTitles['activity'] }}</span>
                        </span>
                    </button>
                </div>

                <p class="px-2 mt-6 mb-2 text-[12px]" style="color: var(--text-muted);">
                    {{ $isId ? 'Pengaturan & simulasi' : 'Tools & setup' }}
                </p>
                <div class="space-y-1">
                    <button type="button" @click="simulatorOpen = true; mobileNavOpen = false"
                            style="color: var(--text-secondary);"
                            class="w-full h-9 px-3 rounded-lg flex items-center gap-2 text-[14px] hover:bg-black/[0.04] transition-colors duration-150 focus:outline-none">
                        <span class="w-4 flex items-center justify-center">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                        </span>
                        <span>{{ $isId ? 'Coba prospek baru' : 'Test new lead' }}</span>
                    </button>

                    <button type="button" @click="setTab('webhooks')"
                            :style="activeTab === 'webhooks' ? 'background-color: var(--accent-soft); color: var(--accent-ink); font-weight: 600;' : 'color: var(--text-secondary);'"
                            class="w-full h-9 px-3 rounded-lg flex items-center justify-between text-[14px] hover:bg-black/[0.04] transition-colors duration-150 focus:outline-none">
                        <span class="flex items-center gap-2">
                            <span class="w-4 flex items-center justify-center">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>
                            </span>
                            <span>{{ $pageTitles['webhooks'] }}</span>
                        </span>
                        @if ($failedWebhooks > 0)
                            <span class="h-2 w-2 rounded-full bg-[#dc2626]"></span>
                        @endif
                    </button>
                </div>
            </nav>

            <!-- Sidebar Footer -->
            <div class="p-3 border-t theme-border">
                <form method="POST" action="{{ route('demo.reset') }}">
                    @csrf
                    <button type="submit"
                            style="color: var(--text-secondary);"
                            class="w-full h-9 px-3 rounded-lg flex items-center gap-2 text-[13px] hover:bg-black/[0.04] transition-colors duration-150">
                        <span class="w-4 flex items-center justify-center">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                        </span>
                        <span>{{ $isId ? 'Reset data contoh' : 'Reset sample data' }}</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Workspace Content -->
        <div class="flex-1 min-w-0 flex flex-col">
            <!-- Quiet Top Bar (56px) -->
            <header class="h-14 px-4 sm:px-8 border-b theme-border sticky top-0 z-30 flex items-center justify-between gap-4" style="background-color: var(--bg-page);">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" @click="mobileNavOpen = true"
                            aria-label="Open menu"
                            class="lg:hidden h-9 w-9 rounded-lg theme-btn-secondary flex items-center justify-center">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div class="flex items-center gap-2 text-[14px] min-w-0">
                        <span class="font-semibold truncate" style="color: var(--text-primary);">{{ $workspace->name }}</span>
                        <span class="hidden sm:inline" style="color: var(--text-muted);">/</span>
                        <span class="hidden sm:inline whitespace-nowrap" style="color: var(--text-secondary);" x-text="{
                            overview: '{{ $pageTitles['overview'] }}',
                            leads: '{{ $pageTitles['leads'] }}',
                            invoices: '{{ $pageTitles['invoices'] }}',
                            webhooks: '{{ $pageTitles['webhooks'] }}',
                            activity: '{{ $pageTitles['activity'] }}'
                        }[activeTab]">{{ $pageTitles[$activeTab] }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <!-- 3 Split-Circle Theme Swatches (No Text, Visual Comparison) -->
                    <div class="flex items-center gap-2 pr-2 border-r theme-border">
                        <button type="button"
                                @click="setTheme('warm-teal')"
                                title="Warm Daylight & Pine Teal"
                                aria-label="Warm Daylight and Pine Teal theme"
                                :class="theme === 'warm-teal' ? 'ring-2 ring-offset-2 ring-[#0F766E]' : 'opacity-80 hover:opacity-100'"
                                class="h-5 w-5 rounded-full border border-black/15 transition-opacity duration-150 focus:outline-none"
                                style="background: linear-gradient(135deg, #F6F4EE 50%, #0F766E 50%);"></button>

                        <button type="button"
                                @click="setTheme('sky-cobalt')"
                                title="Soft Sky & Cobalt Blue"
                                aria-label="Soft Sky and Cobalt Blue theme"
                                :class="theme === 'sky-cobalt' ? 'ring-2 ring-offset-2 ring-[#2563EB]' : 'opacity-80 hover:opacity-100'"
                                class="h-5 w-5 rounded-full border border-black/15 transition-opacity duration-150 focus:outline-none"
                                style="background: linear-gradient(135deg, #EBF0F7 50%, #2563EB 50%);"></button>

                        <button type="button"
                                @click="setTheme('ivory-sage')"
                                title="Soft Ivory & Forest Sage"
                                aria-label="Soft Ivory and Forest Sage theme"
                                :class="theme === 'ivory-sage' ? 'ring-2 ring-offset-2 ring-[#15803D]' : 'opacity-80 hover:opacity-100'"
                                class="h-5 w-5 rounded-full border border-black/15 transition-opacity duration-150 focus:outline-none"
                                style="background: linear-gradient(135deg, #EDF2EE 50%, #15803D 50%);"></button>
                    </div>

                    <form method="POST" action="{{ route('demo.chaser.run') }}" class="hidden sm:block">
                        @csrf
                        <input type="hidden" name="workspace_slug" value="{{ $workspace->slug }}">
                        <input type="hidden" name="tab" :value="activeTab">
                        <button type="submit"
                                class="h-9 px-4 rounded-lg theme-btn-secondary text-[13px] font-medium transition-colors duration-150">
                            {{ $isId ? 'Kirim pengingat' : 'Send reminders' }}
                        </button>
                    </form>

                    <button type="button" @click="simulatorOpen = true"
                            class="h-9 px-4 rounded-lg theme-btn-primary text-[13px] font-medium transition-colors duration-150 flex items-center gap-2">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                        <span>{{ $isId ? 'Prospek baru' : 'New lead' }}</span>
                    </button>
                </div>
            </header>

            <main class="flex-1 px-4 sm:px-8 py-6 lg:py-8 max-w-[1240px] w-full space-y-6">

                <!-- Status Flash / Errors -->
                @if (session('status'))
                    <div class="rounded-xl theme-card px-4 py-3 text-[13px] flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-[#16a34a] shrink-0"></span>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="rounded-xl bg-white border border-[#dc2626]/25 px-4 py-3 text-[13px] text-[#dc2626]">
                        <ul class="space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- ==================== TAB: OVERVIEW ==================== -->
                <section x-show="activeTab === 'overview'" class="space-y-6">
                    <div>
                        <h1 class="text-[28px] leading-[1.15] font-semibold tracking-[-0.015em]" style="color: var(--text-primary);">
                            {{ $isId ? 'Ringkasan bisnis hari ini' : 'Today’s overview' }}
                        </h1>
                        <p class="mt-1 text-[14px]" style="color: var(--text-secondary);">
                            {{ $isId
                                ? 'Pantau kecepatan respon calon pelanggan dan status penagihan tanpa mengganggu klien yang sedang bertanya.'
                                : 'Track instant lead replies and keep invoice follow-ups moving without bothering clients who have open questions.' }}
                        </p>
                    </div>

                    <!-- Unified Summary Ledger Strip (Replaces generic 4-card AI grid) -->
                    <div class="rounded-xl theme-card overflow-hidden grid grid-cols-1 md:grid-cols-3 divide-y md:divide-y-0 md:divide-x divide-black/[0.08]">
                        <div class="p-6">
                            <p class="text-[13px]" style="color: var(--text-secondary);">
                                {{ $isId ? 'Kecepatan respon awal' : 'Initial reply speed' }}
                            </p>
                            <div class="mt-2 flex items-baseline gap-2">
                                <span class="text-[28px] leading-none font-semibold tabular-nums" style="color: var(--text-primary);">
                                    {{ $isId ? 'Instan' : 'Instant' }}
                                </span>
                                <span class="text-[13px] font-medium px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700">
                                    {{ $isId ? '< 1 detik' : '< 1 sec' }}
                                </span>
                            </div>
                            <p class="mt-2 text-[13px]" style="color: var(--text-muted);">
                                {{ $isId ? 'Balasan otomatis siap dikirim saat pesan masuk' : 'Auto-drafted the moment an inquiry arrives' }}
                            </p>
                        </div>

                        <div class="p-6">
                            <p class="text-[13px]" style="color: var(--text-secondary);">
                                {{ $isId ? 'Potensi nilai prospek' : 'Active lead pipeline' }}
                            </p>
                            <div class="mt-2 flex items-baseline gap-2">
                                <span class="text-[28px] leading-none font-semibold font-mono tabular-nums" style="color: var(--text-primary);">
                                    {{ $workspace->formatMoney($pipelineValue) }}
                                </span>
                            </div>
                            <p class="mt-2 text-[13px]" style="color: var(--text-muted);">
                                {{ $leads->count() }} {{ $isId ? 'calon pelanggan' : 'active leads' }} · {{ $highUrgencyCount }} {{ $isId ? 'butuh respon cepat' : 'high priority' }}
                            </p>
                        </div>

                        <div class="p-6">
                            <p class="text-[13px]" style="color: var(--text-secondary);">
                                {{ $isId ? 'Pembayaran diterima' : 'Collected revenue' }}
                            </p>
                            <div class="mt-2 flex items-baseline gap-2">
                                <span class="text-[28px] leading-none font-semibold font-mono tabular-nums" style="color: var(--accent-ink);">
                                    {{ $workspace->formatMoney($paidRevenue) }}
                                </span>
                            </div>
                            <p class="mt-2 text-[13px]" style="color: var(--text-muted);">
                                {{ $workspace->formatMoney($atRiskAr) }} {{ $isId ? 'masih menunggu pelunasan' : 'awaiting settlement' }}
                            </p>
                        </div>
                    </div>

                    <!-- Main Asymmetric Body: Action Queue (7 cols) + Receivables & Updates (5 cols) -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                        <!-- Left: Invoice Guard & Actionable Queue -->
                        <div class="lg:col-span-7 rounded-xl theme-card overflow-hidden">
                            <div class="px-6 py-4 border-b theme-border flex items-center justify-between gap-4">
                                <div>
                                    <h2 class="text-[15px] font-semibold" style="color: var(--text-primary);">
                                        {{ $isId ? 'Tagihan yang perlu perhatian' : 'Invoices & follow-up status' }}
                                    </h2>
                                    <p class="mt-1 text-[13px]" style="color: var(--text-muted);">
                                        {{ $isId ? 'Pengingat otomatis berhenti seketika jika klien mengirim pertanyaan.' : 'Reminders pause immediately whenever a client flags a question.' }}
                                    </p>
                                </div>
                                <button type="button" @click="setTab('invoices')"
                                        class="text-[13px] font-medium shrink-0 whitespace-nowrap hover:underline"
                                        style="color: var(--accent-ink);">
                                    {{ $isId ? 'Semua tagihan' : 'View all' }} →
                                </button>
                            </div>

                            <div class="divide-y divide-black/[0.06]">
                                @foreach ($invoices as $invoice)
                                    @php
                                        $pillStyle = match($invoice->status) {
                                            'paid' => 'bg-emerald-50 text-emerald-800',
                                            'overdue' => 'bg-rose-50 text-rose-800',
                                            'disputed' => 'bg-amber-50 text-amber-800',
                                            default => 'bg-slate-100 text-slate-700',
                                        };
                                        $statusLabel = match($invoice->status) {
                                            'paid' => $isId ? 'Lunas' : 'Paid',
                                            'overdue' => $isId ? 'Terlambat' : 'Overdue',
                                            'disputed' => $isId ? 'Ditinjau' : 'Paused',
                                            default => $isId ? 'Terkirim' : 'Sent',
                                        };
                                    @endphp
                                    <div class="p-5 flex flex-wrap items-center justify-between gap-4 hover:bg-black/[0.015] transition-colors duration-150">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-mono text-[13px] font-medium" style="color: var(--text-primary);">{{ $invoice->invoice_number }}</span>
                                                <span class="px-2 py-0.5 rounded-md text-[12px] font-medium {{ $pillStyle }}">
                                                    {{ $statusLabel }}
                                                </span>
                                                <a href="{{ route('pay.show', $invoice->payment_token) }}" target="_blank"
                                                   class="text-[12px] hover:underline whitespace-nowrap" style="color: var(--accent-ink);">
                                                    {{ $isId ? 'Halaman bayar klien' : 'Client pay page' }} ↗
                                                </a>
                                            </div>
                                            <p class="mt-1 text-[13px] truncate" style="color: var(--text-secondary);">{{ $invoice->title }}</p>
                                            @if ($invoice->pause_reason)
                                                <p class="mt-2 text-[12px] text-amber-800 bg-amber-50 rounded-md px-3 py-1.5 inline-block">
                                                    {{ $isId ? 'Catatan klien: ' : 'Client note: ' }}{{ $invoice->pause_reason }}
                                                </p>
                                            @endif
                                        </div>

                                        <div class="flex items-center gap-3 shrink-0">
                                            <div class="text-right">
                                                <p class="font-mono text-[14px] font-medium tabular-nums" style="color: var(--text-primary);">
                                                    {{ $workspace->formatMoney($invoice->amount) }}
                                                </p>
                                                <p class="text-[12px] tabular-nums" style="color: var(--text-muted);">
                                                    {{ $invoice->reminder_count }}x {{ $isId ? 'diingatkan' : 'reminded' }}
                                                </p>
                                            </div>

                                            @if ($invoice->status !== 'paid')
                                                <div class="flex items-center gap-2">
                                                    <form method="POST" action="{{ route('demo.invoices.toggle-dispute', $invoice) }}">
                                                        @csrf
                                                        <input type="hidden" name="tab" value="overview">
                                                        <button type="submit"
                                                                class="h-8 px-3 rounded-lg theme-btn-secondary text-[12px] font-medium transition-colors duration-150">
                                                            {{ $invoice->reminder_paused ? ($isId ? 'Aktifkan' : 'Resume') : ($isId ? 'Jeda' : 'Pause') }}
                                                        </button>
                                                    </form>
                                                    <form method="POST" action="{{ route('demo.invoices.mark-paid', $invoice) }}">
                                                        @csrf
                                                        <input type="hidden" name="tab" value="overview">
                                                        <button type="submit"
                                                                class="h-8 px-3 rounded-lg theme-btn-primary text-[12px] font-medium transition-colors duration-150">
                                                            {{ $isId ? 'Lunas' : 'Mark paid' }}
                                                        </button>
                                                    </form>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Right Column: Receivables Share + Plain-Language Activity -->
                        <div class="lg:col-span-5 space-y-6">
                            <!-- Receivables Health Visual (Bright Moment) -->
                            <div class="rounded-xl theme-card p-6">
                                <div class="flex items-center justify-between gap-4">
                                    <h2 class="text-[15px] font-semibold" style="color: var(--text-primary);">
                                        {{ $isId ? 'Kesehatan tagihan' : 'Receivables health' }}
                                    </h2>
                                    <button type="button" @click="setTab('invoices')"
                                            class="text-[13px] font-medium shrink-0 whitespace-nowrap hover:underline"
                                            style="color: var(--accent-ink);">
                                        {{ $isId ? 'Kelola semua' : 'Manage' }} →
                                    </button>
                                </div>

                                <!-- Segmented Share Bar (Matches legend order: Paid -> Overdue -> Disputed -> Sent) -->
                                <div class="mt-4 h-4 w-full rounded-md theme-subtle overflow-hidden flex gap-1">
                                    @if ($paidPct > 0)
                                        <div style="width: {{ $paidPct }}%; background-color: var(--accent);" class="h-full"></div>
                                    @endif
                                    @if ($overduePct > 0)
                                        <div style="width: {{ $overduePct }}%" class="h-full bg-[#e11d48]"></div>
                                    @endif
                                    @if ($disputedPct > 0)
                                        <div style="width: {{ $disputedPct }}%" class="h-full bg-[#d97706]"></div>
                                    @endif
                                    @if ($sentPct > 0)
                                        <div style="width: {{ $sentPct }}%" class="h-full bg-[#94a3b8]"></div>
                                    @endif
                                </div>

                                <div class="mt-4 divide-y divide-black/[0.06]">
                                    <div class="py-3 flex items-center justify-between text-[13px]">
                                        <span class="flex items-center gap-2" style="color: var(--text-primary);">
                                            <span class="h-2.5 w-2.5 rounded-sm" style="background-color: var(--accent);"></span>
                                            <span>{{ $isId ? 'Sudah dibayar' : 'Paid' }}</span>
                                        </span>
                                        <span class="font-mono tabular-nums" style="color: var(--text-primary);">
                                            {{ $workspace->formatMoney($paidTotal) }}
                                            <span class="ml-2" style="color: var(--text-muted);">{{ $paidPct }}%</span>
                                        </span>
                                    </div>
                                    <div class="py-3 flex items-center justify-between text-[13px]">
                                        <span class="flex items-center gap-2" style="color: var(--text-primary);">
                                            <span class="h-2.5 w-2.5 rounded-sm bg-[#e11d48]"></span>
                                            <span>{{ $isId ? 'Lewat jatuh tempo' : 'Overdue' }}</span>
                                        </span>
                                        <span class="font-mono tabular-nums" style="color: var(--text-primary);">
                                            {{ $workspace->formatMoney($overdueTotal) }}
                                            <span class="ml-2" style="color: var(--text-muted);">{{ $overduePct }}%</span>
                                        </span>
                                    </div>
                                    <div class="py-3 flex items-center justify-between text-[13px]">
                                        <span class="flex items-center gap-2" style="color: var(--text-primary);">
                                            <span class="h-2.5 w-2.5 rounded-sm bg-[#d97706]"></span>
                                            <span>{{ $isId ? 'Dijeda (ada pertanyaan)' : 'Paused for question' }}</span>
                                        </span>
                                        <span class="font-mono tabular-nums" style="color: var(--text-primary);">
                                            {{ $workspace->formatMoney($disputedTotal) }}
                                            <span class="ml-2" style="color: var(--text-muted);">{{ $disputedPct }}%</span>
                                        </span>
                                    </div>
                                    <div class="py-3 flex items-center justify-between text-[13px]">
                                        <span class="flex items-center gap-2" style="color: var(--text-primary);">
                                            <span class="h-2.5 w-2.5 rounded-sm bg-[#94a3b8]"></span>
                                            <span>{{ $isId ? 'Menunggu jatuh tempo' : 'Upcoming' }}</span>
                                        </span>
                                        <span class="font-mono tabular-nums" style="color: var(--text-primary);">
                                            {{ $workspace->formatMoney($sentTotal) }}
                                            <span class="ml-2" style="color: var(--text-muted);">{{ $sentPct }}%</span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Human-Readable Recent Updates -->
                            <div class="rounded-xl theme-card p-6">
                                <div class="flex items-center justify-between gap-4 mb-4">
                                    <h2 class="text-[15px] font-semibold" style="color: var(--text-primary);">
                                        {{ $isId ? 'Kabar terbaru' : 'Recent updates' }}
                                    </h2>
                                    <button type="button" @click="setTab('activity')"
                                            class="text-[13px] font-medium shrink-0 whitespace-nowrap hover:underline"
                                            style="color: var(--accent-ink);">
                                        {{ $isId ? 'Lihat semua' : 'Full history' }} →
                                    </button>
                                </div>

                                <div class="divide-y divide-black/[0.06]">
                                    @forelse ($activities->take(4) as $log)
                                        @php $item = $formatHumanActivity($log); @endphp
                                        <div class="py-3 first:pt-0 last:pb-0">
                                            <div class="flex items-center justify-between gap-2 text-[12px]">
                                                <span class="font-medium" style="color: var(--accent-ink);">{{ $item['label'] }}</span>
                                                <span class="shrink-0" style="color: var(--text-muted);">{{ $log->created_at->diffForHumans() }}</span>
                                            </div>
                                            <p class="mt-1 text-[13px] leading-snug [overflow-wrap:anywhere]" style="color: var(--text-secondary);">
                                                {{ \Illuminate\Support\Str::limit($item['text'], 115) }}
                                            </p>
                                        </div>
                                    @empty
                                        <p class="text-[13px]" style="color: var(--text-muted);">{{ $isId ? 'Belum ada aktivitas.' : 'No updates yet.' }}</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ==================== TAB: LEADS & TRIAGE ==================== -->
                <section x-show="activeTab === 'leads'" x-cloak class="space-y-6">
                    <div>
                        <h1 class="text-[28px] leading-[1.15] font-semibold tracking-[-0.015em]" style="color: var(--text-primary);">
                            {{ $pageTitles['leads'] }}
                        </h1>
                        <p class="mt-1 text-[14px]" style="color: var(--text-secondary);">
                            {{ $isId ? 'Pilih calon pelanggan untuk membaca kebutuhan, draf balasan cepat, dan membuat invoice.' : 'Select an inquiry to review priority, ready-to-send reply draft, and invoice creation.' }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                        <!-- Lead List (5 cols) -->
                        <div class="lg:col-span-5 rounded-xl theme-card divide-y divide-black/[0.06] overflow-hidden">
                            @forelse ($leads as $lead)
                                @php
                                    $urgencyBadge = match($lead->urgency) {
                                        'high' => ['bg-rose-50 text-rose-800', $isId ? 'Cepat' : 'Urgent'],
                                        'low' => ['bg-slate-100 text-slate-700', $isId ? 'Santai' : 'Low'],
                                        default => ['bg-amber-50 text-amber-800', $isId ? 'Normal' : 'Normal'],
                                    };
                                @endphp
                                <button type="button" @click="selectedLeadId = {{ $lead->id }}"
                                        :style="selectedLeadId === {{ $lead->id }} ? 'background-color: var(--accent-soft);' : ''"
                                        class="w-full text-left p-4 hover:bg-black/[0.02] transition-colors duration-150 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="font-semibold text-[14px] truncate" style="color: var(--text-primary);">{{ $lead->name }}</span>
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-medium {{ $urgencyBadge[0] }}">
                                                {{ $urgencyBadge[1] }}
                                            </span>
                                        </div>
                                        <p class="mt-1 text-[13px] truncate" style="color: var(--text-secondary);">
                                            {{ $lead->company ? $lead->company.' · ' : '' }}{{ $lead->service_type }}
                                        </p>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <p class="font-mono text-[13px] tabular-nums font-medium" style="color: var(--text-primary);">
                                            {{ $workspace->formatMoney($lead->estimated_value) }}
                                        </p>
                                        <p class="mt-1 text-[11px] capitalize" style="color: var(--text-muted);">
                                            {{ $lead->status }}
                                        </p>
                                    </div>
                                </button>
                            @empty
                                <div class="p-6 text-[13px]" style="color: var(--text-muted);">{{ $isId ? 'Belum ada prospek.' : 'No leads yet.' }}</div>
                            @endforelse
                        </div>

                        <!-- Selected Lead Detail & Auto-Reply Moment (7 cols) -->
                        <div class="lg:col-span-7">
                            @foreach ($leads as $lead)
                                <div x-show="selectedLeadId === {{ $lead->id }}" x-cloak
                                     class="rounded-xl theme-card p-6 space-y-5">
                                    <div class="flex flex-wrap items-start justify-between gap-4 pb-4 border-b theme-border">
                                        <div>
                                            <h2 class="text-[18px] font-semibold" style="color: var(--text-primary);">{{ $lead->name }}</h2>
                                            <p class="mt-1 text-[13px]" style="color: var(--text-secondary);">
                                                {{ $lead->company ? $lead->company.' · ' : '' }}{{ $lead->service_type }}
                                            </p>
                                        </div>
                                        <div class="text-right">
                                            <p class="font-mono text-[18px] font-semibold tabular-nums" style="color: var(--text-primary);">
                                                {{ $workspace->formatMoney($lead->estimated_value) }}
                                            </p>
                                            <p class="mt-1 text-[12px]" style="color: var(--text-muted);">
                                                {{ $isId ? 'Balasan disiapkan otomatis' : 'Auto-drafted instantaneously' }}
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Inbound Message -->
                                    <div>
                                        <p class="text-[12px] font-medium mb-2" style="color: var(--text-muted);">
                                            {{ $isId ? 'Pesan calon pelanggan' : 'Customer message' }}
                                        </p>
                                        <p class="text-[14px] leading-relaxed" style="color: var(--text-primary);">{{ $lead->message }}</p>
                                    </div>

                                    @if ($lead->ai_summary)
                                        <div class="rounded-lg theme-subtle px-4 py-3">
                                            <p class="text-[12px] font-medium mb-1" style="color: var(--text-muted);">
                                                {{ $isId ? 'Ringkasan singkat' : 'Quick summary' }}
                                            </p>
                                            <p class="text-[13px]" style="color: var(--text-secondary);">{{ $lead->ai_summary }}</p>
                                        </div>
                                    @endif

                                    <!-- Clean Auto-Reply Preview Card -->
                                    @if ($lead->suggested_reply)
                                        <div class="rounded-xl p-4 space-y-2 border theme-border" style="background-color: var(--accent-soft);"
                                             x-data="{ copied: false }">
                                            <div class="flex items-center justify-between">
                                                <span class="text-[12px] font-semibold" style="color: var(--accent-ink);">
                                                    {{ $isId ? 'Draf balasan siap kirim' : 'Ready-to-send reply draft' }}
                                                </span>
                                                <button type="button"
                                                        @click="navigator.clipboard.writeText($refs.replyText.innerText); copied = true; setTimeout(() => copied = false, 1500)"
                                                        class="h-7 px-3 rounded-md theme-btn-secondary text-[12px] font-medium transition-colors duration-150">
                                                    <span x-text="copied ? '{{ $isId ? 'Tersalin' : 'Copied' }}' : '{{ $isId ? 'Salin teks' : 'Copy reply' }}'"></span>
                                                </button>
                                            </div>
                                            <p x-ref="replyText" class="text-[13px] leading-relaxed [overflow-wrap:anywhere]" style="color: var(--text-primary);">{{ $lead->suggested_reply }}</p>
                                        </div>
                                    @endif

                                    <!-- Convert to Invoice -->
                                    <div class="pt-4 border-t theme-border flex flex-wrap items-center justify-between gap-3">
                                        <span class="text-[13px]" style="color: var(--text-secondary);">
                                            {{ $isId ? 'Buat invoice untuk pelanggan ini' : 'Create an invoice for this client' }}
                                        </span>
                                        <form method="POST" action="{{ route('demo.leads.invoice', $lead) }}" class="flex items-center gap-2">
                                            @csrf
                                            <input type="hidden" name="tab" value="invoices">
                                            <select name="due_in_days"
                                                    class="h-9 rounded-lg theme-subtle border theme-border px-3 text-[13px] focus:outline-none"
                                                    style="color: var(--text-primary);">
                                                <option value="-3">{{ $isId ? 'Jatuh tempo -3 hari (Simulasi telat)' : 'Due -3d (Test overdue)' }}</option>
                                                <option value="2">{{ $isId ? 'Jatuh tempo +2 hari' : 'Due +2 days' }}</option>
                                                <option value="7">{{ $isId ? 'Jatuh tempo +7 hari' : 'Due +7 days' }}</option>
                                            </select>
                                            <button type="submit"
                                                    class="h-9 px-4 rounded-lg theme-btn-primary text-[13px] font-medium transition-colors duration-150">
                                                {{ $isId ? 'Buat invoice' : 'Create invoice' }}
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

                <!-- ==================== TAB: INVOICES & DISPUTE GUARD ==================== -->
                <section x-show="activeTab === 'invoices'" x-cloak class="space-y-6">
                    <div>
                        <h1 class="text-[28px] leading-[1.15] font-semibold tracking-[-0.015em]" style="color: var(--text-primary);">
                            {{ $pageTitles['invoices'] }}
                        </h1>
                        <p class="mt-1 text-[14px]" style="color: var(--text-secondary);">
                            {{ $isId ? 'Pengingat tagihan dikirim otomatis saat mendekati jatuh tempo, dan berhenti jika klien bertanya.' : 'Reminders go out automatically near due dates and pause immediately when a client asks a question.' }}
                        </p>
                    </div>

                    <div class="rounded-xl theme-card overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-[13px]">
                                <thead class="theme-subtle border-b theme-border" style="color: var(--text-muted);">
                                    <tr>
                                        <th class="py-3 pl-6 pr-4 font-medium">Invoice</th>
                                        <th class="py-3 px-4 font-medium">{{ $isId ? 'Jatuh tempo' : 'Due date' }}</th>
                                        <th class="py-3 px-4 font-medium">{{ $isId ? 'Nominal' : 'Amount' }}</th>
                                        <th class="py-3 px-4 font-medium">Status</th>
                                        <th class="py-3 px-4 font-medium">{{ $isId ? 'Pengingat' : 'Reminders' }}</th>
                                        <th class="py-3 pl-4 pr-6 font-medium text-right">{{ $isId ? 'Tindakan' : 'Actions' }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-black/[0.06]">
                                    @foreach ($invoices as $invoice)
                                        @php
                                            $pillStyle = match($invoice->status) {
                                                'paid' => 'bg-emerald-50 text-emerald-800',
                                                'overdue' => 'bg-rose-50 text-rose-800',
                                                'disputed' => 'bg-amber-50 text-amber-800',
                                                default => 'bg-slate-100 text-slate-700',
                                            };
                                            $statusLabel = match($invoice->status) {
                                                'paid' => $isId ? 'Lunas' : 'Paid',
                                                'overdue' => $isId ? 'Terlambat' : 'Overdue',
                                                'disputed' => $isId ? 'Dijeda klien' : 'Paused',
                                                default => $isId ? 'Terkirim' : 'Sent',
                                            };
                                        @endphp
                                        <tr class="align-top hover:bg-black/[0.015] transition-colors duration-150">
                                            <td class="py-4 pl-6 pr-4">
                                                <div class="flex items-center gap-2">
                                                    <span class="font-mono font-medium" style="color: var(--text-primary);">{{ $invoice->invoice_number }}</span>
                                                    <a href="{{ route('pay.show', $invoice->payment_token) }}" target="_blank"
                                                       class="text-[12px] hover:underline whitespace-nowrap" style="color: var(--accent-ink);">
                                                        {{ $isId ? 'Halaman bayar klien' : 'Client pay page' }} ↗
                                                    </a>
                                                </div>
                                                <p class="mt-1" style="color: var(--text-secondary);">{{ $invoice->title }}</p>
                                                @if ($invoice->pause_reason)
                                                    <p class="mt-2 text-[12px] text-amber-800 bg-amber-50 rounded-md px-3 py-2 inline-block">
                                                        {{ $isId ? 'Pertanyaan klien: ' : 'Client question: ' }}{{ $invoice->pause_reason }}
                                                    </p>
                                                @endif
                                            </td>
                                            <td class="py-4 px-4 font-mono tabular-nums whitespace-nowrap" style="color: var(--text-secondary);">
                                                {{ $invoice->due_date->format('Y-m-d') }}
                                            </td>
                                            <td class="py-4 px-4 font-mono tabular-nums font-medium whitespace-nowrap" style="color: var(--text-primary);">
                                                {{ $workspace->formatMoney($invoice->amount) }}
                                            </td>
                                            <td class="py-4 px-4 whitespace-nowrap">
                                                <span class="px-2 py-0.5 rounded-md text-[12px] font-medium {{ $pillStyle }}">
                                                    {{ $statusLabel }}
                                                </span>
                                            </td>
                                            <td class="py-4 px-4 font-mono tabular-nums whitespace-nowrap" style="color: var(--text-secondary);">
                                                {{ $invoice->reminder_count }}x
                                            </td>
                                            <td class="py-4 pl-4 pr-6 text-right whitespace-nowrap">
                                                @if ($invoice->status !== 'paid')
                                                    <div class="inline-flex items-center gap-2">
                                                        <form method="POST" action="{{ route('demo.invoices.toggle-dispute', $invoice) }}" class="inline">
                                                            @csrf
                                                            <input type="hidden" name="tab" value="invoices">
                                                            <button type="submit"
                                                                    class="h-8 px-3 rounded-lg theme-btn-secondary text-[12px] font-medium transition-colors duration-150">
                                                                {{ $invoice->reminder_paused ? ($isId ? 'Aktifkan lagi' : 'Resume') : ($isId ? 'Jeda pengingat' : 'Pause') }}
                                                            </button>
                                                        </form>
                                                        <form method="POST" action="{{ route('demo.invoices.mark-paid', $invoice) }}" class="inline">
                                                            @csrf
                                                            <input type="hidden" name="tab" value="invoices">
                                                            <button type="submit"
                                                                    class="h-8 px-3 rounded-lg theme-btn-primary text-[12px] font-medium transition-colors duration-150">
                                                                {{ $isId ? 'Tandai lunas' : 'Mark paid' }}
                                                            </button>
                                                        </form>
                                                    </div>
                                                @else
                                                    <span class="text-[12px]" style="color: var(--text-muted);">{{ $isId ? 'Selesai' : 'Settled' }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- ==================== TAB: ACTIVITY (PLAIN LANGUAGE) ==================== -->
                <section x-show="activeTab === 'activity'" x-cloak class="space-y-6">
                    <div>
                        <h1 class="text-[28px] leading-[1.15] font-semibold tracking-[-0.015em]" style="color: var(--text-primary);">
                            {{ $pageTitles['activity'] }}
                        </h1>
                        <p class="mt-1 text-[14px]" style="color: var(--text-secondary);">
                            {{ $isId ? 'Catatan kronologis setiap balasan prospek, pengingat tagihan, dan pembayaran.' : 'Timeline of every lead reply, invoice reminder, dispute pause, and payment.' }}
                        </p>
                    </div>

                    <div class="rounded-xl theme-card divide-y divide-black/[0.06]">
                        @forelse ($activities as $log)
                            @php $item = $formatHumanActivity($log); @endphp
                            <div class="px-6 py-4 flex flex-col sm:flex-row sm:items-start justify-between gap-2 sm:gap-6">
                                <div class="min-w-0 flex-1">
                                    <span class="text-[12px] font-semibold" style="color: var(--accent-ink);">{{ $item['label'] }}</span>
                                    <p class="mt-1 text-[13px] leading-relaxed [overflow-wrap:anywhere]" style="color: var(--text-primary);">{{ $item['text'] }}</p>
                                </div>
                                <span class="text-[12px] shrink-0" style="color: var(--text-muted);">{{ $log->created_at->diffForHumans() }}</span>
                            </div>
                        @empty
                            <p class="p-6 text-[13px]" style="color: var(--text-muted);">{{ $isId ? 'Belum ada aktivitas.' : 'No activity recorded yet.' }}</p>
                        @endforelse
                    </div>
                </section>

                <!-- ==================== TAB: INTEGRATIONS & API (DEVELOPER AREA) ==================== -->
                <section x-show="activeTab === 'webhooks'" x-cloak class="space-y-6">
                    <div>
                        <h1 class="text-[28px] leading-[1.15] font-semibold tracking-[-0.015em]" style="color: var(--text-primary);">
                            {{ $pageTitles['webhooks'] }}
                        </h1>
                        <p class="mt-1 text-[14px]" style="color: var(--text-secondary);">
                            {{ $isId ? 'Area teknis untuk menyambungkan WhatsApp/CRM, memantau webhook delivery, dan mengetes replay saat endpoint gagal.' : 'Developer setup for webhook endpoints, retry logs, HMAC signatures, and delivery replay.' }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                        <!-- Delivery Queue (7 cols) -->
                        <div class="lg:col-span-7 rounded-xl theme-card overflow-hidden">
                            <div class="px-6 py-4 border-b theme-border flex items-center justify-between">
                                <h2 class="text-[15px] font-semibold" style="color: var(--text-primary);">
                                    Webhook delivery log
                                </h2>
                                <span class="font-mono text-[12px] tabular-nums" style="color: var(--text-muted);">{{ $webhooks->count() }} events</span>
                            </div>
                            <div class="divide-y divide-black/[0.06]">
                                @forelse ($webhooks as $wh)
                                    <div class="p-5 flex flex-wrap items-start justify-between gap-4">
                                        <div class="min-w-0 flex-1 space-y-1">
                                            <div class="flex items-center gap-2">
                                                <span class="h-2 w-2 rounded-full shrink-0 {{ $wh->status === 'delivered' ? 'bg-[#16a34a]' : ($wh->status === 'failed' ? 'bg-[#dc2626]' : 'bg-[#737373]') }}"></span>
                                                <span class="font-mono text-[13px] font-medium" style="color: var(--text-primary);">{{ $wh->direction }}: {{ $wh->event_type }}</span>
                                                <span class="font-mono text-[12px] tabular-nums" style="color: var(--text-muted);">HTTP {{ $wh->http_status ?? 'ERR' }}</span>
                                            </div>
                                            <p class="font-mono text-[12px] truncate" style="color: var(--text-muted);">
                                                {{ $wh->target_url }} · attempts {{ $wh->attempts }}/{{ $wh->max_attempts }}
                                            </p>
                                            @if ($wh->last_error)
                                                <p class="text-[12px] text-[#dc2626] [overflow-wrap:anywhere]">{{ $wh->last_error }}</p>
                                            @endif
                                        </div>

                                        @if ($wh->status === 'failed')
                                            <form method="POST" action="{{ route('demo.webhooks.replay', $wh) }}">
                                                @csrf
                                                <input type="hidden" name="tab" value="webhooks">
                                                <input type="hidden" name="heal_demo_sink" value="1">
                                                <button type="submit"
                                                        class="h-8 px-3 rounded-lg theme-btn-primary text-[12px] font-medium transition-colors duration-150">
                                                    Heal & replay
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @empty
                                    <p class="p-6 text-[13px]" style="color: var(--text-muted);">No webhook logs yet.</p>
                                @endforelse
                            </div>
                        </div>

                        <!-- Integration Settings & Inbound JSON Reference (5 cols) -->
                        <div class="lg:col-span-5 space-y-6">
                            <div class="rounded-xl theme-card p-6">
                                <h2 class="text-[15px] font-semibold mb-4" style="color: var(--text-primary);">
                                    {{ $isId ? 'Koneksi endpoint & link tujuan' : 'Endpoint & booking links' }}
                                </h2>
                                <form method="POST" action="{{ route('demo.settings.update') }}" class="space-y-4">
                                    @csrf
                                    <input type="hidden" name="workspace_slug" value="{{ $workspace->slug }}">
                                    <input type="hidden" name="tab" value="webhooks">

                                    <div>
                                        <label class="block text-[12px] font-medium mb-2" style="color: var(--text-secondary);">Outbound webhook target</label>
                                        <input type="text" name="outbound_webhook_url" value="{{ $workspace->outbound_webhook_url }}"
                                               placeholder="demo://sink/ok or https://webhook.site/..."
                                               class="w-full h-9 rounded-lg theme-subtle border theme-border px-3 text-[12px] font-mono focus:bg-white focus:outline-none"
                                               style="color: var(--text-primary);">
                                        <p class="mt-2 text-[12px]" style="color: var(--text-muted);">
                                            Use <code class="font-mono" style="color: var(--text-primary);">demo://sink/ok</code> or <code class="font-mono" style="color: var(--text-primary);">demo://sink/fail</code> to test retry handling.
                                        </p>
                                    </div>

                                    <div>
                                        <label class="block text-[12px] font-medium mb-2" style="color: var(--text-secondary);">{{ $isId ? 'Link WhatsApp / Booking' : 'Booking / WhatsApp link' }}</label>
                                        <input type="text" name="booking_url" value="{{ $workspace->booking_url }}" required
                                               class="w-full h-9 rounded-lg theme-subtle border theme-border px-3 text-[12px] font-mono focus:bg-white focus:outline-none"
                                               style="color: var(--text-primary);">
                                    </div>

                                    <button type="submit"
                                            class="w-full h-9 rounded-lg theme-btn-primary text-[13px] font-medium transition-colors duration-150">
                                        {{ $isId ? 'Simpan pengaturan' : 'Save settings' }}
                                    </button>
                                </form>
                            </div>

                            <div class="rounded-xl theme-card p-6" x-data="{ copiedJson: false }">
                                <div class="flex items-center justify-between mb-3">
                                    <h2 class="text-[14px] font-semibold" style="color: var(--text-primary);">Inbound API (HMAC + Queue)</h2>
                                    <button type="button"
                                            @click="navigator.clipboard.writeText($refs.apiJson.innerText); copiedJson = true; setTimeout(() => copiedJson = false, 1500)"
                                            class="h-7 px-3 rounded-md theme-btn-secondary text-[12px] font-medium">
                                        <span x-text="copiedJson ? 'Copied' : 'Copy'"></span>
                                    </button>
                                </div>
                                <pre x-ref="apiJson" class="rounded-lg theme-subtle border theme-border p-4 text-[12px] font-mono overflow-x-auto leading-relaxed" style="color: var(--text-primary);">POST /api/webhooks/leads
{
  "workspace": "{{ $workspace->slug }}",
  "name": "Alex Morgan",
  "service_type": "{{ $workspace->service_catalog_json[0]['name'] ?? 'Service' }}",
  "message": "Need urgent setup this week"
}</pre>
                            </div>
                        </div>
                    </div>
                </section>

            </main>
        </div>
    </div>

    <!-- Slide-Over Drawer: Speed-to-Lead Simulator -->
    <div x-show="simulatorOpen" x-cloak class="fixed inset-0 z-50 flex justify-end">
        <div x-show="simulatorOpen"
             x-transition.opacity.duration.200ms
             @click="simulatorOpen = false"
             class="fixed inset-0 bg-black/25"></div>

        <div x-show="simulatorOpen"
             x-transition:enter="transition ease-craft duration-300"
             x-transition:enter-start="translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-craft duration-200"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="translate-x-full"
             class="relative z-10 w-full max-w-md bg-white border-l theme-border h-full overflow-y-auto p-6 flex flex-col justify-between shadow-[0_8px_24px_rgba(0,0,0,0.08)]"
             x-data="{
                name: '{{ $isId ? 'Budi Santoso' : 'Elena Vance' }}',
                company: '{{ $isId ? 'Komunitas Ninja Serpong' : 'Vance Legal Group' }}',
                phone: '{{ $isId ? '0812-3456-7890' : '+1-206-555-0184' }}',
                service_type: '{{ $workspace->service_catalog_json[0]['name'] ?? '' }}',
                message: '{{ $isId ? 'Mau powder coating 2 set velg motor warna hitam doff secepatnya minggu ini, estimasi berapa ya?' : 'We miss after-hours consultation inquiries from Google Ads. Urgent need for instant <60s auto-reply + booking link.' }}'
             }">
            <div>
                <div class="flex items-center justify-between pb-4 border-b theme-border">
                    <div>
                        <h2 class="text-[16px] font-semibold" style="color: var(--text-primary);">
                            {{ $isId ? 'Simulasi prospek masuk' : 'Simulate new inquiry' }}
                        </h2>
                        <p class="mt-1 text-[12px]" style="color: var(--text-muted);">
                            {{ $isId ? 'Sistem otomatis menilai prioritas & menyiapkan balasan' : 'Auto-scores priority and drafts a reply in < 1 second' }}
                        </p>
                    </div>
                    <button type="button" @click="simulatorOpen = false"
                            class="h-8 w-8 rounded-lg hover:bg-black/[0.04] flex items-center justify-center" style="color: var(--text-secondary);">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M18 6 6 18M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('demo.leads.submit') }}" class="mt-5 space-y-4">
                    @csrf
                    <input type="hidden" name="workspace_slug" value="{{ $workspace->slug }}">
                    <input type="hidden" name="tab" value="leads">

                    <div>
                        <label class="block text-[12px] font-medium mb-2" style="color: var(--text-secondary);">{{ $isId ? 'Nama calon pelanggan' : 'Customer name' }}</label>
                        <input type="text" name="name" x-model="name" required
                               class="w-full h-9 rounded-lg theme-subtle border theme-border px-3 text-[13px] focus:bg-white focus:outline-none"
                               style="color: var(--text-primary);">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[12px] font-medium mb-2" style="color: var(--text-secondary);">{{ $isId ? 'Usaha / kendaraan' : 'Company' }}</label>
                            <input type="text" name="company" x-model="company"
                                   class="w-full h-9 rounded-lg theme-subtle border theme-border px-3 text-[13px] focus:bg-white focus:outline-none"
                                   style="color: var(--text-primary);">
                        </div>
                        <div>
                            <label class="block text-[12px] font-medium mb-2" style="color: var(--text-secondary);">{{ $isId ? 'WhatsApp / telp' : 'Phone' }}</label>
                            <input type="text" name="phone" x-model="phone"
                                   class="w-full h-9 rounded-lg theme-subtle border theme-border px-3 text-[13px] focus:bg-white focus:outline-none"
                                   style="color: var(--text-primary);">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[12px] font-medium mb-2" style="color: var(--text-secondary);">{{ $isId ? 'Layanan' : 'Service requested' }}</label>
                        <select name="service_type" x-model="service_type"
                                class="w-full h-9 rounded-lg theme-subtle border theme-border px-3 text-[13px] focus:bg-white focus:outline-none"
                                style="color: var(--text-primary);">
                            @foreach ($workspace->service_catalog_json as $item)
                                <option value="{{ $item['name'] }}">
                                    {{ $item['name'] }} ({{ $workspace->formatMoney($item['base_price']) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[12px] font-medium mb-2" style="color: var(--text-secondary);">{{ $isId ? 'Pesan / kebutuhan' : 'Message' }}</label>
                        <textarea name="message" rows="4" x-model="message" required
                                  class="w-full rounded-lg theme-subtle border theme-border p-3 text-[13px] focus:bg-white focus:outline-none"
                                  style="color: var(--text-primary);"></textarea>
                    </div>

                    <div class="pt-2 flex items-center gap-2">
                        <button type="button" @click="simulatorOpen = false"
                                class="h-10 px-4 rounded-lg theme-btn-secondary text-[13px] font-medium transition-colors duration-150">
                            {{ $isId ? 'Batal' : 'Cancel' }}
                        </button>
                        <button type="submit"
                                class="flex-1 h-10 rounded-lg theme-btn-primary text-[13px] font-medium transition-colors duration-150">
                            {{ $isId ? 'Kirim & siapkan balasan' : 'Submit & draft reply' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</body>
</html>
