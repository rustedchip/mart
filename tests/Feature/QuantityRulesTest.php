<?php

namespace Tests\Feature;

use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Support\Fixtures;
use Tests\TestCase;

class QuantityRulesTest extends TestCase
{
    use Fixtures;
    use RefreshDatabase;

    public function test_unit_products_accept_whole_numbers_only(): void
    {
        $p = $this->makeProduct('unit');
        $this->assertNull($p->quantityError(3));
        $this->assertSame('quantity-whole', $p->quantityError(1.5));
        $this->assertSame('quantity-positive', $p->quantityError(0));
    }

    public function test_weight_products_accept_three_decimals(): void
    {
        $p = $this->makeProduct('weight');
        $this->assertNull($p->quantityError(1.125));
        $this->assertSame('quantity-three-decimals', $p->quantityError(0.0005));
    }

    public function test_stock_keeps_decimals(): void
    {
        $p = $this->makeProduct('weight');
        $this->stockIn($p, 25.35);
        $this->stockIn($p, 10.125);
        $this->assertSame(35.475, StockService::forProduct($p->id));
    }
}
