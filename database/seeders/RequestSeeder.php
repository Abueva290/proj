<?php

namespace Database\Seeders;

use App\Models\InventoryItem;
use App\Models\InventoryRequest;
use App\Models\RequestStatusLog;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Database\Seeder;

class RequestSeeder extends Seeder
{
    public function run(): void
    {
        if (InventoryRequest::exists()) {
            return;
        }

        $supervisor = User::where('username', 'supervisor')->firstOrFail();
        $controller = User::where('username', 'controller')->firstOrFail();
        $staff = User::where('username', 'staff')->firstOrFail();
        $items = InventoryItem::pluck('id', 'name');

        $requests = [
            ['IR-2026-001', 'pending', ['Chicken Breast' => 10, 'Pork' => 8, 'Fresh Tomatoes' => 6], null],
            ['IR-2026-002', 'received', ['Jasmine Rice' => 25, 'Cooking Oil' => 10], null],
            ['IR-2026-003', 'pending', ['Lettuce' => 6, 'Fresh Lemongrass' => 8], null],
            ['IR-2026-004', 'rejected', ['Coconut Milk' => 30, 'Cooking Oil' => 20], 'Current stock is still above the reorder level.'],
            ['IR-2026-005', 'approved', ['Chicken Breast' => 15, 'Fresh Tomatoes' => 10, 'Pork' => 12], null],
        ];

        foreach ($requests as [$code, $status, $lines, $reason]) {
            $date = now()->setDate(2026, 9, 10)->setTime(9, 0);

            $request = InventoryRequest::create([
                'request_code' => $code,
                'requested_by' => $supervisor->id,
                'status' => $status,
                'total_items_count' => count($lines),
                'total_qty' => array_sum($lines),
                'rejection_reason' => $reason,
                'reviewed_by' => $status === 'pending' ? null : $controller->id,
                'reviewed_at' => $status === 'pending' ? null : $date->copy()->addHours(3),
                'received_by' => $status === 'received' ? $staff->id : null,
                'received_at' => $status === 'received' ? $date->copy()->addDay() : null,
                'created_at' => $date,
                'updated_at' => $date,
            ]);

            $this->seedStatusLogs($request, $supervisor, $controller, $staff, $status, $reason, $date);

            foreach ($lines as $name => $qty) {
                $request->items()->create([
                    'inventory_item_id' => $items[$name],
                    'quantity_requested' => $qty,
                    'quantity_approved' => in_array($status, ['approved', 'received'], true) ? $qty : null,
                ]);
            }
        }

        $this->seedMovementHistory($items, $staff);
    }

    private function seedStatusLogs(InventoryRequest $request, User $supervisor, User $controller, User $staff, string $status, ?string $reason, $date): void
    {
        $base = ['inventory_request_id' => $request->id];

        RequestStatusLog::forceCreate($base + [
            'from_status' => null,
            'to_status' => InventoryRequest::PENDING,
            'user_id' => $supervisor->id,
            'created_at' => $date,
        ]);

        if ($status !== InventoryRequest::PENDING) {
            RequestStatusLog::forceCreate($base + [
                'from_status' => InventoryRequest::PENDING,
                'to_status' => $status === InventoryRequest::RECEIVED ? InventoryRequest::APPROVED : $status,
                'user_id' => $controller->id,
                'remarks' => $reason,
                'created_at' => $date->copy()->addHours(3),
            ]);
        }

        if ($status === InventoryRequest::RECEIVED) {
            RequestStatusLog::forceCreate($base + [
                'from_status' => InventoryRequest::APPROVED,
                'to_status' => InventoryRequest::RECEIVED,
                'user_id' => $staff->id,
                'created_at' => $date->copy()->addDay(),
            ]);
        }
    }

    private function seedMovementHistory($items, User $staff): void
    {
        $prices = InventoryItem::pluck('unit_price', 'name');

        $history = [
            [$staff, StockTransaction::REQUEST_APPROVAL, 'Jasmine Rice', 25, 'Received IR-2026-002', 22],
            [$staff, StockTransaction::REQUEST_APPROVAL, 'Cooking Oil', 10, 'Received IR-2026-002', 22],
            [$staff, StockTransaction::STOCK_IN, 'Coconut Milk', 12, 'Supplier delivery', 5],
            [$staff, StockTransaction::STOCK_OUT, 'Chicken Breast', 4, 'Lunch service', 3],
            [$staff, StockTransaction::STOCK_OUT, 'Fresh Tomatoes', 2, 'Salad bar', 2],
            [$staff, StockTransaction::STOCK_OUT, 'Lettuce', 3, 'Spoilage', 1],
        ];

        foreach ($history as [$user, $type, $name, $qty, $notes, $daysAgo]) {
            $when = now()->subDays($daysAgo)->setTime(10, 30);

            StockTransaction::create([
                'inventory_item_id' => $items[$name],
                'user_id' => $user->id,
                'type' => $type,
                'quantity' => $qty,
                'unit_price' => $prices[$name],
                'notes' => $notes,
                'created_at' => $when,
                'updated_at' => $when,
            ]);
        }
    }
}
