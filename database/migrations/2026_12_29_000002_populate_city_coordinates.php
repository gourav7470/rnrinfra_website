<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('cities') || !Schema::hasColumn('cities', 'latitude')) {
            return;
        }

        $coords = [
            'noida' => [28.5355000, 77.3910000],
            'gurugram' => [28.4595000, 77.0266000],
            'gurgaon' => [28.4595000, 77.0266000],
            'mumbai' => [19.0760000, 72.8777000],
            'pune' => [18.5204000, 73.8567000],
            'goa' => [15.4909000, 73.8278000],
        ];

        foreach ($coords as $slug => [$lat, $lng]) {
            DB::table('cities')
                ->where('slug', $slug)
                ->whereNull('latitude')
                ->whereNull('longitude')
                ->update([
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Additive geographic coordinate enrichment; keep safely in place.
    }
};
