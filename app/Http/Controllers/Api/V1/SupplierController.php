<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Traits\ApiResponses;
use Illuminate\Support\Facades\Lang;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    use ApiResponses;

    protected function rules(): array
    {
        return [
            'name' => 'required|string|min:2|max:150',
            'contact_name' => 'nullable|string|max:150',
            'email' => 'nullable|email|max:150',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:250',
            'notes' => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ];
    }

    public function index(Request $request)
    {
        $query = Supplier::query();

        if ($request->filled('search')) {
            $search = '%' . $request->search . '%';
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', $search)
                    ->orWhere('contact_name', 'LIKE', $search)
                    ->orWhere('email', 'LIKE', $search);
            });
        }

        if ($request->has('active')) {
            $query->where('is_active', filter_var($request->active, FILTER_VALIDATE_BOOLEAN));
        }

        return $this->success($query->orderBy('name')->paginate(25));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        $supplier = Supplier::create(array_merge(['is_active' => true], $data));

        return $this->success($supplier, Lang::get('repair-business.purchasing_supplier-created'), 201);
    }

    public function show($id)
    {
        $supplier = Supplier::find($id);

        if (!$supplier) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        return $this->success($supplier);
    }

    public function update(Request $request, $id)
    {
        $supplier = Supplier::find($id);

        if (!$supplier) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        $supplier->update($request->validate($this->rules()));

        return $this->success($supplier, Lang::get('repair-business.purchasing_supplier-updated'));
    }

    public function toggleActive($id)
    {
        $supplier = Supplier::find($id);

        if (!$supplier) {
            return $this->error(Lang::get('repair-business.error_not-found'), 404);
        }

        $supplier->is_active = !$supplier->is_active;
        $supplier->save();

        return $this->success($supplier, Lang::get($supplier->is_active ? 'repair-business.purchasing_supplier-activated' : 'repair-business.purchasing_supplier-deactivated'));
    }
}
