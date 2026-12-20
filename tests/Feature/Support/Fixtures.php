<?php

namespace Tests\Feature\Support;

use App\Models\Customer;
use App\Models\InventoryCategory;
use App\Models\InventoryProduct;
use App\Models\InventoryTransaction;
use App\Models\PriceList;
use App\Models\PriceListItem;
use App\Models\User;

trait Fixtures
{
    protected function makeUser(string $role = 'user'): User
    {
        $user = new User;
        $user->name = ucfirst($role) . ' User';
        $user->email = uniqid($role . '_') . '@test.local';
        $user->password = bcrypt('secret');
        $user->role = $role;
        $user->active = 'yes';
        $user->save();

        return $user;
    }

    protected function makeCategory(): int
    {
        $c = new InventoryCategory;
        $c->name = 'Test Category';
        $c->save();

        return $c->id;
    }

    protected function makeProduct(string $unit = 'unit', float $price = 10.0, ?string $barcode = null): InventoryProduct
    {
        $p = new InventoryProduct;
        $p->name = 'Product ' . uniqid();
        $p->category_id = $this->makeCategory();
        $p->barcode = $barcode ?? uniqid('BC');
        $p->selling_price = $price;
        $p->email_alert = 'no';
        $p->sale_unit = $unit;
        $p->weight_unit = $unit === 'weight' ? 'kg' : null;
        $p->save();

        return $p;
    }

    protected function stockIn(InventoryProduct $product, float $qty): void
    {
        $t = new InventoryTransaction;
        $t->product_id = $product->id;
        $t->transaction = 'purchase';
        $t->purchase_price = 1;
        $t->quantity = $qty;
        $t->save();
    }

    protected function makeList(string $name, bool $default = false): PriceList
    {
        $l = new PriceList;
        $l->name = $name;
        $l->type = 'group';
        $l->is_default = $default;
        $l->is_active = true;
        $l->save();

        return $l;
    }

    protected function priceFor(PriceList $list, InventoryProduct $product, float $price, ?string $from = null, ?string $to = null): void
    {
        $i = new PriceListItem;
        $i->price_list_id = $list->id;
        $i->product_id = $product->id;
        $i->price = $price;
        $i->min_quantity = 1;
        $i->valid_from = $from;
        $i->valid_to = $to;
        $i->save();
    }

    protected function makeCustomer(?int $listId = null): Customer
    {
        $c = new Customer;
        $c->first_name = 'Test';
        $c->phone = (string) random_int(1000000000, 9999999999);
        $c->active = 'yes';
        $c->price_list_id = $listId;
        $c->save();

        return $c;
    }
}
