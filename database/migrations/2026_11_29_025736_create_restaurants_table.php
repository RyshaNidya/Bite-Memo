<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('restaurants', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150)->index();
            $t->string('address')->nullable();
            $t->string('maps_url', 500)->nullable();
            $t->string('cuisine_type', 60)->nullable()->index();
            $t->unsignedTinyInteger('price_range')->nullable(); // 1-4
            $t->enum('status', ['wishlist', 'visited'])->default('wishlist')->index();
            $t->boolean('is_favorite')->default(false)->index();
            $t->decimal('worth_it_score', 3, 2)->nullable();    // cache
            $t->enum('verdict', ['recommended', 'okay', 'avoid'])->nullable()->index(); // cache
            $t->unsignedBigInteger('cover_photo_id')->nullable(); // FK ditambah migration terakhir
            $t->text('notes')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurants');
    }
};
