<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('event_kit_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('kit_type', 20);
            $table->string('label', 100);
            $table->decimal('price', 10, 2);
            $table->boolean('requires_shirt')->default(false);
            $table->timestamps();
            $table->unique(['event_id', 'kit_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_kit_templates');
    }
};
