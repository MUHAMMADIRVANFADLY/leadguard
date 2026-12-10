<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\Workspace;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class LeadTriageService
{
    /**
     * Classify lead urgency, estimate deal value, and draft an instant response.
     *
     * @return array{urgency: string, estimated_value: int, ai_summary: string, suggested_reply: string, triage_provider: string}
     */
    public function triage(Lead $lead, Workspace $workspace): array
    {
        $provider = (string) config('services.leadguard_ai.provider', 'rule_fallback');
        $apiKey = (string) config('services.leadguard_ai.api_key', '');

        if ($apiKey !== '' && in_array($provider, ['gemini', 'openai_compatible'], true)) {
            try {
                $result = $provider === 'gemini'
                    ? $this->callGemini($lead, $workspace, $apiKey)
                    : $this->callOpenAiCompatible($lead, $workspace, $apiKey);

                if ($result !== null) {
                    return $result;
                }
            } catch (Throwable) {
                // Fall back to deterministic rule engine so live demos never fail on quota/network errors.
            }
        }

        return $this->deterministicFallback($lead, $workspace);
    }

    private function callGemini(Lead $lead, Workspace $workspace, string $apiKey): ?array
    {
        $model = (string) config('services.leadguard_ai.model', 'gemini-2.5-flash');
        $baseUrl = rtrim((string) config('services.leadguard_ai.base_url'), '/');
        $timeout = (int) config('services.leadguard_ai.timeout_seconds', 12);

        $response = Http::timeout($timeout)
            ->post("{$baseUrl}/models/{$model}:generateContent?key={$apiKey}", [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $this->buildPrompt($lead, $workspace)],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'temperature' => 0.2,
                ],
            ]);

        if (! $response->successful()) {
            return null;
        }

        $rawText = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');

        return $this->parseJsonResult($rawText, 'gemini', $lead, $workspace);
    }

    private function callOpenAiCompatible(Lead $lead, Workspace $workspace, string $apiKey): ?array
    {
        $model = (string) config('services.leadguard_ai.model', 'gpt-4o-mini');
        $baseUrl = rtrim((string) config('services.leadguard_ai.base_url'), '/');
        $timeout = (int) config('services.leadguard_ai.timeout_seconds', 12);

        $response = Http::timeout($timeout)
            ->withToken($apiKey)
            ->post("{$baseUrl}/chat/completions", [
                'model' => $model,
                'temperature' => 0.2,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => 'Return only valid JSON with keys: urgency, estimated_value, ai_summary, suggested_reply.'],
                    ['role' => 'user', 'content' => $this->buildPrompt($lead, $workspace)],
                ],
            ]);

        if (! $response->successful()) {
            return null;
        }

        $rawText = (string) data_get($response->json(), 'choices.0.message.content', '');

        return $this->parseJsonResult($rawText, 'openai_compatible', $lead, $workspace);
    }

    private function buildPrompt(Lead $lead, Workspace $workspace): string
    {
        $catalog = json_encode($workspace->service_catalog_json, JSON_UNESCAPED_UNICODE);
        $lang = $workspace->locale === 'id' ? 'Indonesian' : 'English';

        return <<<PROMPT
You are a revenue-operations triage assistant for "{$workspace->name}" ({$workspace->tagline}).
Currency: {$workspace->currency}. Reply language: {$lang}. Booking/WhatsApp link: {$workspace->booking_url}.
Service catalog (with base prices): {$catalog}

Inbound Lead:
- Name: {$lead->name}
- Company: {$lead->company}
- Service requested: {$lead->service_type}
- Message: {$lead->message}

Classify and return strict JSON with:
- "urgency": one of "high", "medium", "low"
- "estimated_value": integer in {$workspace->currency} (use catalog price or message quantity/scope clues)
- "ai_summary": concise 1-sentence internal triage note in {$lang}
- "suggested_reply": warm, concise instant response (<60 words) in {$lang} addressing their request and inviting them to confirm via {$workspace->booking_url}
PROMPT;
    }

    private function parseJsonResult(string $rawText, string $provider, Lead $lead, Workspace $workspace): ?array
    {
        $cleaned = trim($rawText);
        if (Str::startsWith($cleaned, '```')) {
            $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $cleaned) ?? $cleaned;
        }

        $decoded = json_decode(trim($cleaned), true);
        if (! is_array($decoded)) {
            return null;
        }

        $urgency = in_array($decoded['urgency'] ?? '', Lead::URGENCIES, true)
            ? $decoded['urgency']
            : 'medium';

        $estimatedValue = max(0, (int) ($decoded['estimated_value'] ?? 0));
        if ($estimatedValue === 0) {
            $estimatedValue = $this->estimateFromCatalog($lead, $workspace);
        }

        $summary = trim((string) ($decoded['ai_summary'] ?? ''));
        $reply = trim((string) ($decoded['suggested_reply'] ?? ''));
        if ($summary === '' || $reply === '') {
            return null;
        }

        return [
            'urgency' => $urgency,
            'estimated_value' => $estimatedValue,
            'ai_summary' => $summary,
            'suggested_reply' => $reply,
            'triage_provider' => $provider,
        ];
    }

    public function deterministicFallback(Lead $lead, Workspace $workspace): array
    {
        $haystack = Str::lower($lead->service_type.' '.$lead->message);

        $highKeywords = ['urgent', 'asap', 'today', 'tomorrow', 'the next day', 'this week', 'immediately', 'emergency', 'besok', 'hari ini', 'minggu ini', 'segera', 'cepat', 'rusak', 'broken', 'fleet', 'grosir', 'bulk', '10 ', '4 velg', 'set'];
        $lowKeywords = ['just asking', 'curious', 'tanya dulu', 'nanti', 'next month', 'bulan depan', 'compare'];

        $urgency = 'medium';
        foreach ($highKeywords as $kw) {
            if (Str::contains($haystack, $kw)) {
                $urgency = 'high';
                break;
            }
        }
        if ($urgency === 'medium') {
            foreach ($lowKeywords as $kw) {
                if (Str::contains($haystack, $kw)) {
                    $urgency = 'low';
                    break;
                }
            }
        }

        $estimatedValue = $this->estimateFromCatalog($lead, $workspace);
        $formattedEstimate = $workspace->formatMoney($estimatedValue);

        if ($workspace->locale === 'id') {
            $summary = sprintf(
                'Prospek %s (%s) membutuhkan layanan %s. Estimasi nilai order %s.',
                strtoupper($urgency),
                $lead->source === 'webhook' ? 'via Webhook' : 'via Form',
                $lead->service_type,
                $formattedEstimate
            );

            $reply = "Halo {$lead->name}, terima kasih sudah menghubungi {$workspace->name}! "
                ."Untuk kebutuhan {$lead->service_type}, estimasi awal berkisar {$formattedEstimate} (tergantung kondisi barang). "
                ."Silakan kirim foto/konfirmasi jadwal pengerjaan langsung melalui {$workspace->booking_url} agar bisa kami prioritaskan hari ini.";
        } else {
            $summary = sprintf(
                '%s-priority inquiry (%s) for %s. Estimated deal value: %s.',
                ucfirst($urgency),
                $lead->source === 'webhook' ? 'Webhook' : 'Web Form',
                $lead->service_type,
                $formattedEstimate
            );

            $reply = "Hi {$lead->name}, thanks for reaching out to {$workspace->name}! "
                ."We reviewed your request for {$lead->service_type} (typical project scope ~{$formattedEstimate}). "
                ."Grab a quick slot here so we can lock in specs and next steps: {$workspace->booking_url}";
        }

        return [
            'urgency' => $urgency,
            'estimated_value' => $estimatedValue,
            'ai_summary' => $summary,
            'suggested_reply' => $reply,
            'triage_provider' => 'rule_fallback',
        ];
    }

    private function estimateFromCatalog(Lead $lead, Workspace $workspace): int
    {
        $catalog = $workspace->service_catalog_json ?? [];
        $serviceNeedle = Str::lower($lead->service_type);
        $messageNeedle = Str::lower($lead->message);

        $basePrice = $workspace->currency === 'IDR' ? 300000 : 1200;

        foreach ($catalog as $item) {
            $label = Str::lower((string) ($item['name'] ?? ''));
            if ($label !== '' && (Str::contains($serviceNeedle, $label) || Str::contains($label, $serviceNeedle))) {
                $basePrice = (int) ($item['base_price'] ?? $basePrice);
                break;
            }
        }

        // Scale simple quantity cues (e.g., "2 set", "4 velg", "5 workflows")
        if (preg_match('/\b([2-6])\s*(?:set|sets|velg|wheels|workflows|stores|sites)\b/i', $messageNeedle, $m)) {
            $qty = max(1, min(6, (int) $m[1]));
            if ($qty > 1 && $workspace->currency === 'USD') {
                $basePrice = (int) round($basePrice * (1 + ($qty - 1) * 0.35));
            } elseif ($qty >= 4 && $workspace->currency === 'IDR') {
                $basePrice = (int) round($basePrice * 1.25);
            }
        }

        return $basePrice;
    }
}
