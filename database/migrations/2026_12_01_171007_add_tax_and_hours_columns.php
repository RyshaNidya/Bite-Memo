<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('visits', function (Blueprint $t){
            $t->unsignedBigInteger('tax_percent')->default(0)->after('total_paid');
        });
        Schema::table('restaurants', function(Blueprint $t){
            $t->json('opening_hours')->nullable()->after('maps_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('visits', fn (Blueprint $t) => $t->dropColumn('tax_percent'));
        Schema::table('restaurants', fn (Blueprint $t) => $t->dropColumn('opening_hours'));
    }
};
