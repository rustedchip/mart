<?php

namespace Tests\Feature;

use App\Models\InventoryProduct;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Support\Fixtures;
use Tests\TestCase;

class PurchaseOrderFlowTest extends TestCase
{
    use Fixtures;
    use RefreshDatabase;

    private function supplier(): Supplier
    {
        $s = new Supplier;
        $s->name = 'Acme Foods';
        $s->email = 'sales@acme.test';
        $s->is_active = true;
        $s->save();

        return $s;
    }

    private function sentOrder($admin, array $items): array
    {
        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/purchase-orders', [
            'supplier_id' => $this->supplier()->id,
            'items' => $items,
        ])->assertStatus(201);

        $id = $response->json('data.id');
        $this->actingAs($admin, 'sanctum')->putJson("/api/v1/purchase-orders/{$id}/send")->assertOk();

        return [$id, collect($response->json('data.items'))->pluck('id')->all()];
    }

    public function test_partial_receipts_update_stock_and_status(): void
    {
        $admin = $this->makeUser('admin');
        $product = $this->makeProduct('unit');
        [$poId, $lines] = $this->sentOrder($admin, [
            ['product_id' => $product->id, 'ordered_qty' => 10, 'estimated_unit_cost' => 1.2],
        ]);

        $this->actingAs($admin, 'sanctum')->postJson("/api/v1/purchase-orders/{$poId}/receive", [
            'items' => [['purchase_order_item_id' => $lines[0], 'received_qty' => 4, 'actual_unit_cost' => 1.25]],
        ])->assertStatus(201);

        $this->assertSame(4.0, StockService::forProduct($product->id));
        $this->assertSame('partially_received', PurchaseOrder::find($poId)->status);

        $this->actingAs($admin, 'sanctum')->postJson("/api/v1/purchase-orders/{$poId}/receive", [
            'items' => [['purchase_order_item_id' => $lines[0], 'received_qty' => 6, 'actual_unit_cost' => 1.25]],
        ])->assertStatus(201);

        $this->assertSame(10.0, StockService::forProduct($product->id));
        $this->assertSame('received', PurchaseOrder::find($poId)->status);
    }

    public function test_over_delivery_needs_confirmation(): void
    {
        $admin = $this->makeUser('admin');
        $product = $this->makeProduct('unit');
        [$poId, $lines] = $this->sentOrder($admin, [
            ['product_id' => $product->id, 'ordered_qty' => 10, 'estimated_unit_cost' => 1.2],
        ]);

        $this->actingAs($admin, 'sanctum')->postJson("/api/v1/purchase-orders/{$poId}/receive", [
            'items' => [['purchase_order_item_id' => $lines[0], 'received_qty' => 11, 'actual_unit_cost' => 1.25]],
        ])->assertStatus(422);

        $this->assertSame(0.0, StockService::forProduct($product->id));
    }

    public function test_new_weight_product_is_created_from_line_on_receipt(): void
    {
        $admin = $this->makeUser('admin');
        $category = $this->makeCategory();
        [$poId, $lines] = $this->sentOrder($admin, [
            ['name' => 'New Cheese', 'barcode' => 'NEWKG-1', 'category_id' => $category, 'selling_price' => 20, 'ordered_qty' => 5.5, 'estimated_unit_cost' => 9, 'sale_unit' => 'weight'],
        ]);

        $this->actingAs($admin, 'sanctum')->postJson("/api/v1/purchase-orders/{$poId}/receive", [
            'items' => [['purchase_order_item_id' => $lines[0], 'received_qty' => 2.25, 'actual_unit_cost' => 9]],
        ])->assertStatus(201);

        $product = InventoryProduct::where('barcode', 'NEWKG-1')->first();
        $this->assertNotNull($product);
        $this->assertSame('weight', $product->sale_unit);
        $this->assertSame(2.25, StockService::forProduct($product->id));
    }

    public function test_new_unit_product_rejects_fractional_receipt(): void
    {
        $admin = $this->makeUser('admin');
        $category = $this->makeCategory();
        [$poId, $lines] = $this->sentOrder($admin, [
            ['name' => 'New Eggs', 'barcode' => 'NEWUN-1', 'category_id' => $category, 'selling_price' => 3, 'ordered_qty' => 6, 'estimated_unit_cost' => 1],
        ]);

        $this->actingAs($admin, 'sanctum')->postJson("/api/v1/purchase-orders/{$poId}/receive", [
            'items' => [['purchase_order_item_id' => $lines[0], 'received_qty' => 2.5, 'actual_unit_cost' => 1]],
        ])->assertStatus(422);
    }

    public function test_regular_user_cannot_access_purchase_orders(): void
    {
        $user = $this->makeUser('user');

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/purchase-orders')->assertStatus(403);
    }
}
