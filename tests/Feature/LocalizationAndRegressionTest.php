<?php

namespace Tests\Feature;

use App\Models\BannerTemplate;
use App\Models\BrandKit;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\MarketplaceJob;
use App\Models\Order;
use App\Models\Post;
use App\Models\Product;
use App\Models\SupportTicket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Feature 19 (Bangla language support) plus full 22-feature seeder & route smoke regression. */
class LocalizationAndRegressionTest extends TestCase
{
    use RefreshDatabase;
    public function test_unsupported_locale_does_not_change_saved_bangla_preference(): void
    {
        $seller = User::factory()->create(['locale' => 'bn']);

        $this->actingAs($seller)
            ->from('/dashboard')
            ->post('/locale', ['locale' => 'fr'])
            ->assertRedirect('/dashboard')
            ->assertSessionHasErrors('locale');

        $this->assertSame('bn', $seller->fresh()->locale);
    }
    public function test_english_and_bangla_toggle_persists_to_user_profile_and_renders_bangla_labels(): void
    {
        $seller = User::factory()->create();

        $this->actingAs($seller)->get('/dashboard')->assertOk()->assertSee('Dashboard')->assertSee('Brand kits');

        // Switch to Bangla via topbar /locale endpoint.
        $this->actingAs($seller)->post('/locale', ['locale' => 'bn'])->assertRedirect();
        $this->assertSame('bn', $seller->fresh()->locale);

        $this->actingAs($seller->fresh())->get('/dashboard')
            ->assertOk()
            ->assertSee('ড্যাশবোর্ড')
            ->assertSee('ব্র্যান্ড কিট')
            ->assertSee('পণ্য ক্যাটালগ')
            ->assertSee('অর্ডার সমূহ');

        $this->actingAs($seller->fresh())->get('/seo')->assertOk()->assertSee('হ্যাশট্যাগ ও এসইও জেনারেটর');
        $this->actingAs($seller->fresh())->get('/products')->assertOk()->assertSee('পণ্য ক্যাটালগ');
        $this->actingAs($seller->fresh())->get('/orders')->assertOk()->assertSee('অর্ডার ম্যানেজমেন্ট');
        $this->actingAs($seller->fresh())->get('/analytics')->assertOk()->assertSee('সেলার অ্যানালিটিক্স ড্যাশবোর্ড');
        $this->actingAs($seller->fresh())->get('/best-times')->assertOk()->assertSee('পোস্ট করার সেরা সময়');

        // Switch back to English via Account settings profile form.
        $this->actingAs($seller->fresh())->put('/account', [
            'name' => $seller->name,
            'email' => $seller->email,
            'locale' => 'en',
        ])->assertSessionHas('success');

        $this->assertSame('en', $seller->fresh()->locale);
        $this->actingAs($seller->fresh())->get('/dashboard')->assertOk()->assertSee('Dashboard');
    }

    public function test_database_seeder_is_idempotent_and_all_22_feature_pages_render_for_roles(): void
    {
        $this->seed(DatabaseSeeder::class);
        // Running seeder a second time must stay clean and idempotent.
        $this->seed(DatabaseSeeder::class);

        $seller = User::where('email', 'seller@brandbondhu.test')->firstOrFail();
        $collaborator = User::where('email', 'collaborator@brandbondhu.test')->firstOrFail();
        $designer = User::where('email', 'designer@brandbondhu.test')->firstOrFail();
        $admin = User::where('email', 'admin@brandbondhu.test')->firstOrFail();

        $kit = BrandKit::firstOrFail();
        $post = Post::firstOrFail();
        $banner = BannerTemplate::where('is_preset', false)->firstOrFail();
        $product = Product::firstOrFail();
        $order = Order::firstOrFail();
        $customer = Customer::firstOrFail();
        $coupon = Coupon::firstOrFail();
        $job = MarketplaceJob::firstOrFail();
        $ticket = SupportTicket::where('user_id', $seller->id)->firstOrFail();

        $sellerRoutes = [
            '/dashboard', '/shop', '/team', '/team/audit-log', '/billing', '/billing/transactions',
            '/notifications', '/brand-kits', '/brand-kits/create', "/brand-kits/{$kit->id}", "/brand-kits/{$kit->id}/edit",
            '/style-guides', "/brand-kits/{$kit->id}/style-guide",
            '/posts', '/posts/create', "/posts/{$post->id}/edit",
            '/seo', '/banners', '/banners/create', "/banners/{$banner->id}/edit",
            '/products', '/products/create', '/products/import', "/products/{$product->id}/edit",
            '/orders', '/orders/create', "/orders/{$order->id}", "/orders/{$order->id}/invoice",
            '/customers', "/customers/{$customer->id}",
            '/coupons', '/coupons/create', "/coupons/{$coupon->id}/edit",
            '/analytics', '/best-times',
            '/marketplace/designers', "/designers/{$designer->id}", '/marketplace/jobs', '/marketplace/jobs/create', "/marketplace/jobs/{$job->id}",
            '/support', "/support/tickets/{$ticket->id}", '/account',
        ];
        foreach ($sellerRoutes as $uri) {
            $this->actingAs($seller)->get($uri)->assertOk();
        }

        // Verify downloadable PDF and CSV exports on seeded data.
        $this->actingAs($seller)->get("/brand-kits/{$kit->id}/style-guide/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($seller)->get("/orders/{$order->id}/invoice/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($seller)->get('/products/import/sample')->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        // Verify JWT API login & /api/me on seeded account.
        $token = $this->postJson('/api/login', ['email' => 'seller@brandbondhu.test', 'password' => 'password123'])
            ->assertOk()->json('access_token');
        $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/me')->assertOk()->assertJsonPath('user.role', 'seller');

        foreach (['/dashboard', '/brand-kits', '/posts', '/seo', '/banners', '/products', '/orders', '/support'] as $uri) {
            $this->actingAs($collaborator)->get($uri)->assertOk();
        }

        foreach (['/dashboard', '/portfolio', '/marketplace/designers', '/marketplace/jobs', '/support', '/account'] as $uri) {
            $this->actingAs($designer)->get($uri)->assertOk();
        }

        foreach (['/dashboard', '/admin/analytics', '/admin/users', '/admin/roles', '/admin/plans', '/admin/disputes', '/admin/tickets', '/admin/faqs', '/support'] as $uri) {
            $this->actingAs($admin)->get($uri)->assertOk();
        }
    }
}
