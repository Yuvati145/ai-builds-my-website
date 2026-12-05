<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Fetches a public web page and turns it into compact plain text
 * (title, meta description, JSON-LD structured data, visible text).
 * SSRF-safe: only http(s), host must resolve to a public IP, redirects are re-validated.
 */
class LinkReader
{
    public function read(string $url): ?string
    {
        $url = trim($url);
        for ($hop = 0; $hop <= 3; $hop++) {
            if (!$this->isAllowed($url)) {
                return null;
            }
            try {
                $resp = Http::withHeaders([
                    'User-Agent'      => 'Mozilla/5.0 (compatible; AIBuildsMyWebsite/1.0)',
                    'Accept-Language' => 'en',
                ])->timeout(15)->withOptions(['allow_redirects' => false])->get($url);
            } catch (\Throwable $e) {
                return null;
            }

            if ($resp->redirect()) {
                $next = $resp->header('Location');
                if (!$next) {
                    return null;
                }
                $url = $this->absolutize($next, $url);
                continue;
            }
            if (!$resp->successful() || !str_contains(strtolower($resp->header('Content-Type')), 'html')) {
                return null;
            }
            return $this->extract(substr($resp->body(), 0, 1_500_000));
        }
        return null;
    }

    public function isAllowed(string $url): bool
    {
        $p = parse_url($url);
        if (!$p || !in_array($p['scheme'] ?? '', ['http', 'https'], true) || empty($p['host'])) {
            return false;
        }
        $host = $p['host'];
        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return false; // could not resolve
        }
        return (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }

    private function absolutize(string $location, string $base): string
    {
        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }
        $b = parse_url($base);
        $origin = ($b['scheme'] ?? 'https') . '://' . ($b['host'] ?? '') . (isset($b['port']) ? ':' . $b['port'] : '');
        return str_starts_with($location, '/') ? $origin . $location : $origin . '/' . $location;
    }

    private function extract(string $html): ?string
    {
        if (trim($html) === '') {
            return null;
        }
        libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        $xp = new \DOMXPath($dom);

        $title = trim($xp->evaluate('string(//title)'));
        $meta = collect(['//meta[@name="description"]/@content', '//meta[@property="og:description"]/@content'])
            ->map(fn ($q) => trim($xp->evaluate("string($q)")))
            ->filter()->unique()->implode(' | ');

        $ld = [];
        foreach ($xp->query('//script[@type="application/ld+json"]') as $n) {
            $ld[] = Str::limit(trim($n->textContent), 4000, '');
        }

        foreach (iterator_to_array($xp->query('//script|//style|//noscript|//svg|//nav|//iframe')) as $n) {
            $n->parentNode?->removeChild($n);
        }
        foreach (iterator_to_array($xp->query('//p|//li|//h1|//h2|//h3|//h4|//div|//br|//td|//tr')) as $n) {
            $n->appendChild($dom->createTextNode("\n"));
        }
        $text = preg_replace(["/[ \t]+/", "/\s*\n\s*/"], [' ', "\n"], $dom->textContent ?? '');

        $out = "TITLE: {$title}\nDESCRIPTION: {$meta}\n";
        if ($ld) {
            $out .= "STRUCTURED DATA (JSON-LD):\n" . implode("\n", $ld) . "\n";
        }
        $out .= "PAGE TEXT:\n" . trim($text);

        return Str::limit($out, config('aibuilder.limits.link_chars'), '…');
    }
}
