<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateWebsiteJob;
use App\Models\Business;
use App\Services\SectionSanitizer;
use App\Services\WebsiteGenerator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BuilderController extends Controller
{
    public function progress(Business $business)
    {
        if ($business->status === 'ready') {
            return redirect()->route('builder.edit', $business->edit_token);
        }
        return view('builder.progress', compact('business'));
    }

    public function status(Business $business)
    {
        return response()->json([
            'status'  => $business->status,
            'message' => $business->progress_message,
            'error'   => $business->error,
        ]);
    }

    public function edit(Business $business)
    {
        if ($business->status !== 'ready') {
            return redirect()->route('builder.progress', $business->edit_token);
        }

        $sections = $business->sections()->get()->map(function ($s) {
            $cfg = config("sections.{$s->key}");
            return [
                'key'         => $s->key,
                'label'       => $cfg['label'],
                'visible'     => $s->visible,
                'version'     => $s->version,
                'content'     => $s->content,
                'fields'      => collect($cfg['fields'])->map(fn ($d, $n) => [
                    'name'    => $n,
                    'type'    => $d['type'],
                    'label'   => $d['label'],
                    'hint'    => $d['hint'] ?? '',
                    'of_type' => $d['type'] === 'list' ? (is_array($d['of']) ? 'object' : 'string') : null,
                    'of'      => ($d['type'] === 'list' && is_array($d['of']))
                        ? collect($d['of'])->map(fn ($sd, $sn) => ['name' => $sn, 'label' => $sd['label'], 'type' => $sd['type']])->values()->all()
                        : [],
                ])->values()->all(),
                'open'        => false,
                'busy'        => false,
                'instruction' => '',
            ];
        })->values();

        $token = $business->edit_token;
        $payload = [
            'sections'  => $sections,
            'settings'  => [
                'name'            => $business->name,
                'seo_title'       => $business->seo_title,
                'seo_description' => $business->seo_description,
            ] + $business->resolvedTheme(),
            'published' => $business->is_published,
            'publicUrl' => $business->public_url,
            'urls'      => [
                'section'    => route('builder.section.update', [$token, '__KEY__']),
                'regenerate' => route('builder.section.regenerate', [$token, '__KEY__']),
                'settings'   => route('builder.settings', $token),
                'publish'    => route('builder.publish', $token),
                'unpublish'  => route('builder.unpublish', $token),
            ],
        ];

        return view('builder.edit', [
            'business' => $business,
            'payload'  => $payload,
            'fonts'    => config('aibuilder.fonts'),
            'styles'   => config('aibuilder.styles'),
        ]);
    }

    public function updateSection(Request $request, Business $business, string $key)
    {
        $cfg = $this->sectionConfig($key);
        $request->validate(['content' => 'required|array', 'visible' => 'required|boolean']);

        $section = $business->sections()->where('key', $key)->firstOrFail();
        $section->update([
            'content' => SectionSanitizer::clean($cfg['fields'], $request->input('content')),
            'visible' => $request->boolean('visible'),
        ]);

        return response()->json(['content' => $section->content, 'visible' => $section->visible]);
    }

    public function regenerateSection(Request $request, Business $business, string $key, WebsiteGenerator $generator)
    {
        $this->sectionConfig($key);
        $request->validate(['instruction' => 'nullable|string|max:500']);

        $section = $business->sections()->where('key', $key)->firstOrFail();
        try {
            $section = $generator->regenerateSection($business, $section, $request->input('instruction'));
        } catch (\Throwable $e) {
            return response()->json(['message' => 'AI could not rewrite this section: ' . $e->getMessage()], 502);
        }

        return response()->json(['content' => $section->content, 'visible' => $section->visible]);
    }

    public function regenerateAll(Request $request, Business $business)
    {
        $refresh = $request->boolean('refresh_research');
        $business->update(['status' => 'pending', 'progress_message' => 'Queued…', 'error' => null]);
        GenerateWebsiteJob::dispatch($business->id, $refresh);

        return redirect()->route('builder.progress', $business->edit_token);
    }

    public function updateSettings(Request $request, Business $business, WebsiteGenerator $generator)
    {
        $data = $request->validate([
            'name'            => 'required|string|max:120',
            'seo_title'       => 'nullable|string|max:70',
            'seo_description' => 'nullable|string|max:320',
            'primary'         => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'accent'          => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'font_heading'    => ['required', Rule::in(config('aibuilder.fonts'))],
            'font_body'       => ['required', Rule::in(config('aibuilder.fonts'))],
            'style'           => ['required', Rule::in(config('aibuilder.styles'))],
        ]);

        $business->update([
            'name'            => strip_tags($data['name']),
            'seo_title'       => strip_tags((string) ($data['seo_title'] ?? '')),
            'seo_description' => strip_tags((string) ($data['seo_description'] ?? '')),
            'theme'           => $generator->cleanTheme($data),
        ]);

        return response()->json(['ok' => true]);
    }

    public function publish(Business $business)
    {
        $business->update(['published_at' => $business->published_at ?? now()]);
        return response()->json(['url' => $business->public_url]);
    }

    public function unpublish(Business $business)
    {
        $business->update(['published_at' => null]);
        return response()->json(['ok' => true]);
    }

    private function sectionConfig(string $key): array
    {
        $cfg = config("sections.{$key}");
        abort_unless($cfg, 404);
        return $cfg;
    }
}
