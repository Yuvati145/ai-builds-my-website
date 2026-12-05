<?php

namespace App\Services;

use App\Models\Document;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Turns uploaded files into text the AI can use (PDF, DOCX, TXT/CSV, and images via Gemini vision). */
class DocumentExtractor
{
    public function __construct(private GeminiClient $gemini)
    {
    }

    public function process(Document $doc, bool $describeImage = true): void
    {
        $path = Storage::disk('public')->path($doc->path);
        $ext = strtolower(pathinfo($doc->original_name, PATHINFO_EXTENSION));
        $log = ['business_id' => $doc->business_id, 'type' => 'extract'];

        try {
            if ($doc->kind === 'image') {
                if ($describeImage) {
                    $this->describeImage($doc, $path, $log);
                }
            } else {
                $text = match ($ext) {
                    'pdf'        => $this->pdf($path, $log),
                    'docx'       => $this->docx($path),
                    default      => (string) file_get_contents($path),
                };
                $doc->update([
                    'extracted_text' => Str::limit(trim($text), config('aibuilder.limits.doc_chars'), '…'),
                    'status'         => 'processed',
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning("Document {$doc->id} extraction failed: " . $e->getMessage());
            $doc->update(['status' => 'failed']);
        }
    }

    private function pdf(string $path, array $log): string
    {
        $text = '';
        if (class_exists(\Smalot\PdfParser\Parser::class)) {
            $text = trim((new \Smalot\PdfParser\Parser())->parseFile($path)->getText());
        }
        if (mb_strlen($text) < 100) {
            // Probably a scanned PDF: let Gemini read it.
            $text = $this->gemini->generate([
                ['text' => 'Transcribe all text in this document faithfully. Keep prices, lists and tables readable.'],
                ['inline_data' => ['mime_type' => 'application/pdf', 'data' => base64_encode(file_get_contents($path))]],
            ], ['temperature' => 0], $log)['text'];
        }
        return $text;
    }

    private function docx(string $path): string
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return '';
        }
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        $xml = str_replace(['</w:p>', '<w:br/>', '</w:tr>'], "\n", $xml);
        return html_entity_decode(strip_tags($xml));
    }

    private function describeImage(Document $doc, string $path, array $log): void
    {
        $mime = mime_content_type($path) ?: 'image/jpeg';
        $data = $this->gemini->json([
            ['text' => 'This image was uploaded by a business owner for their website. Return JSON: '
                . '{"alt": "alt text, max 120 chars", "description": "1-2 factual sentences", '
                . '"transcribed_text": "all legible text such as menus or price lists, else empty string", '
                . '"is_logo": true|false}. Do not guess business facts that are not visible.'],
            ['inline_data' => ['mime_type' => $mime, 'data' => base64_encode(file_get_contents($path))]],
        ], ['temperature' => 0.2], $log);

        $doc->update([
            'alt_text'       => Str::limit(strip_tags((string) ($data['alt'] ?? '')), 250, ''),
            'is_logo'        => (bool) ($data['is_logo'] ?? false),
            'extracted_text' => trim(strip_tags(($data['description'] ?? '') . "\n" . ($data['transcribed_text'] ?? ''))),
            'status'         => 'processed',
        ]);
    }
}
