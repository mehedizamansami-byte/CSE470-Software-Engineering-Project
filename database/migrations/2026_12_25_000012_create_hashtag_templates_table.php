<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 11: saved hashtag and SEO templates per seller workspace.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hashtag_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 120);
            $table->string('category', 60)->nullable();
            $table->string('language', 5)->default('en');
            $table->text('hashtags');
            $table->string('seo_title', 160)->nullable();
            $table->text('seo_description')->nullable();
            $table->text('seo_keywords')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hashtag_templates');
    }
};
