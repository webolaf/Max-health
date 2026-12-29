<?php

namespace App\Notifications;

use App\Models\Order;

class NewOrderNotification extends AppNotification
{
    public function __construct(public Order $order) {}

    protected function payload(object $notifiable): array
    {
        return [
            'title' => 'New order received',
            'message' => "{$this->order->store_name} ({$this->order->retailer_code}) placed order {$this->order->order_number} with {$this->order->total_items} product(s).",
            'url' => $this->path('admin.orders.show', $this->order),
            'icon' => 'bi-cart-check',
            'color' => 'primary',
        ];
    }
}
