<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\InventoryProduct;
use App\Models\InventoryTransaction;
use App\Models\Invoice;
use App\Models\PriceList;
use App\Models\PriceListItem;
use Carbon\Carbon;

class PriceResolver
{
    public function defaultList(): ?PriceList
    {
        return PriceList::where('is_default', true)->where('is_active', true)->first();
    }

    public function listFor(?Customer $customer): ?PriceList
    {
        if ($customer && $customer->price_list_id) {
            $assigned = PriceList::find($customer->price_list_id);
            if ($assigned && $assigned->is_active) {
                return $assigned;
            }
        }

        return $this->defaultList();
    }

    public function priceFor(InventoryProduct $product, ?PriceList $list, ?Carbon $date = null): array
    {
        $standard = [
            'price' => round((float) $product->selling_price, 2),
            'source' => 'standard',
            'price_list_id' => null,
        ];

        if (!$list || !$list->is_active) {
            return $standard;
        }

        $day = ($date ?? now())->toDateString();

        $item = PriceListItem::where('price_list_id', $list->id)
            ->where('product_id', $product->id)
            ->where(function ($q) use ($day) {
                $q->whereNull('valid_from')->orWhere('valid_from', '<=', $day);
            })
            ->where(function ($q) use ($day) {
                $q->whereNull('valid_to')->orWhere('valid_to', '>=', $day);
            })
            ->orderByDesc('valid_from')
            ->first();

        if (!$item) {
            return $standard;
        }

        return [
            'price' => round((float) $item->price, 2),
            'source' => $list->is_default ? 'default_list' : 'price_list',
            'price_list_id' => $list->id,
        ];
    }

    public function resolve(InventoryProduct $product, ?Customer $customer, ?Carbon $date = null): array
    {
        return $this->priceFor($product, $this->listFor($customer), $date);
    }

    public function repriceInvoice(Invoice $invoice): void
    {
        $list = $invoice->price_list_id ? PriceList::find($invoice->price_list_id) : null;

        InventoryTransaction::where('invoice_id', $invoice->id)
            ->where('transaction', 'sell')
            ->get()
            ->each(function ($transaction) use ($list) {
                $product = InventoryProduct::find($transaction->product_id);
                if (!$product) {
                    return;
                }
                $transaction->selling_price = $this->priceFor($product, $list)['price'];
                $transaction->save();
            });
    }
}
