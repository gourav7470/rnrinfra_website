<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            if (! Schema::hasColumn('properties', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('properties', 'listed_by')) {
                $table->string('listed_by', 30)->default('builder')->index()->after('listing_status');
            }
            if (! Schema::hasColumn('properties', 'furnishing')) {
                $table->string('furnishing', 60)->nullable()->after('possession_status');
            }
            if (! Schema::hasColumn('properties', 'contact_name')) {
                $table->string('contact_name', 120)->nullable()->after('rera_number');
            }
            if (! Schema::hasColumn('properties', 'contact_phone')) {
                $table->string('contact_phone', 40)->nullable()->after('contact_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            if (Schema::hasColumn('properties', 'user_id')) {
                $table->dropConstrainedForeignId('user_id');
            }
            foreach (['listed_by', 'furnishing', 'contact_name', 'contact_phone'] as $col) {
                if (Schema::hasColumn('properties', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
