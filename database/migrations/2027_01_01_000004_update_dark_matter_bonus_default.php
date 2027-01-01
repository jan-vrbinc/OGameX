<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['dark_matter_bonus', 'dark_matter_initial'] as $key) {
            $existing = DB::table('settings')->where('key', $key)->value('value');
            if ($existing === null) {
                DB::table('settings')->insert([
                    'key' => $key,
                    'value' => '30000',
                ]);
            } elseif ((string) $existing === '8000') {
                DB::table('settings')->where('key', $key)->update([
                    'value' => '30000',
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['dark_matter_bonus', 'dark_matter_initial'] as $key) {
            DB::table('settings')
                ->where('key', $key)
                ->where('value', '30000')
                ->update(['value' => '8000']);
        }
    }
};
