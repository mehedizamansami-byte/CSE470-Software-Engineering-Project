<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 12: preset and custom banner templates for social media and promos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banner_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 120);
            $table->string('category', 40)->default('facebook_post');
            $table->unsignedSmallInteger('width')->default(1080);
            $table->unsignedSmallInteger('height')->default(1080);
            $table->boolean('is_preset')->default(false);
            $table->json('config');
            $table->timestamps();
        });

        $now = now();
        $presets = [
            [
                'name' => 'Eid Festive Mega Sale',
                'category' => 'promo',
                'width' => 1080,
                'height' => 1080,
                'config' => [
                    'headline' => 'EID MEGA SALE',
                    'subheadline' => 'Up to 30% OFF on Handpicked Festive Wear',
                    'cta' => 'Inbox to Order Now',
                    'badge_text' => 'LIMITED TIME',
                    'bg_color' => '#0F3D3E',
                    'accent_color' => '#E9B44C',
                    'text_color' => '#FFFFFF',
                    'font_family' => 'Playfair Display',
                    'layout' => 'centered',
                    'bg_image_path' => null,
                ],
            ],
            [
                'name' => 'Facebook Shop Cover — Clean Studio',
                'category' => 'facebook_cover',
                'width' => 1200,
                'height' => 630,
                'config' => [
                    'headline' => 'Your Brand, Elevated',
                    'subheadline' => 'Nationwide Cash-on-Delivery Across Bangladesh',
                    'cta' => 'Shop the Collection',
                    'badge_text' => 'NEW SEASON',
                    'bg_color' => '#121535',
                    'accent_color' => '#6366F1',
                    'text_color' => '#FFFFFF',
                    'font_family' => 'Poppins',
                    'layout' => 'split',
                    'bg_image_path' => null,
                ],
            ],
            [
                'name' => 'Flash Deal Square Post',
                'category' => 'facebook_post',
                'width' => 1080,
                'height' => 1080,
                'config' => [
                    'headline' => '24-HOUR FLASH DEAL',
                    'subheadline' => 'Free Dhaka Delivery on Orders Over BDT 1,500',
                    'cta' => 'Comment "Order"',
                    'badge_text' => 'TODAY ONLY',
                    'bg_color' => '#E63946',
                    'accent_color' => '#F1C40F',
                    'text_color' => '#FFFFFF',
                    'font_family' => 'Montserrat',
                    'layout' => 'bold',
                    'bg_image_path' => null,
                ],
            ],
            [
                'name' => 'Instagram Minimal Product Launch',
                'category' => 'instagram_post',
                'width' => 1080,
                'height' => 1080,
                'config' => [
                    'headline' => 'New Arrival',
                    'subheadline' => 'Crafted with breathable cotton for everyday comfort',
                    'cta' => 'DM for Details',
                    'badge_text' => 'JUST LANDED',
                    'bg_color' => '#FAF7F0',
                    'accent_color' => '#B5651D',
                    'text_color' => '#1F2433',
                    'font_family' => 'Lora',
                    'layout' => 'minimal',
                    'bg_image_path' => null,
                ],
            ],
            [
                'name' => 'Vertical Story — Weekend Offer',
                'category' => 'story',
                'width' => 1080,
                'height' => 1920,
                'config' => [
                    'headline' => 'WEEKEND SPECIAL',
                    'subheadline' => 'Buy 2 Get Free Delivery Anywhere in BD',
                    'cta' => 'Swipe / Message Us',
                    'badge_text' => 'FRI–SAT',
                    'bg_color' => '#4F46E5',
                    'accent_color' => '#22D3EE',
                    'text_color' => '#FFFFFF',
                    'font_family' => 'Poppins',
                    'layout' => 'centered',
                    'bg_image_path' => null,
                ],
            ],
            [
                'name' => 'Pohela Boishakh Heritage Banner',
                'category' => 'promo',
                'width' => 1200,
                'height' => 630,
                'config' => [
                    'headline' => 'শুভ নববর্ষ ১৪৩৩',
                    'subheadline' => 'বৈশাখী নতুন কালেকশনে বিশেষ ছাড়',
                    'cta' => 'এখনই ইনবক্স করুন',
                    'badge_text' => 'BOISHAKH EDIT',
                    'bg_color' => '#8B1E3F',
                    'accent_color' => '#F4C430',
                    'text_color' => '#FFFDF8',
                    'font_family' => 'Hind Siliguri',
                    'layout' => 'split',
                    'bg_image_path' => null,
                ],
            ],
        ];

        foreach ($presets as $preset) {
            DB::table('banner_templates')->insert([
                'seller_id' => null,
                'created_by' => null,
                'name' => $preset['name'],
                'category' => $preset['category'],
                'width' => $preset['width'],
                'height' => $preset['height'],
                'is_preset' => true,
                'config' => json_encode($preset['config']),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('banner_templates');
    }
};
