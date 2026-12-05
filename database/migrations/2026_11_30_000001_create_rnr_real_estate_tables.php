<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'is_admin')) {
                $table->boolean('is_admin')->default(false)->after('email');
            }
        });

        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->string('state', 100)->nullable();
            $table->string('tagline', 255)->nullable();
            $table->string('image', 255)->nullable();
            $table->boolean('is_featured')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->string('slug', 255)->unique();
            $table->foreignId('city_id')->constrained('cities')->cascadeOnDelete();
            $table->string('locality', 255)->nullable();
            $table->string('pincode', 20)->nullable();
            $table->string('category', 50)->index(); // commercial, residential, studio
            $table->string('sub_type', 120)->nullable(); // High-Street Retail, Ultra-Luxury High-Rise, etc.
            $table->string('listing_status', 50)->default('for_sale')->index(); // for_sale, for_lease, new_launch, ready_to_move
            $table->string('possession_status', 100)->default('Under Construction');
            $table->string('builder_name', 120)->nullable()->index();
            $table->string('rera_number', 120)->nullable();
            $table->unsignedBigInteger('price_numeric')->nullable()->index();
            $table->string('price_display', 100)->default('On Request');
            $table->string('area_display', 100)->nullable();
            $table->string('config_badge', 120)->nullable();
            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();
            $table->json('highlights')->nullable();
            $table->json('amenities')->nullable();
            $table->json('location_distances')->nullable();
            $table->string('featured_image', 255)->nullable();
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_studio')->default(false)->index();
            $table->boolean('is_rera_verified')->default(true);
            $table->boolean('is_active')->default(true)->index();
            $table->integer('sort_order')->default(0);
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamps();
        });

        Schema::create('property_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('image_path', 255);
            $table->string('caption', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->string('name', 120);
            $table->string('phone', 40);
            $table->string('email', 150)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('category', 120)->nullable();
            $table->string('budget', 100)->nullable();
            $table->text('message')->nullable();
            $table->string('source', 60)->default('contact_page'); // contact_page, property_detail, callback_modal
            $table->string('status', 40)->default('new')->index(); // new, contacted, site_visit, closed
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email', 150)->unique();
            $table->string('phone', 40)->nullable();
            $table->string('source', 60)->default('footer');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->string('slug', 255)->unique();
            $table->string('category', 100)->default('Real Estate Insights');
            $table->text('excerpt')->nullable();
            $table->longText('content');
            $table->string('featured_image', 255)->nullable();
            $table->string('author_name', 100)->default('RNR Research Desk');
            $table->date('published_at')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->string('slug', 255)->unique();
            $table->string('hero_pill', 120)->nullable();
            $table->text('hero_subtitle')->nullable();
            $table->longText('content');
            $table->string('meta_title', 255)->nullable();
            $table->text('meta_description')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->longText('value')->nullable();
            $table->string('group', 60)->default('general');
            $table->string('label', 150)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
        Schema::dropIfExists('pages');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('subscribers');
        Schema::dropIfExists('inquiries');
        Schema::dropIfExists('property_images');
        Schema::dropIfExists('properties');
        Schema::dropIfExists('cities');
    }
};
