<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Feature 13 (Product catalog) and Feature 21 (AI product description writer). */
class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_crud_filtering_and_workspace_isolation(): void
    {
        $seller = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($seller)->get('/products')->assertOk();
        $this->actingAs($seller)->get('/products/create')->assertOk();

        $this->actingAs($seller)->post('/products', [
            'name' => 'Handloom Cotton Panjabi',
            'sku' => 'PNJ-01',
            'category' => 'Clothing & Apparel',
            'price' => 1850,
            'stock' => 20,
            'description' => 'Breathable summer panjabi.',
            'highlights_text' => "100% pure cotton\nNationwide delivery",
            'is_active' => 1,
        ])->assertRedirect(route('products.index'));

        $product = Product::firstOrFail();
        $this->assertSame(['100% pure cotton', 'Nationwide delivery'], $product->highlights);

        $this->actingAs($other)->get("/products/{$product->id}/edit")->assertNotFound();

        $this->actingAs($seller)->get('/products?category=Clothing+%26+Apparel')->assertOk()->assertSee('Handloom Cotton Panjabi');

        $this->actingAs($seller)->put("/products/{$product->id}", [
            'name' => 'Premium Eid Panjabi',
            'sku' => 'PNJ-01',
            'category' => 'Clothing & Apparel',
            'price' => 2100,
            'stock' => 15,
            'is_active' => 1,
        ])->assertRedirect(route('products.index'));

        $this->assertSame(2100, $product->fresh()->price);

        $this->actingAs($seller)->delete("/products/{$product->id}")->assertRedirect(route('products.index'));
        $this->assertSame(0, Product::count());
    }

    public function test_bulk_csv_upload_and_sample_download(): void
    {
        $seller = User::factory()->create();

        $this->actingAs($seller)->get('/products/import/sample')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = "name,sku,category,price,stock,description,highlights\n"
            ."Cotton Saree,SR-1,Saree & Ethnic Wear,2600,8,Soft cotton saree,Lightweight | Dhaka delivery\n"
            ."Broken Row,BR-1,Other,not-a-price,2,Invalid,\n"
            ."Leather Tote,BG-3,Footwear & Bags,1950,5,Handmade tote,Spacious | Durable\n";

        $file = UploadedFile::fake()->createWithContent('products.csv', $csv);

        $this->actingAs($seller)->post('/products/import', ['csv_file' => $file])
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success');

        $this->assertSame(2, $seller->products()->count());
        $this->assertDatabaseHas('products', ['name' => 'Cotton Saree', 'price' => 2600]);
        $this->assertDatabaseHas('products', ['name' => 'Leather Tote', 'stock' => 5]);
    }

    public function test_ai_product_description_from_keywords_or_photo_and_save_into_product(): void
    {
        Storage::fake('uploads');
        $seller = User::factory()->credits(4)->create();
        $product = $seller->products()->create([
            'name' => 'Draft Saree',
            'category' => 'Saree & Ethnic Wear',
            'price' => 3200,
            'stock' => 10,
        ]);

        // Generate from keywords in Bangla and save directly into the product.
        $res = $this->actingAs($seller)->postJson('/products/ai-description', [
            'keywords' => 'জামদানি শাড়ি, উৎসব স্পেশাল',
            'product_id' => $product->id,
            'tone' => 'festive',
            'language' => 'bn',
            'save_to_product' => 1,
        ])->assertOk()
            ->assertJsonPath('credits', 2)
            ->assertJsonPath('saved', true)
            ->json();

        $this->assertStringContainsString('জামদানি শাড়ি', $res['title']);
        $this->assertSame($res['description'], $product->fresh()->description);

        // Generate from a photo alone (no keywords) in English.
        $photo = UploadedFile::fake()->create('blue-cotton-panjabi.jpg', 120, 'image/jpeg');
        $this->actingAs($seller)->post('/products/ai-description', [
            'photo' => $photo,
            'tone' => 'friendly',
            'language' => 'en',
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('credits', 0);

        // Insufficient credits returns 402.
        $this->actingAs($seller)->postJson('/products/ai-description', [
            'keywords' => 'Another product',
            'tone' => 'friendly',
            'language' => 'en',
        ])->assertStatus(402);
    }

    public function test_content_manager_auto_pulls_product_data_into_caption_prompt(): void
    {
        $seller = User::factory()->create();
        $product = $seller->products()->create([
            'name' => 'Muslin Saree Gold',
            'category' => 'Saree & Ethnic Wear',
            'price' => 4500,
            'stock' => 6,
            'highlights' => ['Pure muslin', 'Handloom'],
        ]);

        $this->actingAs($seller)->get("/posts/create?product={$product->id}")
            ->assertOk()
            ->assertSee('Muslin Saree Gold')
            ->assertSee('BDT 4,500');
    }

    public function test_collaborator_requires_products_permission(): void
    {
        $seller = User::factory()->create();
        $staff = User::factory()->role('collaborator')->create();
        TeamMember::create([
            'seller_id' => $seller->id,
            'user_id' => $staff->id,
            'email' => $staff->email,
            'permissions' => ['content'],
            'status' => 'active',
        ]);

        $this->actingAs($staff)->get('/products')->assertForbidden();
    }
}
