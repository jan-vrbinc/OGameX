<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('import_export_offers', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->date('offer_date');
            $table->string('rarity', 20);
            $table->string('item_ref', 64);
            $table->unsignedBigInteger('price_metal_eq');
            $table->unsignedTinyInteger('bargains_used')->default(0);
            $table->string('status', 20)->default('available');
            $table->unsignedInteger('purchased_at')->nullable();
            $table->unsignedInteger('claimed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'offer_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('import_export_offers');
    }
};
