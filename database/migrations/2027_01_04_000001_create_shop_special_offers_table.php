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
        Schema::create('shop_special_offers', function (Blueprint $table) {
            $table->increments('id');
            $table->date('offer_date');
            $table->unsignedTinyInteger('slot_order');
            $table->string('item_ref', 40);
            $table->string('rarity', 16);
            $table->unsignedTinyInteger('discount_percent');
            $table->timestamps();

            $table->unique(['offer_date', 'item_ref'], 'shop_special_offers_date_item_unique');
            $table->unique(['offer_date', 'slot_order'], 'shop_special_offers_date_slot_unique');
            $table->index(['offer_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shop_special_offers');
    }
};
