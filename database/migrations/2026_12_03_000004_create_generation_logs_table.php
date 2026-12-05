<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('generation_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->string('type', 40);                       // extract|research|generate_all|regenerate_section
            $t->string('section_key', 40)->nullable();
            $t->string('model', 80)->nullable();
            $t->longText('prompt')->nullable();
            $t->longText('response')->nullable();
            $t->boolean('success')->default(true);
            $t->text('error')->nullable();
            $t->unsignedInteger('duration_ms')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('generation_logs');
    }
};
