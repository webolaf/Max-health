<?php

namespace App\Notifications;

use App\Models\Order;

class ModificationResponseNotification extends AppNotification
{
    public function __construct(public Order $order, public bool $accepted) {}

    protected function payload(object $notifiable): array
    {
        return [
            'title' => $this->accepted ? 'Modification accepted' : 'Modification declined',
            'message' => "{$this->order->store_name} ".($this->accepted ? 'accepted' : 'declined')." the modified quantities on {$this->order->order_number}.",
            'url' => $this->path('admin.orders.show', $this->order),
            'icon' => $this->accepted ? 'bi-hand-thumbs-up' : 'bi-hand-thumbs-down',
            'color' => $this->accepted ? 'success' : 'danger',
        ];
    }
}
