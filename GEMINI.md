# LeadGuard Workspace Rules

## Anti-Slop UI Design Principles
Follow the `unslop` design discipline (adapted from Damir Sokolovsky / @heydamir, CC BY 4.0) alongside these project standards:

1. **Audience-Appropriate Language (Business vs. Developer):**
   - Keep `Overview`, `Leads`, `Invoices`, and `Activity` in plain, non-technical business language. Never expose raw developer jargon (`HTTP 200`, `rule_fallback`, `attempts 1/3`, webhook URLs) in the main business views.
   - Quarantine technical endpoints, delivery attempts, HMAC details, and JSON snippets inside the dedicated `Integrations` (`webhooks`) tab.
2. **Structure & Visual Hierarchy (No Text Walls or Generic 4-Card Grids):**
   - Use the structured App Shell (`240px` sidebar + quiet `56px` top bar + focused tabs + slide-over simulator drawer).
   - Avoid generic 4-equal-card KPI rows; prefer a unified summary ledger strip followed by an actionable queue and one bright visual moment (`Receivables health` / `Auto-reply draft`).
   - Keep zero dead whitespace voids and zero nested/horizontal scrollbars inside cards.
3. **Lively Yet Quiet Chrome & Neutral Ramp:**
   - Support the 3 daylight palettes (`sky-cobalt` default `#F3F6FA`/`#2563EB`, `warm-teal` `#F6F4EE`/`#0F766E`, `ivory-sage` `#F8F7F4`/`#15803D`) with subtle hairline borders and soft pastel status tags—casual-professional, never stark monochrome black-and-white or neon purple slop.
   - Never use hue gradients, gradient text, colored glows, glossy blobs, or neon borders.
4. **Typography, 4-Point Grid & Motion:**
   - Use `Plus Jakarta Sans` (interface) + `IBM Plex Mono` (`tabular-nums` for IDs and currency), never default `Inter`.
   - Use sentence case everywhere (no tiny ALL-CAPS tracked labels), weights `400`/`500`/`600`, strict **4px spacing scale** (`4, 8, 12, 16, 20, 24, 32`), uniform `16px` line icons (no emojis, no decorative icon boxes), and `cubic-bezier(0.22, 1, 0.36, 1)` without `animate-pulse`/`bounce`, `hover:scale`, or `transition-all`.

## Verification
- After editing PHP or Blade files, run `.\vendor\bin\phpunit --testdox` and ensure all tests pass and MySQL/TiDB compatibility is preserved.
