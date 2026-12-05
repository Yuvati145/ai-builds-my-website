<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->string('key', 40);
            $t->unsignedSmallInteger('position')->default(0);
            $t->boolean('visible')->default(true);
            $t->json('content');
            $t->unsignedInteger('version')->default(1);   // bumped on every AI (re)generation
            $t->timestamps();
            $t->unique(['business_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sections');
    }
};
