<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\InventoryProduct;
use App\Models\Log;
use App\Models\Setting;
use App\Models\TagBatch;
use App\Models\TagBatchItem;
use App\Models\TagPrintLog;
use App\Services\ShelfTagPdf;
use App\Traits\ApiResponses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;

class TagBatchController extends Controller
{
    use ApiResponses;

    protected function ownBatch($id)
    {
        $query = TagBatch::query();
        if (Auth::user()->role !== 'admin') {
            $query->where('user_id', Auth::id());
        }
        return $query->find($id);
    }

    protected function payload(TagBatch $batch): array
    {
        $items = TagBatchItem::with('product:id,name,barcode,selling_price,sale_unit')
            ->where('tag_batch_id', $batch->id)
            ->orderBy('id')
            ->get()
            ->map(fn ($i) => [
                'id' => $i->id,
                'product_id' => $i->product_id,
                'name' => $i->product ? $i->product->name : '—',
                'barcode' => $i->product ? $i->product->barcode : null,
                'price' => $i->product ? (float) $i->product->selling_price : 0,
                'sale_unit' => $i->product ? $i->product->sale_unit : 'unit',
                'tag_count' => (int) $i->tag_count,
            ]);

        return [
            'batch' => $batch,
            'items' => $items,
            'total_tags' => (int) $items->sum('tag_count'),
        ];
    }

    protected function log(string $data, $ref): void
    {
        $log = new Log;
        $log->table = 'tag_batches';
        $log->data = $data;
        $log->ref = $ref;
        $log->user = Auth::id();
        $log->save();
    }

    public function current()
    {
        $batch = TagBatch::where('user_id', Auth::id())->where('status', TagBatch::OPEN)->latest('id')->first();

        if (!$batch) {
            $batch = TagBatch::create(['user_id' => Auth::id(), 'status' => TagBatch::OPEN]);
        }

        return $this->success($this->payload($batch));
    }

    public function show($id)
    {
        $batch = $this->ownBatch($id);

        if (!$batch) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        return $this->success($this->payload($batch));
    }

    public function scan(Request $request, $id)
    {
        $batch = $this->ownBatch($id);

        if (!$batch) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        if ($batch->status !== TagBatch::OPEN) {
            return $this->error(Lang::get('repair-business.tags_batch-closed'), 422);
        }

        $data = $request->validate(['barcode' => 'required|string|max:255']);
        $product = InventoryProduct::where('barcode', trim($data['barcode']))->first();

        if (!$product) {
            return $this->success(['response' => 'barcode-not-found', 'barcode' => $data['barcode']]);
        }

        DB::transaction(function () use ($batch, $product) {
            $item = TagBatchItem::where('tag_batch_id', $batch->id)->where('product_id', $product->id)->lockForUpdate()->first();
            if ($item) {
                $item->tag_count = $item->tag_count + 1;
                $item->save();
            } else {
                TagBatchItem::create(['tag_batch_id' => $batch->id, 'product_id' => $product->id, 'tag_count' => 1]);
            }
        });

        return $this->success($this->payload($batch->fresh()), Lang::get('repair-business.tags_added'));
    }

    public function addProduct(Request $request, $id)
    {
        $batch = $this->ownBatch($id);

        if (!$batch) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        if ($batch->status !== TagBatch::OPEN) {
            return $this->error(Lang::get('repair-business.tags_batch-closed'), 422);
        }

        $data = $request->validate([
            'product_id' => 'required|integer|exists:inventory_products,id',
            'tag_count' => 'nullable|integer|min:1|max:500',
        ]);

        $item = TagBatchItem::firstOrNew(['tag_batch_id' => $batch->id, 'product_id' => $data['product_id']]);
        $item->tag_count = ($item->exists ? $item->tag_count : 0) + ($data['tag_count'] ?? 1);
        $item->save();

        return $this->success($this->payload($batch->fresh()), Lang::get('repair-business.tags_added'));
    }

    public function setCount(Request $request, $id, $itemId)
    {
        $batch = $this->ownBatch($id);
        $item = $batch ? TagBatchItem::where('tag_batch_id', $batch->id)->find($itemId) : null;

        if (!$item) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        if ($batch->status !== TagBatch::OPEN) {
            return $this->error(Lang::get('repair-business.tags_batch-closed'), 422);
        }

        $data = $request->validate(['tag_count' => 'required|integer|min:0|max:500']);

        if ($data['tag_count'] === 0) {
            $item->delete();
        } else {
            $item->tag_count = $data['tag_count'];
            $item->save();
        }

        return $this->success($this->payload($batch->fresh()));
    }

    public function clear($id)
    {
        $batch = $this->ownBatch($id);

        if (!$batch) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        DB::transaction(function () use ($batch) {
            TagBatchItem::where('tag_batch_id', $batch->id)->delete();
            $batch->status = TagBatch::CLEARED;
            $batch->save();
        });

        return $this->success(null, Lang::get('repair-business.tags_cleared'));
    }

    public function print(Request $request, $id)
    {
        $batch = $this->ownBatch($id);

        if (!$batch) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        $request->validate([
            'paper' => 'nullable|in:' . implode(',', array_keys(ShelfTagPdf::PAPERS)),
            'tag_size' => 'nullable|in:' . implode(',', array_keys(ShelfTagPdf::TAG_PRESETS)),
            'tag_width' => 'nullable|numeric|between:20,150',
            'tag_height' => 'nullable|numeric|between:15,150',
        ]);
        $opts = ShelfTagPdf::options($request->only(['paper', 'tag_size', 'tag_width', 'tag_height']));

        $items = TagBatchItem::with('product')->where('tag_batch_id', $batch->id)->orderBy('id')->get();

        $tags = [];
        foreach ($items as $item) {
            if (!$item->product) {
                continue;
            }
            $unit = $item->product->sale_unit === 'weight' ? '/ kg' : null;
            $card = [
                'name' => $item->product->name,
                'price' => (float) $item->product->selling_price,
                'unit' => $unit,
                'barcode' => $item->product->barcode,
                'barcode_src' => ShelfTagPdf::barcodeSrc($item->product->barcode),
                'show_digits' => !ShelfTagPdf::isEan($item->product->barcode),
            ];
            for ($i = 0; $i < (int) $item->tag_count; $i++) {
                $tags[] = $card;
            }
        }

        if (count($tags) === 0) {
            return $this->error(Lang::get('repair-business.tags_empty'), 422);
        }

        $pdf = ShelfTagPdf::render($tags, $opts);

        DB::transaction(function () use ($batch, $tags, $opts) {
            TagPrintLog::create([
                'tag_batch_id' => $batch->id,
                'user_id' => Auth::id(),
                'tag_size' => $opts['paper'] . ' ' . $opts['tag_size'] . 'mm',
                'total_tags' => count($tags),
                'printed_at' => now(),
            ]);
            $batch->status = TagBatch::PRINTED;
            $batch->printed_at = now();
            $batch->save();
        });

        $this->log('Shelf tags printed (' . count($tags) . ')', $batch->id);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="shelf-tags-' . $batch->id . '.pdf"',
        ]);
    }
}
