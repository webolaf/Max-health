<?php

namespace App\Notifications;

use App\Models\Order;

class OrderModifiedNotification extends AppNotification
{
    public function __construct(public Order $order) {}

    protected function payload(object $notifiable): array
    {
        return [
            'title' => 'Order modified — your confirmation needed',
            'message' => "Max Health Care changed the quantities on order {$this->order->order_number}. Please review and accept or decline.",
            'url' => $this->path('retailer.orders.show', $this->order),
            'icon' => 'bi-pencil-square',
            'color' => 'warning',
        ];
    }
}
