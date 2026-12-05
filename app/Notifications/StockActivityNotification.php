<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StockActivityNotification extends Notification
{
    use Queueable;

    protected string $activity;

    protected string $message;

    protected ?string $transactionCode;

    public function __construct(
        string $activity,
        string $message,
        ?string $transactionCode = null
    ) {
        $this->activity = $activity;
        $this->message = $message;
        $this->transactionCode = $transactionCode;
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
        $url = match ($this->activity) {
            'Barang Masuk' => route('stock-ins.index'),
            'Barang Keluar' => route('stock-outs.index'),
            default => route('dashboard'),
        };

        return [
            'type' => 'stock_activity',

            'activity' => $this->activity,

            'title' => 'Aktivitas ' . $this->activity,

            'message' => $this->message,

            'transaction_code' => $this->transactionCode,

            'created_by' => auth()->id(),

            'created_at' => now()->toDateTimeString(),

            'url' => $url,
        ];
    }
}
