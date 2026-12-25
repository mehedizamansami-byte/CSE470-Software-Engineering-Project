<?php

namespace Tests\Feature;

use App\Models\BannerTemplate;
use App\Models\HashtagTemplate;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Feature 11 (Hashtag & SEO generator) and Feature 12 (Banner & template editor). */
class SeoAndBannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_generate_seo_and_hashtags_in_english_and_bangla_with_credits(): void
    {
        $seller = User::factory()->credits(2)->create();

        $this->actingAs($seller)->get('/seo')->assertOk();

        $this->actingAs($seller)->postJson('/seo/generate', [
            'topic' => 'Eid Cotton Panjabi',
            'industry' => 'Fashion & Clothing',
            'platform' => 'facebook',
            'language' => 'en',
            'keywords' => 'handloom, dhaka',
        ])->assertOk()
            ->assertJsonStructure(['hashtags', 'seo_title', 'seo_description', 'seo_keywords', 'credits'])
            ->assertJsonPath('credits', 1);

        $bn = $this->actingAs($seller)->postJson('/seo/generate', [
            'topic' => 'ঈদ পাঞ্জাবি',
            'platform' => 'instagram',
            'language' => 'bn',
        ])->assertOk()->assertJsonPath('credits', 0)->json();

        $this->assertStringContainsString('ঈদ পাঞ্জাবি', $bn['seo_title']);

        $this->actingAs($seller)->postJson('/seo/generate', [
            'topic' => 'Out of credits test',
            'platform' => 'website',
            'language' => 'en',
        ])->assertStatus(402);
    }

    public function test_hashtag_template_crud_and_workspace_isolation(): void
    {
        $seller = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($seller)->post('/seo/templates', [
            'name' => 'Eid Collection Tags',
            'category' => 'Fashion & Clothing',
            'language' => 'en',
            'hashtags' => '#EidCollection #DhakaStyle',
            'seo_title' => 'Eid Collection Bangladesh',
            'seo_description' => 'Shop Eid outfits online.',
            'seo_keywords' => 'eid, panjabi',
        ])->assertRedirect(route('seo.index'));

        $tpl = HashtagTemplate::firstOrFail();

        $this->actingAs($other)->put("/seo/templates/{$tpl->id}", [
            'name' => 'Hacked', 'language' => 'en', 'hashtags' => '#No',
        ])->assertNotFound();

        $this->actingAs($seller)->put("/seo/templates/{$tpl->id}", [
            'name' => 'Updated Eid Tags',
            'category' => 'Fashion & Clothing',
            'language' => 'bn',
            'hashtags' => '#ঈদকালেকশন #বাংলাদেশিশপ',
        ])->assertRedirect(route('seo.index'));

        $this->assertSame('Updated Eid Tags', $tpl->fresh()->name);
        $this->assertSame('bn', $tpl->fresh()->language);

        $this->actingAs($seller)->delete("/seo/templates/{$tpl->id}")->assertRedirect(route('seo.index'));
        $this->assertSame(0, HashtagTemplate::count());
    }

    public function test_browse_presets_and_crud_custom_banners(): void
    {
        $seller = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($seller)->get('/banners')->assertOk()->assertSee('Eid Festive Mega Sale');

        $preset = BannerTemplate::where('is_preset', true)->firstOrFail();
        $this->actingAs($seller)->get("/banners/create?preset={$preset->id}")->assertOk();

        // System presets cannot be edited or deleted directly.
        $this->actingAs($seller)->get("/banners/{$preset->id}/edit")->assertForbidden();
        $this->actingAs($seller)->delete("/banners/{$preset->id}")->assertForbidden();

        $this->actingAs($seller)->post('/banners', [
            'name' => 'Flash Sale Square',
            'category' => 'facebook_post',
            'width' => 1080,
            'height' => 1080,
            'headline' => '50% OFF TONIGHT',
            'subheadline' => 'Free Dhaka delivery',
            'cta' => 'Inbox Now',
            'badge_text' => 'FLASH',
            'bg_color' => '#4F46E5',
            'accent_color' => '#F59E0B',
            'text_color' => '#FFFFFF',
            'font_family' => 'Poppins',
            'layout' => 'centered',
        ])->assertRedirect();

        $banner = BannerTemplate::where('is_preset', false)->firstOrFail();
        $this->assertSame('50% OFF TONIGHT', $banner->cfg('headline'));

        $this->actingAs($other)->get("/banners/{$banner->id}/edit")->assertNotFound();

        $this->actingAs($seller)->put("/banners/{$banner->id}", [
            'name' => 'Flash Sale Updated',
            'category' => 'promo',
            'width' => 1200,
            'height' => 630,
            'headline' => 'MEGA OFFER',
            'subheadline' => 'All Bangladesh',
            'cta' => 'Order Now',
            'badge_text' => 'HOT',
            'bg_color' => '#121535',
            'accent_color' => '#22D3EE',
            'text_color' => '#FFFFFF',
            'font_family' => 'Montserrat',
            'layout' => 'split',
        ])->assertRedirect(route('banners.edit', $banner));

        $this->assertSame('MEGA OFFER', $banner->fresh()->cfg('headline'));

        $this->actingAs($seller)->delete("/banners/{$banner->id}")->assertRedirect(route('banners.index'));
        $this->assertSame(0, BannerTemplate::where('is_preset', false)->count());
    }

    public function test_collaborator_permissions_apply_to_seo_and_banners(): void
    {
        $seller = User::factory()->create();
        $staff = User::factory()->role('collaborator')->create();
        TeamMember::create([
            'seller_id' => $seller->id,
            'user_id' => $staff->id,
            'email' => $staff->email,
            'permissions' => ['seo'],
            'status' => 'active',
        ]);

        $this->actingAs($staff)->get('/seo')->assertOk();
        $this->actingAs($staff)->get('/banners')->assertForbidden();
    }
}
