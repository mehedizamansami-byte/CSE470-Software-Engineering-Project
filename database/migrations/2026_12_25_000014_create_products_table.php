<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 13 & 21: seller product catalog with AI-generated descriptions and highlights.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 150);
            $table->string('sku', 60)->nullable();
            $table->string('category', 60)->default('Clothing & Apparel');
            $table->unsignedInteger('price')->default(0); // BDT
            $table->unsignedInteger('stock')->default(0);
            $table->text('description')->nullable();
            $table->json('highlights')->nullable();
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
