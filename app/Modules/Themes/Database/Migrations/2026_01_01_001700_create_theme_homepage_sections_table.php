<?php

namespace App\Modules\Themes\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('theme_homepage_sections', function (Blueprint $table) {
            $table->id();
            $table->string('theme_slug')->index();
            $table->string('section_key');
            $table->string('section_type');
            $table->json('published_content')->nullable();
            $table->json('draft_content')->nullable();
            $table->boolean('published_enabled')->default(false);
            $table->boolean('draft_enabled')->default(false);
            $table->integer('published_order')->default(0);
            $table->integer('draft_order')->default(0);
            $table->timestamps();

            $table->unique(['theme_slug', 'section_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('theme_homepage_sections');
    }
};
