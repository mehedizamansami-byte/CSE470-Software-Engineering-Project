<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Features 15 & 22: social comment sentiment, competitor tracking, and post engagement history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('post_id')->nullable()->constrained('posts')->nullOnDelete();
            $table->string('author_name', 100);
            $table->string('platform', 20)->default('facebook');
            $table->text('body');
            $table->string('sentiment', 20)->default('neutral'); // positive | neutral | negative
            $table->unsignedTinyInteger('confidence')->default(80);
            $table->timestamp('commented_at')->nullable();
            $table->timestamps();
        });

        Schema::create('competitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('page_url')->nullable();
            $table->string('category', 80)->nullable();
            $table->unsignedInteger('followers')->default(0);
            $table->decimal('avg_engagement_rate', 5, 2)->default(0);
            $table->unsignedTinyInteger('posts_per_week')->default(3);
            $table->string('price_tier', 40)->default('Mid-range');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('post_engagements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('post_id')->nullable()->constrained('posts')->nullOnDelete();
            $table->string('platform', 20)->default('facebook');
            $table->unsignedTinyInteger('day_of_week'); // 0 = Sun ... 6 = Sat
            $table->unsignedTinyInteger('hour'); // 0 ... 23
            $table->unsignedInteger('likes')->default(0);
            $table->unsignedInteger('comments')->default(0);
            $table->unsignedInteger('shares')->default(0);
            $table->unsignedInteger('reach')->default(0);
            $table->unsignedInteger('engagement_score')->default(0);
            $table->timestamp('recorded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_engagements');
        Schema::dropIfExists('competitors');
        Schema::dropIfExists('social_comments');
    }
};
