<?php

namespace App\Modules\SEO\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_metadata', function (Blueprint $table) {
            $table->id();
            $table->string('seoable_type');
            $table->string('seoable_id');
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('focus_keyword')->nullable();
            $table->string('canonical_url', 2048)->nullable();
            $table->boolean('robots_index')->nullable();
            $table->boolean('robots_follow')->nullable();
            $table->string('robots_directives')->nullable();
            $table->string('og_title')->nullable();
            $table->text('og_description')->nullable();
            $table->string('og_image', 2048)->nullable();
            $table->string('og_type')->nullable();
            $table->string('twitter_card')->nullable();
            $table->string('twitter_title')->nullable();
            $table->text('twitter_description')->nullable();
            $table->string('twitter_image', 2048)->nullable();
            $table->string('structured_data_type')->nullable();
            $table->boolean('breadcrumb_visible')->nullable();
            $table->boolean('sitemap_include')->nullable();
            $table->decimal('sitemap_priority', 2, 1)->nullable();
            $table->string('sitemap_changefreq')->nullable();
            $table->timestamps();

            $table->unique(['seoable_type', 'seoable_id']);
            $table->index('seoable_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_metadata');
    }
};
