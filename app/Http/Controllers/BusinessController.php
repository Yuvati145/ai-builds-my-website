<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateWebsiteJob;
use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BusinessController extends Controller
{
    public function create(Request $request)
    {
        $tokens = $request->session()->get('my_sites', []);
        $recent = $tokens ? Business::whereIn('edit_token', $tokens)->latest()->get() : collect();

        return view('home', compact('recent'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'                => 'required|string|max:120',
            'city'                => 'required|string|max:80',
            'category'            => 'nullable|string|max:100',
            'notes'               => 'nullable|string|max:3000',
            'website_url'         => 'nullable|url|max:500',
            'google_business_url' => 'nullable|url|max:1000',
            'instagram'           => 'nullable|url|max:500',
            'facebook'            => 'nullable|url|max:500',
            'other_links'         => 'nullable|string|max:2000',
            'files'               => 'nullable|array|max:15',
            'files.*'             => 'file|max:10240|mimes:pdf,jpg,jpeg,png,webp,txt,csv,docx',
        ]);

        $other = collect(preg_split('/\R+/', (string) ($data['other_links'] ?? '')))
            ->map('trim')->filter(fn ($u) => filter_var($u, FILTER_VALIDATE_URL))->values()->take(5)->all();

        $business = Business::create([
            'edit_token'          => Str::random(48),
            'name'                => $data['name'],
            'city'                => $data['city'],
            'slug'                => Business::uniqueSlug($data['name'], $data['city']),
            'category'            => $data['category'] ?? null,
            'notes'               => $data['notes'] ?? null,
            'website_url'         => $data['website_url'] ?? null,
            'google_business_url' => $data['google_business_url'] ?? null,
            'social_links'        => array_filter([
                'instagram' => $data['instagram'] ?? null,
                'facebook'  => $data['facebook'] ?? null,
                'other'     => $other ?: null,
            ]),
            'status'              => 'pending',
            'progress_message'    => 'Queued…',
        ]);

        foreach ($request->file('files', []) as $file) {
            $ext = strtolower($file->getClientOriginalExtension());
            $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
            $path = $file->storeAs("businesses/{$business->id}", Str::random(20) . '.' . $ext, 'public');

            $business->documents()->create([
                'kind'          => $isImage ? 'image' : 'file',
                'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
                'path'          => $path,
                'mime'          => $file->getMimeType(),
                'size'          => $file->getSize(),
            ]);
        }

        $request->session()->push('my_sites', $business->edit_token);
        GenerateWebsiteJob::dispatch($business->id);

        return redirect()->route('builder.progress', $business->edit_token);
    }
}
