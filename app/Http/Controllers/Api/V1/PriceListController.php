<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\InventoryProduct;
use App\Models\Log;
use App\Models\PriceChangeLog;
use App\Models\PriceList;
use App\Models\PriceListItem;
use App\Services\PriceResolver;
use App\Traits\ApiResponses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;

class PriceListController extends Controller
{
    use ApiResponses;

    protected function listRules(): array
    {
        return [
            'name' => 'required|string|min:2|max:100',
            'type' => 'required|string|max:50',
            'is_default' => 'sometimes|boolean',
            'is_active' => 'sometimes|boolean',
        ];
    }

    protected function itemRules(): array
    {
        return [
            'product_id' => 'required|integer|exists:inventory_products,id',
            'price' => 'required|numeric|min:0|max:99999.99',
            'valid_from' => 'nullable|date',
            'valid_to' => 'nullable|date|after_or_equal:valid_from',
        ];
    }

    protected function log(string $data, $ref): void
    {
        $log = new Log;
        $log->table = 'price_lists';
        $log->data = $data;
        $log->ref = $ref;
        $log->user = Auth::id();
        $log->save();
    }

    public function index()
    {
        $lists = PriceList::withCount(['items'])->orderBy('name')->get();

        return $this->success($lists);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->listRules());

        $list = DB::transaction(function () use ($data) {
            if (!empty($data['is_default'])) {
                PriceList::where('is_default', true)->update(['is_default' => false]);
            }

            return PriceList::create([
                'name' => $data['name'],
                'type' => $data['type'],
                'is_default' => $data['is_default'] ?? false,
                'is_active' => $data['is_active'] ?? true,
            ]);
        });

        $this->log('Price list has been Created', $list->id);

        return $this->success($list, 'Price list created', 201);
    }

    public function show($id)
    {
        $list = PriceList::with(['items.product:id,name,barcode,selling_price'])->find($id);

        if (!$list) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        return $this->success($list);
    }

    public function update(Request $request, $id)
    {
        $list = PriceList::find($id);

        if (!$list) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        $data = $request->validate($this->listRules());

        DB::transaction(function () use ($list, $data) {
            if (!empty($data['is_default'])) {
                PriceList::where('is_default', true)->where('id', '!=', $list->id)->update(['is_default' => false]);
            }

            $list->update([
                'name' => $data['name'],
                'type' => $data['type'],
                'is_default' => $data['is_default'] ?? $list->is_default,
                'is_active' => $data['is_active'] ?? $list->is_active,
            ]);
        });

        $this->log('Price list has been Updated', $list->id);

        return $this->success($list, 'Price list updated');
    }

    public function destroy($id)
    {
        $list = PriceList::find($id);

        if (!$list) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        if ($list->is_default) {
            return $this->error('The default price list cannot be deleted. Mark another list as default first.', 422);
        }

        if (Customer::where('price_list_id', $list->id)->exists()) {
            return $this->error('This price list is assigned to customers. Remove the assignment first or deactivate the list.', 422);
        }

        DB::transaction(function () use ($list) {
            PriceChangeLog::whereIn('price_list_item_id', $list->items()->pluck('id'))->delete();
            $list->items()->delete();
            $list->delete();
        });

        $this->log('Price list has been Deleted', $id);

        return $this->success(null, 'Price list deleted');
    }

    public function upsertItem(Request $request, $id)
    {
        $list = PriceList::find($id);

        if (!$list) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        $data = $request->validate($this->itemRules());
        $minQuantity = 1;
        $validFrom = $data['valid_from'] ?? null;

        $item = DB::transaction(function () use ($list, $data, $minQuantity, $validFrom) {
            $item = PriceListItem::where('price_list_id', $list->id)
                ->where('product_id', $data['product_id'])
                ->where('min_quantity', $minQuantity)
                ->when($validFrom, fn ($q) => $q->where('valid_from', $validFrom), fn ($q) => $q->whereNull('valid_from'))
                ->lockForUpdate()
                ->first();

            if ($item) {
                $oldPrice = (float) $item->price;
                $item->price = $data['price'];
                $item->valid_to = $data['valid_to'] ?? null;
                $item->save();
                if ($oldPrice !== (float) $item->price) {
                    PriceChangeLog::create([
                        'price_list_item_id' => $item->id,
                        'old_price' => $oldPrice,
                        'new_price' => $item->price,
                        'user_id' => Auth::id(),
                    ]);
                }
                return $item;
            }

            $item = PriceListItem::create([
                'price_list_id' => $list->id,
                'product_id' => $data['product_id'],
                'price' => $data['price'],
                'min_quantity' => $minQuantity,
                'valid_from' => $validFrom,
                'valid_to' => $data['valid_to'] ?? null,
            ]);
            PriceChangeLog::create([
                'price_list_item_id' => $item->id,
                'old_price' => null,
                'new_price' => $item->price,
                'user_id' => Auth::id(),
            ]);

            return $item;
        });

        $this->log('Price list item has been saved', $list->id);

        return $this->success($item->load('product:id,name,barcode,selling_price'), 'Price saved', 201);
    }

    public function destroyItem($itemId)
    {
        $item = PriceListItem::find($itemId);

        if (!$item) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        DB::transaction(function () use ($item) {
            PriceChangeLog::where('price_list_item_id', $item->id)->delete();
            $item->delete();
        });

        $this->log('Price list item has been Deleted', $item->price_list_id);

        return $this->success(null, 'Price removed');
    }

    public function productPrices($productId)
    {
        $product = InventoryProduct::find($productId);

        if (!$product) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        $items = PriceListItem::with('priceList')
            ->where('product_id', $product->id)
            ->orderBy('min_quantity')
            ->get()
            ->map(fn ($i) => [
                'id' => $i->id,
                'price_list_id' => $i->price_list_id,
                'price_list' => $i->priceList ? $i->priceList->name : null,
                'list_active' => $i->priceList ? (bool) $i->priceList->is_active : false,
                'price' => (float) $i->price,
                'valid_from' => $i->valid_from,
                'valid_to' => $i->valid_to,
            ]);

        return $this->success([
            'product' => ['id' => $product->id, 'name' => $product->name, 'selling_price' => (float) $product->selling_price],
            'standard_price' => (float) $product->selling_price,
            'prices' => $items,
        ]);
    }

    public function resolve(Request $request, PriceResolver $resolver)
    {
        $data = $request->validate([
            'product_id' => 'required|integer|exists:inventory_products,id',
            'customer_id' => 'nullable|integer|exists:customers,id',
            'date' => 'nullable|date',
        ]);

        $product = InventoryProduct::find($data['product_id']);
        $customer = !empty($data['customer_id']) ? Customer::find($data['customer_id']) : null;

        return $this->success($resolver->resolve(
            $product,
            $customer,
            isset($data['date']) ? \Carbon\Carbon::parse($data['date']) : null
        ));
    }

    public function options()
    {
        return $this->success(PriceList::where('is_active', true)->orderBy('name')->get(['id', 'name', 'type', 'is_default']));
    }
}
