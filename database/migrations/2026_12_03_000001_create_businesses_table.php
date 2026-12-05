<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $t) {
            $t->id();
            $t->string('edit_token', 64)->unique();      // secret link that owns the builder
            $t->string('name');
            $t->string('city');
            $t->string('slug')->unique();                // public URL: /s/{slug}
            $t->string('category')->nullable();
            $t->text('notes')->nullable();
            $t->string('website_url', 500)->nullable();
            $t->string('google_business_url', 1000)->nullable();
            $t->json('social_links')->nullable();
            $t->string('status', 20)->default('pending'); // pending|processing|ready|failed
            $t->string('progress_message')->nullable();
            $t->text('error')->nullable();
            $t->longText('dossier')->nullable();          // everything we learned, fed to the AI
            $t->json('sources')->nullable();              // web sources used by Google Search grounding
            $t->json('theme')->nullable();
            $t->string('seo_title')->nullable();
            $t->string('seo_description', 320)->nullable();
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
