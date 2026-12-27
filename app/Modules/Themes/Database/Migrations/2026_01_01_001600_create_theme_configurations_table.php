<?php

namespace App\Modules\Themes\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('theme_configurations', function (Blueprint $table) {
            $table->id();
            $table->string('theme_slug')->unique();
            $table->json('published_settings')->nullable();
            $table->json('draft_settings')->nullable();
            $table->string('schema_version')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('theme_configurations');
    }
};
