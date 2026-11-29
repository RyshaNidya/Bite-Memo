<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('visit_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('visit_id')->constrained()->cascadeOnDelete();
            $t->string('name', 150);
            $t->string('name_key', 150)->index();
            $t->unsignedInteger('price')->nullable();
            $t->unsignedTinyInteger('qty')->default(1);
            $t->unsignedTinyInteger('rating')->nullable();
            $t->boolean('would_reorder')->nullable();
            $t->boolean('is_favorite')->default(false);
            $t->string('notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_items');
    }
};
