<?php

namespace App\Notifications;

use App\Models\Order;

class OrderStatusNotification extends AppNotification
{
    protected const ICONS = [
        'confirmed' => ['bi-check2-circle', 'success'],
        'processing' => ['bi-gear', 'secondary'],
        'dispatched' => ['bi-truck', 'primary'],
        'completed' => ['bi-bag-check', 'success'],
        'rejected' => ['bi-x-circle', 'danger'],
        'cancelled' => ['bi-slash-circle', 'danger'],
    ];

    public function __construct(public Order $order) {}

    protected function payload(object $notifiable): array
    {
        [$icon, $color] = self::ICONS[$this->order->status] ?? ['bi-info-circle', 'secondary'];

        return [
            'title' => 'Order '.$this->order->statusLabel(),
            'message' => "Your order {$this->order->order_number} is now {$this->order->statusLabel()}."
                .($this->order->admin_remarks ? ' Remarks: '.$this->order->admin_remarks : ''),
            'url' => $this->path('retailer.orders.show', $this->order),
            'icon' => $icon,
            'color' => $color,
        ];
    }
}
