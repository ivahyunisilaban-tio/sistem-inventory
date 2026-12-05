<?php

namespace App\Notifications;

use App\Models\Item;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LowStockNotification extends Notification
{
    use Queueable;

    protected Item $item;

    protected int $currentStock;

    protected int $minimumStock;

    public function __construct(
        Item $item,
        int $currentStock,
        int $minimumStock
    ) {
        $this->item = $item;
        $this->currentStock = $currentStock;
        $this->minimumStock = $minimumStock;
    }

    /**
     * Saluran pengiriman notifikasi.
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Data notifikasi yang disimpan ke database.
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'low_stock',

            'title' => 'Peringatan Stok Minimum',

            'message' => 'Stok barang ' . $this->item->name .
                ' telah mencapai atau berada di bawah batas minimum. ' .
                'Segera lakukan pengisian stok.',

            'item_id' => $this->item->id,

            'item_code' => $this->item->code,

            'item_name' => $this->item->name,

            'current_stock' => $this->currentStock,

            'minimum_stock' => $this->minimumStock,

            'checked_at' => now()->toDateTimeString(),

            'url' => route('stocks.index'),
        ];
    }
}
