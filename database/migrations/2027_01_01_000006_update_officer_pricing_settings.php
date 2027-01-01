<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('settings')->updateOrInsert(
            ['key' => 'commanding_staff_cost_per_week'],
            ['value' => '4200']
        );

        DB::table('settings')->insertOrIgnore([
            'key' => 'commanding_staff_cost_per_3_months',
            'value' => '42500',
        ]);

        Cache::forget('ogamex:settings');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('settings')->updateOrInsert(
            ['key' => 'commanding_staff_cost_per_week'],
            ['value' => '42500']
        );

        DB::table('settings')->where('key', 'commanding_staff_cost_per_3_months')->delete();

        Cache::forget('ogamex:settings');
    }
};
