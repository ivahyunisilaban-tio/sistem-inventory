<?php

namespace App\Services;

use App\Models\Item;
use App\Models\StockOpname;
use App\Models\User;
use App\Notifications\LowStockNotification;
use App\Notifications\StockActivityNotification;
use App\Notifications\StockOpnameNotification;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class NotificationService
{
    /**
     * Mengambil pengguna berdasarkan slug role.
     */
    private function usersByRoles(array $roles): Collection
    {
        return User::whereHas('role', function ($query) use ($roles) {
            $query->whereIn('slug', $roles);
        })->get();
    }

    /**
     * Mengirim notifikasi stok minimum.
     */
    public function notifyLowStock(
        Item $item,
        int $currentStock
    ): void {
        if (
            $item->trashed() ||
            !$item->is_active ||
            $currentStock > (int) $item->minimum_stock
        ) {
            return;
        }

        $users = $this->usersByRoles([
            'admin',
            'staf-gudang',
            'pimpinan',
        ]);

        foreach ($users as $user) {
            $alreadyNotified = $user->unreadNotifications()
                ->where('type', LowStockNotification::class)
                ->where('data->item_id', $item->id)
                ->exists();

            if (!$alreadyNotified) {
                $user->notify(
                    new LowStockNotification(
                        $item,
                        $currentStock,
                        (int) $item->minimum_stock
                    )
                );
            }
        }
    }

    /**
     * Mengirim notifikasi aktivitas barang masuk atau keluar.
     * Penerima: Admin dan Pimpinan.
     */
    public function notifyStockActivity(
        string $activity,
        string $message,
        ?string $transactionCode = null
    ): void {
        if (!in_array($activity, ['Barang Masuk', 'Barang Keluar'], true)) {
            throw new InvalidArgumentException(
                'Jenis aktivitas stok tidak valid.'
            );
        }

        $users = $this->usersByRoles([
            'admin',
            'pimpinan',
        ]);

        foreach ($users as $user) {
            $user->notify(
                new StockActivityNotification(
                    $activity,
                    $message,
                    $transactionCode
                )
            );
        }
    }

    /**
     * Mengirim notifikasi perubahan status Stock Opname.
     */
    public function notifyStockOpname(
        StockOpname $opname,
        string $status,
        string $message
    ): void {
        if (!in_array($status, ['pending', 'approved', 'rejected'], true)) {
            throw new InvalidArgumentException(
                'Status Stock Opname tidak valid.'
            );
        }

        $recipients = $this->usersByRoles([
            'admin',
            'staf-gudang',
            'pimpinan',
        ]);

        // Pembuat Stock Opname juga menerima notifikasi.
        $creator = User::find($opname->user_id);

        if ($creator) {
            $recipients->push($creator);
        }

        // Menghindari penerima yang sama mendapatkan dua notifikasi.
        $recipients = $recipients->unique('id');

        foreach ($recipients as $user) {
            $user->notify(
                new StockOpnameNotification(
                    $status,
                    $opname->opname_code,
                    $message
                )
            );
        }
    }

    /**
     * Memeriksa jumlah stok seluruh lokasi barang.
     */
    public function checkItemStock(Item $item): void
    {
        if ($item->trashed() || !$item->is_active) {
            return;
        }

        $currentStock = (int) $item->stocks()->sum('quantity');

        $this->notifyLowStock($item, $currentStock);
    }
}
