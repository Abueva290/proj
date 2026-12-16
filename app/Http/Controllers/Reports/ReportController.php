<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\Supplier;
use App\Services\ReportService;
use App\Support\LocalDate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request): Response
    {
        $filters = $this->filters($request);

        return Inertia::render('Reports/Index', [
            ...$this->reports->build($request->user(), $filters),
            'filters' => $filters,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'locations' => InventoryItem::locations(),
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'business' => config('lemongrass.business_name'),
            'generatedAt' => now()->toIso8601String(),
        ]);
    }

    private function filters(Request $request): array
    {
        $data = $request->validate([
            'type' => ['nullable', Rule::in(ReportService::TYPES)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
            'branch' => ['nullable', 'integer'],
            'category' => ['nullable', 'integer'],
            'location' => ['nullable', 'string', 'max:100'],
            'level' => ['nullable', Rule::in(array_keys(ReportService::LEVELS))],
            'supplier' => ['nullable', 'integer'],
            'movement' => ['nullable', Rule::in(array_keys(ReportService::MOVEMENT_LABELS))],
            'status' => ['nullable', 'in:pending,approved,received,rejected'],
        ], ['to.after_or_equal' => 'The end date must be on or after the start date.']);

        $today = LocalDate::today();

        return [
            'type' => $data['type'] ?? 'stock',
            'from' => $data['from'] ?? $today->startOfYear()->toDateString(),
            'to' => $data['to'] ?? $today->toDateString(),
            'branch' => $data['branch'] ?? '',
            'category' => $data['category'] ?? '',
            'location' => $data['location'] ?? '',
            'level' => $data['level'] ?? '',
            'supplier' => $data['supplier'] ?? '',
            'movement' => $data['movement'] ?? '',
            'status' => $data['status'] ?? '',
        ];
    }
}
