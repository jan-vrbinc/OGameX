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
        Schema::create('active_items', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->unsignedInteger('planet_id')->nullable();
            $table->foreign('planet_id')->references('id')->on('planets')->onDelete('cascade');
            $table->string('item_ref', 40);
            $table->string('group_key', 40);
            $table->string('tier', 16);
            $table->unsignedInteger('bonus_value');
            $table->unsignedInteger('duration')->nullable();
            $table->unsignedInteger('started_at');
            $table->unsignedInteger('expires_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'planet_id', 'group_key', 'expires_at'], 'active_items_lookup_idx');
            $table->index(['expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('active_items');
    }
};
