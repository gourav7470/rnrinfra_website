<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $t) {
            $t->string('submission_key', 64)->nullable()->unique();
            $t->string('sector', 100)->nullable();
            $t->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::table('properties', function (Blueprint $t) {
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->string('sector', 100)->nullable()->index();
            $t->decimal('area_sqft', 14, 2)->nullable();
            $t->index(['is_active', 'city_id', 'category', 'price_numeric'], 'property_discovery');
            $t->index(['latitude', 'longitude']);
        });
        Schema::table('cities', function (Blueprint $t) {
            $t->string('country', 100)->default('India');
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
        });
        Schema::create('analytics_settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value');
        });
        Schema::create('analytics_sessions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('visitor_id')->index();
            $t->string('entry_page', 255);
            $t->string('current_page', 255);
            $t->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('selected_city_id')->nullable()->constrained('cities')->nullOnDelete();
            $t->string('device', 20);
            $t->string('source', 80)->default('direct');
            $t->string('medium', 80)->nullable();
            $t->string('campaign', 80)->nullable();
            $t->boolean('returning')->default(false);
            $t->unsignedInteger('engagement_seconds')->default(0);
            $t->timestamp('started_at')->index();
            $t->timestamp('last_activity_at')->index();
        });
        Schema::create('analytics_events', function (Blueprint $t) {
            $t->id();
            $t->uuid('event_id')->unique();
            $t->foreignUuid('session_id')->constrained('analytics_sessions')->cascadeOnDelete();
            $t->string('name', 50)->index();
            $t->string('page', 255);
            $t->unsignedInteger('engagement_seconds')->default(0);
            $t->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('selected_city_id')->nullable()->constrained('cities')->nullOnDelete();
            $t->timestamp('created_at')->index();
            $t->index(['session_id', 'name', 'property_id']);
            $t->index(['session_id', 'name', 'created_at'], 'analytics_journey');
        });
        Schema::create('analytics_lead_attribution', function (Blueprint $t) {
            $t->id();
            $t->foreignId('inquiry_id')->unique()->constrained('inquiries')->cascadeOnDelete();
            $t->foreignUuid('session_id')->nullable()->constrained('analytics_sessions')->nullOnDelete();
            $t->string('source', 80);
            $t->string('medium', 80)->nullable();
            $t->string('campaign', 80)->nullable();
            $t->string('landing_page', 255);
            $t->unsignedInteger('score')->default(0);
            $t->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('This additive migration retains analytics and CRM data. Disable feature flags and roll back code; do not roll back this migration.');
    }
};
