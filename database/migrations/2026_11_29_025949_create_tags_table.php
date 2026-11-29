<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $t) {
            $t->id();
            $t->string('name', 60)->unique();
            $t->string('slug', 80)->unique();
            $t->string('color', 20)->nullable();
            $t->timestamps();
        });

        Schema::create('restaurant_tag', function (Blueprint $t) {
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $t->primary(['restaurant_id', 'tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_tag');
        Schema::dropIfExists('tags');
    }
};
