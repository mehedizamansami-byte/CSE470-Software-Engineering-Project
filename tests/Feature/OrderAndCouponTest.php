<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Feature 18 (Order & customer management) and Feature 20 (Coupon & discount codes). */
class OrderAndCouponTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_order_from_catalog_track_statuses_pdf_and_confirmation(): void
    {
        $seller = User::factory()->create();
        $product = $seller->products()->create([
            'name' => 'Cotton Panjabi',
            'category' => 'Clothing & Apparel',
            'price' => 1500,
            'stock' => 10,
        ]);

        $this->actingAs($seller)->post('/orders', [
            'customer_name' => 'Nusrat Jahan',
            'customer_phone' => '01712345678',
            'customer_city' => 'Dhaka',
            'customer_address' => 'Road 5, Dhanmondi',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'delivery_fee' => 80,
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame(3000, $order->subtotal);
        $this->assertSame(3080, $order->total);
        $this->assertSame(8, $product->fresh()->stock);

        // Confirmation message & WhatsApp link present on order detail page.
        $this->actingAs($seller)->get("/orders/{$order->id}")
            ->assertOk()
            ->assertSee($order->order_no)
            ->assertSee('Confirm via Messenger / WhatsApp')
            ->assertSee('https://wa.me/8801712345678');

        // Printable invoice and PDF invoice download.
        $this->actingAs($seller)->get("/orders/{$order->id}/invoice")->assertOk()->assertSee('3,080');
        $this->actingAs($seller)->get("/orders/{$order->id}/invoice/pdf")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // Walk statuses and cancel to verify stock restoration.
        foreach (['confirmed', 'packed', 'shipped', 'delivered'] as $status) {
            $this->actingAs($seller)->put("/orders/{$order->id}/status", ['status' => $status])->assertSessionHas('success');
            $this->assertSame($status, $order->fresh()->status);
        }

        $this->actingAs($seller)->put("/orders/{$order->id}/status", ['status' => 'cancelled'])->assertSessionHas('success');
        $this->assertSame(10, $product->fresh()->stock);

        // Customer detail shows order history.
        $customer = Customer::firstOrFail();
        $this->actingAs($seller)->get("/customers/{$customer->id}")->assertOk()->assertSee($order->order_no);
    }

    public function test_coupon_crud_validation_edge_cases_and_revenue_tracking(): void
    {
        $seller = User::factory()->create();
        $product = $seller->products()->create([
            'name' => 'Silk Saree',
            'category' => 'Saree & Ethnic Wear',
            'price' => 2000,
            'stock' => 20,
        ]);

        // Percentage coupon with min order 1500 and usage limit 1.
        $this->actingAs($seller)->post('/coupons', [
            'code' => 'eid15',
            'type' => 'percentage',
            'value' => 15,
            'min_order_value' => 1500,
            'usage_limit' => 1,
            'expires_at' => now()->addDays(10)->format('Y-m-d\TH:i'),
            'is_active' => 1,
        ])->assertRedirect(route('coupons.index'));

        // Expired coupon.
        $seller->coupons()->create([
            'code' => 'OLD50',
            'type' => 'fixed',
            'value' => 50,
            'expires_at' => now()->subDay(),
            'is_active' => true,
        ]);

        // Live validation checks.
        $this->actingAs($seller)->postJson('/coupons/validate', ['code' => 'OLD50', 'subtotal' => 2000])->assertStatus(422);
        $this->actingAs($seller)->postJson('/coupons/validate', ['code' => 'EID15', 'subtotal' => 1000])->assertStatus(422);
        $this->actingAs($seller)->postJson('/coupons/validate', ['code' => 'EID15', 'subtotal' => 2000])
            ->assertOk()
            ->assertJsonPath('discount', 300);

        // Apply EID15 to an order.
        $this->actingAs($seller)->post('/orders', [
            'customer_name' => 'Tariqul Islam',
            'customer_phone' => '01811223344',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'delivery_fee' => 100,
            'coupon_code' => 'EID15',
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $coupon = Coupon::where('code', 'EID15')->firstOrFail();

        $this->assertSame(300, $order->discount_amount);
        $this->assertSame(1800, $order->total); // 2000 - 300 + 100
        $this->assertSame(1, $coupon->used_count);

        // Usage limit now reached -> second order with EID15 rejected.
        $this->actingAs($seller)->post('/orders', [
            'customer_name' => 'Second Buyer',
            'customer_phone' => '01911223344',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'delivery_fee' => 0,
            'coupon_code' => 'EID15',
        ])->assertSessionHasErrors('coupon_code');

        // Coupons index tracks revenue per code.
        $this->actingAs($seller)->get('/coupons')
            ->assertOk()
            ->assertSee('EID15')
            ->assertSee('1,800')
            ->assertSee('Limit reached');
    }

    public function test_orders_and_coupons_enforce_workspace_isolation(): void
    {
        $seller = User::factory()->create();
        $other = User::factory()->create();

        $coupon = $seller->coupons()->create(['code' => 'PRIV10', 'type' => 'fixed', 'value' => 100]);
        $this->actingAs($other)->get("/coupons/{$coupon->id}/edit")->assertNotFound();

        // Duplicate product lines in one order cannot bypass total stock limit.
        $prod = $seller->products()->create(['name' => 'Limited Shawl', 'category' => 'Other', 'price' => 900, 'stock' => 5]);
        $this->actingAs($seller)->post('/orders', [
            'customer_name' => 'Oversell Check',
            'customer_phone' => '01700001111',
            'items' => [
                ['product_id' => $prod->id, 'quantity' => 3],
                ['product_id' => $prod->id, 'quantity' => 3],
            ],
            'delivery_fee' => 60,
        ])->assertSessionHasErrors('items');
        $this->assertSame(5, $prod->fresh()->stock);
    }
}
