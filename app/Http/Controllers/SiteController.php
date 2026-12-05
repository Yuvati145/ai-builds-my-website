<?php

namespace App\Http\Controllers;

use App\Models\Business;

class SiteController extends Controller
{
    /** Public website: /s/{slug} (only when published). */
    public function show(string $slug)
    {
        $business = Business::where('slug', $slug)->whereNotNull('published_at')->firstOrFail();
        return $this->render($business);
    }

    /** Owner preview (works before publishing): /b/{token}/preview */
    public function preview(Business $business)
    {
        abort_unless($business->status === 'ready', 404);
        return $this->render($business);
    }

    private function render(Business $business)
    {
        $business->load('documents');
        $sections = $business->sections()->where('visible', true)->get();
        $images = $business->documents->where('kind', 'image')->where('is_logo', false)->values();
        $logo = $business->documents->firstWhere('is_logo', true);

        return view('site.show', [
            'business' => $business,
            'sections' => $sections,
            'images'   => $images,
            'logo'     => $logo,
            'theme'    => $business->resolvedTheme(),
        ]);
    }
}
