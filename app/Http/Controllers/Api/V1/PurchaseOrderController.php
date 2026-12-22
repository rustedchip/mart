<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\InventoryProduct;
use App\Models\Log;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseOrderReceipt;
use App\Models\PurchaseOrderReceiptItem;
use App\Models\InventoryTransaction;
use App\Models\Notification;
use App\Mail\MailPurchaseOrder;
use App\Models\PurchaseOrderEmail;
use App\Models\Setting;
use App\Models\Supplier;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Mail;
use App\Traits\ApiResponses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\ValidationException;

class PurchaseOrderController extends Controller
{
    use ApiResponses;

    protected function headerRules(): array
    {
        return [
            'supplier_id' => 'required|integer|exists:suppliers,id',
            'currency' => 'nullable|string|size:3',
            'order_date' => 'nullable|date',
            'expected_date' => 'nullable|date|after_or_equal:order_date',
            'notes' => 'nullable|string',
        ];
    }

    protected function itemRules(): array
    {
        return [
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|integer|exists:inventory_products,id',
            'items.*.name' => 'required_without:items.*.product_id|string|max:255',
            'items.*.barcode' => 'nullable|string|max:255',
            'items.*.category_id' => 'required_without:items.*.product_id|nullable|integer',
            'items.*.selling_price' => 'required_without:items.*.product_id|nullable|numeric|min:0|max:99999.99',
            'items.*.ordered_qty' => 'required|numeric|gt:0|max:99999',
            'items.*.estimated_unit_cost' => 'required|numeric|min:0',
            'items.*.tax_rate' => 'nullable|numeric|min:0|max:100',
            'items.*.sale_unit' => 'nullable|in:unit,weight',
        ];
    }

    protected function log(string $data, PurchaseOrder $po): void
    {
        $log = new Log;
        $log->table = 'purchase_orders';
        $log->data = $data;
        $log->ref = $po->id;
        $log->user = Auth::id();
        $log->save();
    }

    protected function payload(PurchaseOrder $po): array
    {
        $po->load(['supplier', 'items']);

        $subtotal = 0;
        $tax = 0;
        foreach ($po->items as $item) {
            if ($item->status === PurchaseOrderItem::CANCELLED) {
                continue;
            }
            $line = (float) $item->ordered_qty * (float) $item->estimated_unit_cost;
            $subtotal += $line;
            $tax += $line * ((float) $item->tax_rate / 100);
        }

        $po->items->each(function ($item) {
            $received = (float) $item->receiptItems()->sum('received_qty');
            $item->setAttribute('received_qty', round($received, 3));
            $item->setAttribute('outstanding_qty', round(max(0, (float) $item->ordered_qty - $received), 3));
        });

        $data = $po->toArray();
        $data['totals'] = [
            'estimated_subtotal' => round($subtotal, 2),
            'estimated_tax' => round($tax, 2),
            'estimated_total' => round($subtotal + $tax, 2),
        ];

        return $data;
    }

    protected function editable(PurchaseOrder $po)
    {
        if ($po->status !== PurchaseOrder::DRAFT) {
            return $this->error(Lang::get('repair-business.purchasing_po-only-draft-editable'), 422);
        }
        return null;
    }

    public function index(Request $request)
    {
        $query = PurchaseOrder::with('supplier');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('search')) {
            $search = '%' . $request->search . '%';
            $query->where('po_number', 'LIKE', $search);
        }

        return $this->success($query->orderBy('id', 'DESC')->paginate(25));
    }

    public function store(Request $request)
    {
        $data = $request->validate(array_merge($this->headerRules(), $this->itemRules()));

        $po = DB::transaction(function () use ($data) {
            $po = PurchaseOrder::create([
                'po_number' => 'TMP-' . uniqid(),
                'supplier_id' => $data['supplier_id'],
                'status' => PurchaseOrder::DRAFT,
                'currency' => $data['currency'] ?? 'USD',
                'order_date' => $data['order_date'] ?? now()->toDateString(),
                'expected_date' => $data['expected_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $po->po_number = 'PO-' . str_pad($po->id, 6, '0', STR_PAD_LEFT);
            $po->save();

            $this->syncItems($po, $data['items']);

            return $po;
        });

        $this->log('Purchase order created', $po);

        return $this->success($this->payload($po), Lang::get('repair-business.purchasing_po-created'), 201);
    }

    protected function syncItems(PurchaseOrder $po, array $items): void
    {
        $po->items()->delete();

        foreach ($items as $row) {
            $product = !empty($row['product_id']) ? InventoryProduct::find($row['product_id']) : null;

            PurchaseOrderItem::create([
                'purchase_order_id' => $po->id,
                'product_id' => $product?->id,
                'name' => $product ? $product->name : $row['name'],
                'barcode' => $product ? $product->barcode : ($row['barcode'] ?? null),
                'category_id' => $product ? $product->category_id : ($row['category_id'] ?? null),
                'selling_price' => $product ? $product->selling_price : ($row['selling_price'] ?? null),
                'ordered_qty' => $row['ordered_qty'],
                'estimated_unit_cost' => $row['estimated_unit_cost'],
                'tax_rate' => $row['tax_rate'] ?? 0,
                'sale_unit' => $product ? $product->sale_unit : ($row['sale_unit'] ?? 'unit'),
                'weight_unit' => $product ? $product->weight_unit : (($row['sale_unit'] ?? 'unit') === 'weight' ? 'kg' : null),
                'status' => PurchaseOrderItem::OPEN,
            ]);
        }
    }

    public function show($id)
    {
        $po = PurchaseOrder::find($id);

        if (!$po) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        return $this->success($this->payload($po));
    }

    public function update(Request $request, $id)
    {
        $po = PurchaseOrder::find($id);

        if (!$po) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        if ($blocked = $this->editable($po)) {
            return $blocked;
        }

        $data = $request->validate(array_merge($this->headerRules(), $this->itemRules()));

        DB::transaction(function () use ($po, $data) {
            $po->update([
                'supplier_id' => $data['supplier_id'],
                'currency' => $data['currency'] ?? 'USD',
                'order_date' => $data['order_date'] ?? $po->order_date,
                'expected_date' => $data['expected_date'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->syncItems($po, $data['items']);
        });

        $this->log(Lang::get('repair-business.purchasing_po-updated'), $po);

        return $this->success($this->payload($po), Lang::get('repair-business.purchasing_po-updated'));
    }

    public function send($id)
    {
        $po = PurchaseOrder::find($id);

        if (!$po) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        if ($po->status !== PurchaseOrder::DRAFT) {
            return $this->error(Lang::get('repair-business.purchasing_po-only-draft-sendable'), 422);
        }

        $po->status = PurchaseOrder::SENT;
        $po->sent_at = now();
        $po->save();

        $this->log('Purchase order marked as sent', $po);

        return $this->success($this->payload($po), Lang::get('repair-business.purchasing_po-sent'));
    }

    public function cancel($id)
    {
        $po = PurchaseOrder::find($id);

        if (!$po) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        if (!in_array($po->status, [PurchaseOrder::DRAFT, PurchaseOrder::SENT], true)) {
            return $this->error(Lang::get('repair-business.purchasing_po-only-cancellable'), 422);
        }

        $po->status = PurchaseOrder::CANCELLED;
        $po->closed_at = now();
        $po->save();

        $this->log(Lang::get('repair-business.purchasing_po-cancelled'), $po);

        return $this->success($this->payload($po), Lang::get('repair-business.purchasing_po-cancelled'));
    }

    public function destroy($id)
    {
        $po = PurchaseOrder::find($id);

        if (!$po) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        if ($po->status !== PurchaseOrder::DRAFT) {
            return $this->error(Lang::get('repair-business.purchasing_po-only-draft-deletable'), 422);
        }

        DB::transaction(function () use ($po) {
            $po->items()->delete();
            $po->delete();
        });

        $this->log(Lang::get('repair-business.purchasing_po-deleted'), $po);

        return $this->success(null, Lang::get('repair-business.purchasing_po-deleted'));
    }

    public function receive(Request $request, $id)
    {
        $data = $request->validate([
            'received_at' => 'nullable|date',
            'notes' => 'nullable|string',
            'confirm_over_delivery' => 'sometimes|boolean',
            'items' => 'required|array|min:1',
            'items.*.purchase_order_item_id' => 'required|integer|distinct',
            'items.*.received_qty' => 'required|numeric|gt:0',
            'items.*.actual_unit_cost' => 'required|numeric|min:0',
        ]);

        return DB::transaction(function () use ($id, $data) {
            $po = PurchaseOrder::lockForUpdate()->find($id);

            if (!$po) {
                return $this->error(Lang::get('repair-business.error_not-found'), 404);
            }

            if (!in_array($po->status, [PurchaseOrder::SENT, PurchaseOrder::PARTIALLY_RECEIVED], true)) {
                return $this->error(Lang::get('repair-business.purchasing_po-receive-status'), 422);
            }

            $items = $po->items()->get()->keyBy('id');
            $overDelivery = !empty($data['confirm_over_delivery']);
            $errors = [];

            foreach ($data['items'] as $index => $row) {
                $item = $items->get($row['purchase_order_item_id']);

                if (!$item) {
                    $errors["items.$index.purchase_order_item_id"] = [Lang::get('repair-business.purchasing_line-not-in-order')];
                    continue;
                }

                if ($item->status === PurchaseOrderItem::CANCELLED) {
                    $errors["items.$index.purchase_order_item_id"] = [Lang::get('repair-business.purchasing_line-cancelled')];
                    continue;
                }

                $alreadyReceived = (float) $item->receiptItems()->sum('received_qty');
                $outstanding = round((float) $item->ordered_qty - $alreadyReceived, 3);
                $qty = round((float) $row['received_qty'], 3);

                if ($qty > $outstanding && !$overDelivery) {
                    $errors["items.$index.received_qty"] = [Lang::get('repair-business.purchasing_over-delivery', ['qty' => $qty, 'outstanding' => $outstanding])];
                }

                if ($item->product_id) {
                    $product = InventoryProduct::find($item->product_id);
                    if ($product && ($error = $product->quantityError($qty))) {
                        $errors["items.$index.received_qty"] = [Lang::get('repair-business.inventory_' . $error)];
                    }
                } else {
                    if ($item->barcode && InventoryProduct::where('barcode', $item->barcode)->exists()) {
                        $errors["items.$index.purchase_order_item_id"] = [Lang::get('repair-business.purchasing_barcode-taken', ['barcode' => $item->barcode])];
                    }
                    $probe = new InventoryProduct;
                    $probe->sale_unit = $item->sale_unit ?? 'unit';
                    if ($probe->quantityError($qty)) {
                        $errors["items.$index.received_qty"] = [Lang::get('repair-business.inventory_' . $probe->quantityError($qty))];
                    }
                }
            }

            if ($errors) {
                throw ValidationException::withMessages($errors);
            }

            $receipt = PurchaseOrderReceipt::create([
                'purchase_order_id' => $po->id,
                'received_at' => $data['received_at'] ?? now(),
                'received_by' => Auth::id(),
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $row) {
                $item = $items->get($row['purchase_order_item_id']);

                if (!$item->product_id) {
                    $product = new InventoryProduct;
                    $product->name = $item->name;
                    $product->category_id = $item->category_id;
                    $product->barcode = $item->barcode;
                    $product->selling_price = $item->selling_price;
                    $product->supplier_id = $po->supplier_id;
                    $product->email_alert = 'no';
                    $product->sale_unit = $item->sale_unit ?? 'unit';
                    $product->weight_unit = ($item->sale_unit === 'weight') ? 'kg' : null;
                    $product->save();
                    $item->product_id = $product->id;
                } else {
                    $product = InventoryProduct::find($item->product_id);
                }

                $qty = round((float) $row['received_qty'], 3);
                $cost = round((float) $row['actual_unit_cost'], 2);

                PurchaseOrderReceiptItem::create([
                    'purchase_order_receipt_id' => $receipt->id,
                    'purchase_order_item_id' => $item->id,
                    'received_qty' => $qty,
                    'actual_unit_cost' => $cost,
                ]);

                $transaction = new InventoryTransaction;
                $transaction->product_id = $product->id;
                $transaction->transaction = 'purchase';
                $transaction->purchase_price = $cost;
                $transaction->quantity = $qty;
                $transaction->purchase_order_id = $po->id;
                $transaction->purchase_order_receipt_id = $receipt->id;
                $transaction->save();

                Notification::syncProductStock($product);

                $item->save();
            }

            $this->refreshStatuses($po);

            $this->log('Purchase order goods received (receipt #' . $receipt->id . ')', $po);

            return $this->success($this->payload($po), Lang::get('repair-business.purchasing_po-received'), 201);
        });
    }

    protected function refreshStatuses(PurchaseOrder $po): void
    {
        $po->load('items');

        $allDone = true;
        $anyReceived = false;

        foreach ($po->items as $item) {
            if ($item->status === PurchaseOrderItem::CANCELLED) {
                continue;
            }

            $received = (float) $item->receiptItems()->sum('received_qty');
            $ordered = (float) $item->ordered_qty;

            if ($received > 0) {
                $anyReceived = true;
            }

            if ($received >= $ordered) {
                $item->status = PurchaseOrderItem::RECEIVED;
            } elseif ($received > 0) {
                $item->status = PurchaseOrderItem::PARTIAL;
                $allDone = false;
            } else {
                $item->status = PurchaseOrderItem::OPEN;
                $allDone = false;
            }

            $item->save();
        }

        if ($allDone && $anyReceived) {
            $po->status = PurchaseOrder::RECEIVED;
        } elseif ($anyReceived) {
            $po->status = PurchaseOrder::PARTIALLY_RECEIVED;
        }

        $po->save();
    }

    public function close($id)
    {
        $po = PurchaseOrder::find($id);

        if (!$po) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        if (!in_array($po->status, [PurchaseOrder::PARTIALLY_RECEIVED, PurchaseOrder::RECEIVED], true)) {
            return $this->error(Lang::get('repair-business.purchasing_po-close-status'), 422);
        }

        DB::transaction(function () use ($po) {
            foreach ($po->items()->get() as $item) {
                if (in_array($item->status, [PurchaseOrderItem::OPEN, PurchaseOrderItem::PARTIAL], true)) {
                    $item->status = PurchaseOrderItem::CANCELLED;
                    $item->save();
                }
            }

            $po->status = PurchaseOrder::CLOSED;
            $po->closed_at = now();
            $po->save();
        });

        $this->log(Lang::get('repair-business.purchasing_po-closed'), $po);

        return $this->success($this->payload($po), Lang::get('repair-business.purchasing_po-closed'));
    }

    protected function companyProfile()
    {
        $profile = (object) [];
        foreach (Setting::where('group', 'business_profile')->get() as $setting) {
            $profile->{$setting->name} = $setting->data;
        }
        return $profile;
    }

    protected function renderPdf(PurchaseOrder $po)
    {
        $po->load(['supplier', 'items']);
        $payload = $this->payload($po);

        return Pdf::loadView('purchase-order.print', [
            'po' => $po,
            'profile' => $this->companyProfile(),
            'totals' => $payload['totals'],
        ])->setOptions(['defaultFont' => 'sans-serif'])->setPaper('letter', 'portrait')->output();
    }

    public function print($id)
    {
        $po = PurchaseOrder::find($id);

        if (!$po) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        return response($this->renderPdf($po), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $po->po_number . '.pdf"',
        ]);
    }

    public function email(Request $request, $id)
    {
        $po = PurchaseOrder::with('supplier')->find($id);

        if (!$po) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        if (!in_array($po->status, [PurchaseOrder::DRAFT, PurchaseOrder::SENT], true)) {
            return $this->error(Lang::get('repair-business.purchasing_po-email-status'), 422);
        }

        $data = $request->validate([
            'subject' => 'nullable|string|max:200',
            'message' => 'nullable|string|max:2000',
        ]);

        if (empty($po->supplier->email)) {
            return $this->error(Lang::get('repair-business.purchasing_supplier-email-required'), 422);
        }

        $subject = $data['subject'] ?? Lang::get('repair-business.purchasing_email-subject', ['po_number' => $po->po_number]);

        $mailData = (object) [
            'greeting' => Lang::get('repair-business.purchasing_email-greeting', ['name' => $po->supplier->contact_name ?: $po->supplier->name]),
            'body' => Lang::get('repair-business.purchasing_email-body', ['po_number' => $po->po_number]),
            'message' => $data['message'] ?? null,
            'regards' => Lang::get('repair-business.purchasing_email-regards'),
        ];

        $pdf = $this->renderPdf($po);

        Mail::to($po->supplier->email)->queue(new MailPurchaseOrder($mailData, $pdf, $po->po_number . '.pdf', $subject));

        if ($po->status === PurchaseOrder::DRAFT) {
            $po->status = PurchaseOrder::SENT;
            $po->sent_at = now();
            $po->save();
        }

        $record = new PurchaseOrderEmail;
        $record->purchase_order_id = $po->id;
        $record->user_id = Auth::id();
        $record->to_address = $po->supplier->email;
        $record->subject = $subject;
        $record->sent_at = now();
        $record->save();

        $this->log('Purchase order emailed to ' . $po->supplier->email, $po);

        return $this->success($this->payload($po), Lang::get('repair-business.purchasing_po-emailed'));
    }
}
