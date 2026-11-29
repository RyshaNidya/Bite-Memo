<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->date('visit_date')->index();
            $t->enum('status', ['draft', 'complete'])->default('draft')->index();
            $t->unsignedInteger('total_paid')->nullable();
            $t->unsignedTinyInteger('party_size')->default(1);
            $t->string('companions')->nullable();
            $t->text('notes')->nullable();
            $t->unsignedTinyInteger('rating_taste')->nullable();
            $t->unsignedTinyInteger('rating_service')->nullable();
            $t->unsignedTinyInteger('rating_ambience')->nullable();
            $t->unsignedTinyInteger('rating_cleanliness')->nullable();
            $t->unsignedTinyInteger('rating_value')->nullable();
            $t->decimal('quality_score', 3, 2)->nullable();
            $t->decimal('worth_it_score', 3, 2)->nullable();
            $t->enum('revisit', ['definitely', 'maybe', 'never'])->nullable();
            $t->timestamps();

            $t->index(['restaurant_id', 'visit_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
