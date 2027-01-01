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
        Schema::create('auctions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('item_ref', 64);
            $table->string('item_rarity', 20);
            $table->unsignedInteger('starts_at')->unique();
            $table->unsignedInteger('ends_at')->index();
            $table->unsignedInteger('settled_at')->nullable();
            $table->string('status', 20)->index();
            $table->unsignedBigInteger('current_sum')->default(0);
            $table->unsignedInteger('bids_count')->default(0);
            $table->unsignedInteger('highest_bidder_id')->nullable();
            $table->unsignedInteger('winner_user_id')->nullable();
            $table->foreign('highest_bidder_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('winner_user_id')->references('id')->on('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('auctions');
    }
};
