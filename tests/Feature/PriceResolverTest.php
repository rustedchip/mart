<?php

namespace Tests\Feature;

use App\Services\PriceResolver;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Support\Fixtures;
use Tests\TestCase;

class PriceResolverTest extends TestCase
{
    use Fixtures;
    use RefreshDatabase;

    public function test_customer_without_list_pays_default_list_price(): void
    {
        $product = $this->makeProduct('unit', 10);
        $default = $this->makeList('Default', true);
        $this->priceFor($default, $product, 9);

        $price = app(PriceResolver::class)->resolve($product, $this->makeCustomer());

        $this->assertSame(9.0, $price['price']);
    }

    public function test_customer_list_overrides_default(): void
    {
        $product = $this->makeProduct('unit', 10);
        $default = $this->makeList('Default', true);
        $card = $this->makeList('Card');
        $this->priceFor($default, $product, 9);
        $this->priceFor($card, $product, 8);

        $price = app(PriceResolver::class)->resolve($product, $this->makeCustomer($card->id));

        $this->assertSame(8.0, $price['price']);
        $this->assertSame($card->id, $price['price_list_id']);
    }

    public function test_inactive_customer_list_falls_back_to_default(): void
    {
        $product = $this->makeProduct('unit', 10);
        $default = $this->makeList('Default', true);
        $card = $this->makeList('Card');
        $card->is_active = false;
        $card->save();
        $this->priceFor($default, $product, 9);
        $this->priceFor($card, $product, 8);

        $price = app(PriceResolver::class)->resolve($product, $this->makeCustomer($card->id));

        $this->assertSame(9.0, $price['price']);
    }

    public function test_price_outside_date_window_is_ignored(): void
    {
        $product = $this->makeProduct('unit', 10);
        $default = $this->makeList('Default', true);
        $this->priceFor($default, $product, 5, '2999-01-01', null);

        $price = app(PriceResolver::class)->resolve($product, null, Carbon::parse('2026-01-01'));

        $this->assertSame(10.0, $price['price']);
    }

    public function test_no_list_and_no_price_uses_standard_selling_price(): void
    {
        $product = $this->makeProduct('unit', 12.5);

        $price = app(PriceResolver::class)->resolve($product, null);

        $this->assertSame(12.5, $price['price']);
        $this->assertSame('standard', $price['source']);
    }
}
