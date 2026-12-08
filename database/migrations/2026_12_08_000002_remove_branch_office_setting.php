<?php

use App\Models\SiteSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('site_settings')) {
            DB::table('site_settings')->where('key', 'branch_address')->delete();
            SiteSetting::flushCache();
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('site_settings')) {
            DB::table('site_settings')->updateOrInsert(
                ['key' => 'branch_address'],
                [
                    'value' => 'A-75, Sector 4, NOIDA',
                    'group' => 'contact',
                    'label' => 'Branch Office Address',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
            SiteSetting::flushCache();
        }
    }
};
