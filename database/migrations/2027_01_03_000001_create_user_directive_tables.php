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
        Schema::create('user_directive_claims', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->string('claim_type', 16);
            $table->unsignedInteger('target_id');
            $table->timestamp('claimed_at');

            $table->unique(['user_id', 'claim_type', 'target_id'], 'user_directive_claims_unique');
            $table->index('user_id');
        });

        Schema::create('user_directive_events', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->string('event_key', 64);
            $table->unsignedInteger('count')->default(1);
            $table->timestamps();

            $table->unique(['user_id', 'event_key'], 'user_directive_events_unique');
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_directive_events');
        Schema::dropIfExists('user_directive_claims');
    }
};
