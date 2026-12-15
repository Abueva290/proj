<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\StockTransaction;
use App\Support\LocalDate;

class ChartService
{
    public const DAYS = 30;

    public function dashboard(): array
    {
        return ['flow' => $this->stockFlow(), 'categories' => $this->valueByCategory()];
    }

    /** Cost of stock received and used per day, in Manila time. Items are in kg, L and cans, so pesos are the common unit. */
    private function stockFlow(): array
    {
        $first = LocalDate::today()->subDays(self::DAYS - 1);
        $days = [];
        for ($i = 0; $i < self::DAYS; $i++) {
            $days[$first->addDays($i)->toDateString()] = ['in' => 0.0, 'out' => 0.0, 'unpriced' => 0];
        }

        $transactions = StockTransaction::where('created_at', '>=', $first->utc())->get(['type', 'quantity', 'unit_price', 'created_at']);

        foreach ($transactions as $t) {
            $day = $t->created_at->copy()->timezone(LocalDate::timezone())->toDateString();
            if (! isset($days[$day])) {
                continue;
            }
            if ($t->amount === null) {
                $days[$day]['unpriced']++;

                continue;
            }
            $days[$day][$t->type === StockTransaction::STOCK_OUT ? 'out' : 'in'] += $t->amount;
        }

        return collect($days)->map(fn ($d, $date) => [
            'date' => $date,
            'in' => round($d['in'], 2),
            'out' => round($d['out'], 2),
            'unpriced' => $d['unpriced'],
        ])->values()->all();
    }

    /** Value of the stock on hand per category, highest first. */
    private function valueByCategory(): array
    {
        return InventoryItem::active()->with('category')->get()
            ->groupBy('category_id')
            ->map(fn ($items, $id) => [
                'id' => $id,
                'name' => $items->first()->category?->name ?? 'No category',
                'items' => $items->count(),
                'value' => round($items->sum(fn ($i) => $i->qty_on_hand * $i->unit_price), 2),
            ])
            ->sortByDesc('value')->values()->all();
    }
}
