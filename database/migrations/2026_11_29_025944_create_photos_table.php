<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('photos', function (Blueprint $t) {
            $t->id();
            $t->morphs('photoable');
            $t->enum('type', ['food', 'place', 'menu_board', 'receipt']);
            $t->string('path');
            $t->string('thumb_path')->nullable();
            $t->unsignedSmallInteger('width')->nullable();
            $t->unsignedSmallInteger('height')->nullable();
            $t->dateTime('taken_at')->nullable();
            $t->smallInteger('sort_order')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photos');
    }
};
