<?php

namespace App\Services;

use App\Models\GenerationLog;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Thin wrapper around the Gemini REST API (generateContent).
 * - generate(): plain text, optionally grounded with Google Search.
 * - json():     structured output (responseMimeType = application/json).
 * Every call is logged to generation_logs when $log context is passed.
 */
class GeminiClient
{
    /** @return array{text:string, sources:array<int,array{title:string,uri:string}>} */
    public function generate(array $parts, array $opts = [], array $log = []): array
    {
        $cfg = config('aibuilder.gemini');
        if (empty($cfg['key'])) {
            throw new RuntimeException('GEMINI_API_KEY is not set in .env');
        }

        $payload = [
            'contents'         => [['role' => 'user', 'parts' => $parts]],
            'generationConfig' => ['temperature' => $opts['temperature'] ?? 0.7],
        ];
        if (!empty($opts['system'])) {
            $payload['systemInstruction'] = ['parts' => [['text' => $opts['system']]]];
        }
        if (!empty($opts['json'])) {
            $payload['generationConfig']['responseMimeType'] = 'application/json';
        }
        if (!empty($opts['search'])) {
            // Note: Gemini does not allow Google Search together with JSON mode,
            // so research (search) and writing (JSON) are two separate calls.
            $payload['tools'] = [['google_search' => (object) []]];
        }

        $started = microtime(true);
        $text = null;
        $error = null;

        try {
            $resp = Http::withHeaders(['x-goog-api-key' => $cfg['key']])
                ->withOptions(['verify' => $cfg['ca_bundle'] ?: true])
                ->timeout($cfg['timeout'])
                ->retry(3, 2000, function ($e) {
                    return $e instanceof ConnectionException
                        || ($e instanceof RequestException && in_array($e->response->status(), [429, 500, 503]));
                }, throw: false)
                ->post("{$cfg['base']}/models/{$cfg['model']}:generateContent", $payload);

            if ($resp->failed()) {
                throw new RuntimeException('Gemini API error: ' . ($resp->json('error.message') ?? 'HTTP ' . $resp->status()));
            }

            $candidate = $resp->json('candidates.0');
            $text = collect($candidate['content']['parts'] ?? [])->pluck('text')->filter()->implode('');
            if (trim($text) === '') {
                throw new RuntimeException('Gemini returned no text (finish reason: ' . ($candidate['finishReason'] ?? 'unknown') . ').');
            }

            $sources = collect($candidate['groundingMetadata']['groundingChunks'] ?? [])
                ->map(fn ($c) => ['title' => $c['web']['title'] ?? '', 'uri' => $c['web']['uri'] ?? ''])
                ->filter(fn ($s) => $s['uri'] !== '')
                ->unique('uri')->values()->all();

            return ['text' => $text, 'sources' => $sources];
        } catch (\Throwable $e) {
            $error = $e->getMessage();
            throw $e;
        } finally {
            if ($log) {
                GenerationLog::create([
                    'business_id' => $log['business_id'],
                    'type'        => $log['type'],
                    'section_key' => $log['section_key'] ?? null,
                    'model'       => $cfg['model'],
                    'prompt'      => $this->promptText($parts, $opts),
                    'response'    => $text,
                    'success'     => $error === null,
                    'error'       => $error,
                    'duration_ms' => (int) ((microtime(true) - $started) * 1000),
                ]);
            }
        }
    }

    public function json(array $parts, array $opts = [], array $log = []): array
    {
        $r = $this->generate($parts, $opts + ['json' => true], $log);
        $clean = trim(preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $r['text']));
        $data = json_decode($clean, true);
        if (!is_array($data)) {
            throw new RuntimeException('The AI returned invalid JSON. Please try again.');
        }
        return $data;
    }

    private function promptText(array $parts, array $opts): string
    {
        $text = collect($parts)->map(fn ($p) => $p['text'] ?? '[inline file omitted]')->implode("\n");
        return trim(($opts['system'] ?? '') . "\n\n" . $text);
    }
}
