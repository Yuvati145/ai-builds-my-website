<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 10);                       // file|image
            $t->string('original_name');
            $t->string('path');
            $t->string('mime', 100)->nullable();
            $t->unsignedInteger('size')->default(0);
            $t->longText('extracted_text')->nullable();
            $t->string('alt_text', 255)->nullable();
            $t->boolean('is_logo')->default(false);
            $t->string('status', 20)->default('pending'); // pending|processed|failed
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
