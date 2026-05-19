<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderFollowup;
use Carbon\Carbon;

class OrderFollowupService
{
    public function createForOrder(Order $order): void
    {
        // shipped touchpoint: due = shipped_date
        if ($order->shipped_date) {
            $this->createIfNotExists($order->id, 'shipped', $order->shipped_date);
        }

        // d14 touchpoint: due = delivery_date + 14 days
        if ($order->delivery_date) {
            $d14 = $order->delivery_date->copy()->addDays(14);
            $this->createIfNotExists($order->id, 'd14', $d14);

            // d35 touchpoint: due = delivery_date + 35 days
            $d35 = $order->delivery_date->copy()->addDays(35);
            $this->createIfNotExists($order->id, 'd35', $d35);
        }
    }

    private function createIfNotExists(int $orderId, string $touchpoint, Carbon $dueDate): void
    {
        $exists = OrderFollowup::where('order_id', $orderId)
            ->where('touchpoint', $touchpoint)
            ->exists();

        if (!$exists) {
            OrderFollowup::create([
                'order_id'   => $orderId,
                'touchpoint' => $touchpoint,
                'status'     => 'pending',
                'due_date'   => $dueDate->toDateString(),
            ]);
        }
    }
}
