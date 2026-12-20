<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\PriceResolver;
use App\Http\Controllers\Controller;
use App\Models\InventoryProduct;
use App\Models\InventoryTransaction;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Log;
use App\Models\Payment;
use App\Traits\ApiResponses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BarcodeController extends Controller
{
    use ApiResponses;

    protected function productStock($productId)
    {
        return \App\Services\StockService::forProduct($productId);
    }

    protected function recomputeInvoice(Invoice $invoice)
    {
        $transactions_sum = 0;
        $transactions = InventoryTransaction::where('invoice_id', $invoice->id)->get();
        foreach ($transactions as $transaction) {
            $transactions_sum = $transactions_sum + ($transaction->selling_price * $transaction->quantity);
        }

        $items_sum = InvoiceItem::where('invoice', $invoice->id)->sum('total') + $transactions_sum;
        $payments_sum = Payment::where('invoice', $invoice->id)->sum('amount');

        $invoice->subtotal = (float)$items_sum;
        $invoice->tax = (float)($items_sum / 100) * (float)$invoice->tax_porcentage;
        $invoice->total = (float)$items_sum + (($items_sum / 100) * (float)$invoice->tax_porcentage);
        $invoice->balance = ((float)$items_sum + (($items_sum / 100) * (float)$invoice->tax_porcentage)) - $payments_sum;
        $invoice->save();
    }

    public function scan(Request $request)
    {
        $request->validate([
            'barcode' => 'required',
        ]);

        $barcode = $request->barcode;

        $product = InventoryProduct::where('barcode', $barcode)->first();

        if ($product) {
            return $this->success([
                'response' => 'product-found',
                'data' => $product,
                'data_response' => $this->productStock($product->id),
            ]);
        }

        if (str_starts_with($barcode, 'INV')) {
            $invoice_id = str_replace('INV', '', $barcode);
            $invoice = Invoice::where('id', $invoice_id)->first();

            if ($invoice) {
                return $this->success([
                    'response' => 'invoice-found',
                    'data' => $invoice,
                    'data_response' => null,
                ]);
            }

            return $this->success([
                'response' => 'barcode-not-found',
                'data' => null,
                'data_response' => $barcode,
            ]);
        }

        return $this->success([
            'response' => 'barcode-not-found',
            'data' => null,
            'data_response' => $barcode,
        ]);
    }

    public function scanInvoice(Request $request)
    {
        $data = $request->validate([
            'invoice' => 'required|numeric',
            'barcode' => 'required',
        ]);

        $invoice = Invoice::where('id', $data['invoice'])->first();
        $product = InventoryProduct::where('barcode', $data['barcode'])->first();

        if (!$invoice) {
            return $this->success(['response' => 'invoice-not-found']);
        }

        if (!$product) {
            return $this->success(['response' => 'barcode-not-found', 'barcode' => $data['barcode']]);
        }

        if ($invoice->isPaid() && Auth::user()->role !== 'admin') {
            return $this->error(\Illuminate\Support\Facades\Lang::get('repair-business.pricing_invoice-locked'), 403);
        }

        if ($product->isWeight()) {
            return $this->success(['response' => 'weight-required', 'product' => ['id' => $product->id, 'name' => $product->name]]);
        }

        $payments = Payment::where('invoice', $invoice->id)->where('active', 'yes');

        if ($payments->exists() && !$request->boolean('confirm')) {
            return $this->success([
                'response' => 'invoice-has-payments',
                'product' => ['id' => $product->id, 'name' => $product->name, 'barcode' => $product->barcode],
                'payments_count' => (clone $payments)->count(),
                'payments_total' => (float)$payments->sum('amount'),
            ]);
        }

        $inventory_transaction = DB::transaction(function () use ($product, $invoice) {
            InventoryProduct::where('id', $product->id)->lockForUpdate()->first();

            if ($this->productStock($product->id) <= 0) {
                return null;
            }

            $check_transaction = InventoryTransaction::where('product_id', $product->id)
                ->where('invoice_id', $invoice->id)
                ->where('transaction', 'sell')
                ->lockForUpdate()
                ->first();

            $invoiceList = $invoice->price_list_id ? \App\Models\PriceList::find($invoice->price_list_id) : null;
            $resolver = app(PriceResolver::class);

            if ($check_transaction) {
                $check_transaction->quantity = $check_transaction->quantity + 1;
                $check_transaction->selling_price = $resolver->priceFor($product, $invoiceList)['price'];
                $check_transaction->save();
                return $check_transaction;
            }

            $created = new InventoryTransaction;
            $created->product_id = $product->id;
            $created->invoice_id = $invoice->id;
            $created->transaction = 'sell';
            $created->selling_price = $resolver->priceFor($product, $invoiceList)['price'];
            $created->quantity = 1;
            $created->save();
            return $created;
        });

        if ($inventory_transaction === null) {
            return $this->success([
                'response' => 'product-out-stock',
                'product' => ['id' => $product->id, 'name' => $product->name, 'barcode' => $product->barcode],
            ]);
        }

        $this->recomputeInvoice($invoice);

        $log = new Log;
        $log->table = 'inventory_transactions';
        $log->data = 'Inventory Transaction has been Created';
        $log->ref = $inventory_transaction->id;
        $log->user = Auth::id();
        $log->save();

        return $this->success([
            'response' => 'new-transaction-created',
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'barcode' => $product->barcode,
                'selling_price' => $inventory_transaction->selling_price,
            ],
            'transaction_id' => $inventory_transaction->id,
            'quantity' => $inventory_transaction->quantity,
            'stock' => $this->productStock($product->id),
        ]);
    }
}