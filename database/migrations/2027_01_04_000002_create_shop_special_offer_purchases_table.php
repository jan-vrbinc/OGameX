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
        Schema::create('shop_special_offer_purchases', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->unsignedInteger('special_offer_id');
            $table->foreign('special_offer_id')->references('id')->on('shop_special_offers')->onDelete('cascade');
            $table->string('item_ref', 40);
            $table->unsignedTinyInteger('discount_percent');
            $table->unsignedInteger('price_paid');
            $table->unsignedInteger('purchased_at');
            $table->timestamps();

            $table->unique(['user_id', 'special_offer_id'], 'shop_special_offer_purchases_user_offer_unique');
            $table->index(['user_id', 'purchased_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shop_special_offer_purchases');
    }
};
