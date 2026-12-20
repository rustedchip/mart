<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InventoryTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Support\Fixtures;
use Tests\TestCase;

class InvoicePricingTest extends TestCase
{
    use Fixtures;
    use RefreshDatabase;

    private function invoiceWith($list, $customer = null): Invoice
    {
        $admin = $this->makeUser('admin');
        $inv = new Invoice;
        $inv->active = 'yes';
        $inv->user = $admin->id;
        $inv->tax_porcentage = 0;
        $inv->subtotal = 0;
        $inv->tax = 0;
        $inv->total = 0;
        $inv->balance = 0;
        $inv->customer_id = $customer ? $customer->id : null;
        $inv->price_list_id = $list ? $list->id : null;
        $inv->save();

        return $inv;
    }

    public function test_switching_invoice_list_reprices_existing_and_future_lines(): void
    {
        $admin = $this->makeUser('admin');
        $product = $this->makeProduct('unit', 10);
        $this->stockIn($product, 50);
        $default = $this->makeList('Default', true);
        $card = $this->makeList('Card');
        $this->priceFor($default, $product, 9);
        $this->priceFor($card, $product, 8);
        $inv = $this->invoiceWith($default);

        $this->actingAs($admin, 'sanctum')->postJson("/api/v1/inventory/invoices/{$inv->id}/products/{$product->id}/sell", ['quantity' => 2])->assertStatus(201);
        $this->actingAs($admin, 'sanctum')->putJson("/api/v1/invoices/{$inv->id}/price-list", ['price_list_id' => $card->id])->assertOk();

        $this->assertSame(8.0, (float) InventoryTransaction::where('invoice_id', $inv->id)->value('selling_price'));
        $this->assertSame(16.0, (float) Invoice::find($inv->id)->total);

        $this->actingAs($admin, 'sanctum')->postJson("/api/v1/inventory/invoices/{$inv->id}/products/{$product->id}/sell", ['quantity' => 1])->assertStatus(201);
        $this->assertSame(8.0, (float) InventoryTransaction::where('invoice_id', $inv->id)->value('selling_price'));
    }

    public function test_regular_user_cannot_sell_on_paid_invoice(): void
    {
        $user = $this->makeUser('user');
        $product = $this->makeProduct('unit', 10);
        $this->stockIn($product, 10);
        $default = $this->makeList('Default', true);
        $inv = $this->invoiceWith($default);
        $inv->total = 10;
        $inv->balance = 0;
        $inv->save();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/inventory/invoices/{$inv->id}/products/{$product->id}/sell", ['quantity' => 1])
            ->assertStatus(403);
    }

    public function test_admin_list_change_on_paid_invoice_needs_confirmation(): void
    {
        $admin = $this->makeUser('admin');
        $product = $this->makeProduct('unit', 10);
        $this->stockIn($product, 10);
        $default = $this->makeList('Default', true);
        $card = $this->makeList('Card');
        $this->priceFor($default, $product, 9);
        $this->priceFor($card, $product, 8);
        $inv = $this->invoiceWith($default);
        $this->actingAs($admin, 'sanctum')->postJson("/api/v1/inventory/invoices/{$inv->id}/products/{$product->id}/sell", ['quantity' => 1])->assertStatus(201);
        $inv->refresh();
        $inv->balance = 0;
        $inv->save();

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/invoices/{$inv->id}/price-list", ['price_list_id' => $card->id])
            ->assertStatus(409)
            ->assertJsonPath('data.requires_confirmation', true);

        $this->assertSame(9.0, (float) InventoryTransaction::where('invoice_id', $inv->id)->value('selling_price'));

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/invoices/{$inv->id}/price-list", ['price_list_id' => $card->id, 'confirm' => true])
            ->assertOk();

        $this->assertSame(8.0, (float) InventoryTransaction::where('invoice_id', $inv->id)->value('selling_price'));
    }

    public function test_weight_product_sold_by_decimal_quantity_at_price_per_kg(): void
    {
        $admin = $this->makeUser('admin');
        $product = $this->makeProduct('weight', 12.5);
        $this->stockIn($product, 5);
        $default = $this->makeList('Default', true);
        $inv = $this->invoiceWith($default);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/inventory/invoices/{$inv->id}/products/{$product->id}/sell", ['quantity' => 1.25])
            ->assertStatus(201);

        $this->assertSame(15.63, round((float) Invoice::find($inv->id)->total, 2));
    }

    public function test_unit_product_rejects_fractional_sale(): void
    {
        $admin = $this->makeUser('admin');
        $product = $this->makeProduct('unit', 10);
        $this->stockIn($product, 5);
        $inv = $this->invoiceWith(null);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/inventory/invoices/{$inv->id}/products/{$product->id}/sell", ['quantity' => 1.5])
            ->assertStatus(422);
    }

    public function test_last_unit_cannot_be_sold_twice(): void
    {
        $admin = $this->makeUser('admin');
        $product = $this->makeProduct('unit', 10);
        $this->stockIn($product, 1);
        $inv = $this->invoiceWith(null);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/inventory/invoices/{$inv->id}/products/{$product->id}/sell", ['quantity' => 1])
            ->assertStatus(201);

        $other = $this->invoiceWith(null);
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/inventory/invoices/{$other->id}/products/{$product->id}/sell", ['quantity' => 1])
            ->assertStatus(422);
    }
}
