<?php

namespace App\Notifications;

use App\Models\Product;

class ProductUnavailableNotification extends AppNotification
{
    public function __construct(public Product $product) {}

    protected function payload(object $notifiable): array
    {
        return [
            'title' => 'Product out of stock',
            'message' => "{$this->product->name} ({$this->product->sku}) has run out of available quantity and is now Out of Stock.",
            'url' => $this->path('admin.stock.index', ['search' => $this->product->sku]),
            'icon' => 'bi-box-seam',
            'color' => 'danger',
        ];
    }
}
