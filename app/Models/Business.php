<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Business extends Model
{
    protected $guarded = [];

    protected $casts = [
        'social_links' => 'array',
        'sources'      => 'array',
        'theme'        => 'array',
        'published_at' => 'datetime',
    ];

    public static function uniqueSlug(string $name, string $city): string
    {
        $base = Str::slug($name . ' ' . $city) ?: 'site';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('position');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(GenerationLog::class);
    }

    public function getPublicUrlAttribute(): string
    {
        return url('/s/' . $this->slug);
    }

    public function getIsPublishedAttribute(): bool
    {
        return $this->published_at !== null;
    }

    public function resolvedTheme(): array
    {
        return array_merge([
            'primary'      => '#1f3a5f',
            'accent'       => '#e2a03f',
            'font_heading' => 'Playfair Display',
            'font_body'    => 'Inter',
            'style'        => 'modern',
        ], $this->theme ?? []);
    }
}
