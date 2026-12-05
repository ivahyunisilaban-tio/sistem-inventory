<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StockOpnameNotification extends Notification
{
    use Queueable;

    protected string $status;

    protected string $opnameCode;

    protected string $message;

    public function __construct(
        string $status,
        string $opnameCode,
        string $message
    ) {
        $this->status = $status;
        $this->opnameCode = $opnameCode;
        $this->message = $message;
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
        $statusLabel = match ($this->status) {
            'pending' => 'Menunggu Persetujuan',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            default => ucfirst($this->status),
        };

        return [
            'type' => 'stock_opname',

            'status' => $this->status,

            'status_label' => $statusLabel,

            'title' => 'Pembaruan Stock Opname',

            'message' => $this->message,

            'opname_code' => $this->opnameCode,

            'updated_at' => now()->toDateTimeString(),

            'url' => route('stock-opnames.index'),
        ];
    }
}
