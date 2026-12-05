<?php

namespace App\Services;

use App\Models\Business;

/**
 * Builds the "dossier": one text document with everything known about the business
 * (user input + uploaded documents + fetched links + Google-Search-grounded web research).
 */
class ResearchService
{
    public function __construct(private GeminiClient $gemini, private LinkReader $links)
    {
    }

    public function buildDossier(Business $b): void
    {
        $urls = $this->collectUrls($b);

        $linkBlocks = [];
        foreach ($urls as $label => $url) {
            $text = $this->links->read($url);
            $linkBlocks[] = "### {$label}: {$url}\n" . ($text ?: '(could not be read — page is private, JavaScript-only or blocked)');
        }

        $web = $this->webResearch($b, $urls);

        $docBlocks = $b->documents()->get()->map(function ($d) {
            $body = $d->extracted_text ?: '(no readable text)';
            return "### {$d->original_name}" . ($d->alt_text ? " (image: {$d->alt_text})" : '') . "\n{$body}";
        })->implode("\n\n");

        $dossier = "# BUSINESS (given by the owner)\n"
            . "Name: {$b->name}\nCity: {$b->city}\n"
            . ($b->category ? "Category: {$b->category}\n" : '')
            . ($b->notes ? "Owner notes: {$b->notes}\n" : '')
            . "\n# OWNER LINKS (content fetched)\n" . ($linkBlocks ? implode("\n\n", $linkBlocks) : '(none given)')
            . "\n\n# UPLOADED DOCUMENTS AND PHOTOS\n" . ($docBlocks ?: '(none uploaded)')
            . "\n\n# WEB RESEARCH (Google Search)\n" . $web['text'];

        $b->update(['dossier' => $dossier, 'sources' => $web['sources']]);
    }

    private function collectUrls(Business $b): array
    {
        $urls = [];
        if ($b->website_url) {
            $urls['Website'] = $b->website_url;
        }
        if ($b->google_business_url) {
            $urls['Google Business listing'] = $b->google_business_url;
        }
        foreach (($b->social_links ?? []) as $label => $value) {
            foreach ((array) $value as $i => $url) {
                if ($url) {
                    $urls[ucfirst($label) . (is_array($value) && count($value) > 1 ? ' #' . ($i + 1) : '')] = $url;
                }
            }
        }
        return $urls;
    }

    private function webResearch(Business $b, array $urls): array
    {
        $links = collect($urls)->map(fn ($u, $l) => "- {$l}: {$u}")->implode("\n");
        $prompt = "Research this real local business using Google Search and write a factual dossier.\n\n"
            . "Business: {$b->name}\nCity: {$b->city}\n" . ($b->category ? "Category: {$b->category}\n" : '')
            . ($links ? "Known links:\n{$links}\n" : '')
            . "\nReturn markdown with these headings: Official name & category, Address, Phone, Email, Opening hours, "
            . "Products/services with prices, About & history, What customers praise (only genuine review themes), "
            . "Social profiles, Other useful facts.\n"
            . "Rules: only include facts you actually found and are confident belong to THIS business in THIS city. "
            . "Write 'unknown' for anything you could not verify. Never invent details.";

        try {
            return $this->gemini->generate([['text' => $prompt]], ['search' => true, 'temperature' => 0.2], [
                'business_id' => $b->id, 'type' => 'research',
            ]);
        } catch (\Throwable $e) {
            // Research is best-effort: the site can still be built from what the owner provided.
            return ['text' => '(web research failed: ' . $e->getMessage() . ')', 'sources' => []];
        }
    }
}
