<?php

namespace Tests\Unit;

use App\Services\LinkReader;
use App\Services\SectionSanitizer;
use PHPUnit\Framework\TestCase;

class SectionSanitizerTest extends TestCase
{
    private function fields(string $key): array
    {
        return (require __DIR__ . '/../../config/sections.php')[$key]['fields'];
    }

    public function test_strips_html_and_trims(): void
    {
        $out = SectionSanitizer::clean($this->fields('hero'), [
            'headline' => '  <script>alert(1)</script>Fresh bread daily ',
        ]);
        $this->assertSame('alert(1)Fresh bread daily', $out['headline']);
        $this->assertSame('', $out['cta_label']);
    }

    public function test_list_is_capped_and_empty_rows_dropped(): void
    {
        $items = array_fill(0, 30, ['name' => 'Latte', 'description' => '', 'price' => '₹180']);
        $items[] = ['name' => '', 'description' => '', 'price' => ''];

        $out = SectionSanitizer::clean($this->fields('services'), ['items' => $items]);

        $this->assertCount(12, $out['items']);
        $this->assertSame('Latte', $out['items'][0]['name']);
    }

    public function test_only_http_urls_are_allowed(): void
    {
        $out = SectionSanitizer::clean($this->fields('contact'), ['socials' => [
            ['label' => 'Bad', 'url' => 'javascript:alert(1)'],
            ['label' => 'Good', 'url' => 'https://instagram.com/cafe'],
        ]]);

        $this->assertSame('', $out['socials'][0]['url']);
        $this->assertSame('https://instagram.com/cafe', $out['socials'][1]['url']);
    }

    public function test_garbage_input_returns_valid_shape(): void
    {
        $out = SectionSanitizer::clean($this->fields('faq'), 'not an array');
        $this->assertSame(['title' => '', 'items' => []], $out);
    }

    public function test_link_reader_blocks_private_and_non_http_targets(): void
    {
        $r = new LinkReader();
        $this->assertFalse($r->isAllowed('http://127.0.0.1/admin'));
        $this->assertFalse($r->isAllowed('http://192.168.1.10'));
        $this->assertFalse($r->isAllowed('http://169.254.169.254/latest/meta-data'));
        $this->assertFalse($r->isAllowed('file:///etc/passwd'));
        $this->assertFalse($r->isAllowed('ftp://example.com'));
    }
}
