<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierRequest;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SupplierController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'view' => ['nullable', 'in:archived'],
        ]);
        $archived = ($filters['view'] ?? null) === 'archived';

        $suppliers = Supplier::query()
            ->when($archived, fn ($q) => $q->archived(), fn ($q) => $q->active())
            ->when($filters['search'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")
                ->orWhere('contact_person', 'like', "%{$term}%")))
            ->withCount('deliveries')
            ->withSum('deliveries as purchased', DB::raw('quantity * unit_price'))
            ->orderBy('name')
            ->paginate(10)->withQueryString()
            ->through(fn ($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'contact_person' => $s->contact_person,
                'phone' => $s->phone,
                'email' => $s->email,
                'address' => $s->address,
                'deliveries' => $s->deliveries_count,
                'purchased' => round((float) $s->purchased, 2),
                'archived' => $s->archived_at !== null,
            ]);

        return Inertia::render('Suppliers/Index', [
            'suppliers' => $suppliers,
            'filters' => ['search' => $filters['search'] ?? '', 'view' => $archived ? 'archived' : ''],
            'counts' => ['active' => Supplier::active()->count(), 'archived' => Supplier::archived()->count()],
        ]);
    }

    public function store(SupplierRequest $request)
    {
        $supplier = Supplier::create($request->validated());

        return back()->with('success', "{$supplier->name} added.");
    }

    public function update(SupplierRequest $request, Supplier $supplier)
    {
        abort_if($supplier->archived_at !== null, 404);
        $supplier->update($request->validated());

        return back()->with('success', "{$supplier->name} updated.");
    }

    /** Hides the supplier from Stock In. Past deliveries keep their supplier. */
    public function archive(Supplier $supplier)
    {
        if (! $supplier->archived_at) {
            $supplier->forceFill(['archived_at' => now()])->save();
        }

        return back()->with('success', "{$supplier->name} archived. You can restore it from the Archived tab.");
    }

    public function restore(Supplier $supplier)
    {
        $supplier->forceFill(['archived_at' => null])->save();

        return back()->with('success', "{$supplier->name} restored.");
    }
}
