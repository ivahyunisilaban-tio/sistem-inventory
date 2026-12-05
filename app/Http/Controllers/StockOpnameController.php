<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Stock;
use App\Models\StockOpname;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockOpnameController extends Controller
{
    /**
     * Menampilkan daftar stock opname.
     */
    public function index(Request $request)
    {
        $query = StockOpname::with([
            'warehouse',
            'user',
            'approver',
            'details.item',
            'details.warehouseLocation',
        ])->withCount('details');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('opname_code', 'like', "%{$search}%")
                    ->orWhereHas('warehouse', function ($warehouseQuery) use ($search) {
                        $warehouseQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $stockOpnames = $query->latest()
            ->paginate(10)
            ->withQueryString();

        return view('stock_opnames.index', [
            'opnames' => $stockOpnames,
        ]);
    }

    /**
     * Menampilkan form tambah stock opname.
     */
    public function create()
    {
        $warehouses = Warehouse::with('locations')
            ->orderBy('name')
            ->get();

        $items = Item::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('stock_opnames.create', compact(
            'warehouses',
            'items'
        ));
    }

    /**
     * Menyimpan stock opname baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => [
                'required',
                'exists:warehouses,id',
            ],
            'opname_date' => [
                'required',
                'date',
            ],
            'notes' => [
                'nullable',
                'string',
            ],
            'details' => [
                'required',
                'array',
                'min:1',
            ],
            'details.*.item_id' => [
                'required',
                'exists:items,id',
            ],
            'details.*.warehouse_location_id' => [
                'required',
                'exists:warehouse_locations,id',
            ],
            'details.*.physical_quantity' => [
                'required',
                'integer',
                'min:0',
            ],
        ]);

        $result = DB::transaction(function () use ($validated) {

            $opnameCode = 'SO-'
                . now()->format('Ymd')
                . '-'
                . strtoupper(Str::random(6));

            $stockOpname = StockOpname::create([
                'opname_code' => $opnameCode,
                'warehouse_id' => $validated['warehouse_id'],
                'user_id' => auth()->id(),
                'opname_date' => $validated['opname_date'],
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
            ]);

            $auditDetails = [];
            $processedLocations = [];

            foreach ($validated['details'] as $detail) {

                $locationId = (int) $detail['warehouse_location_id'];
                $itemId = (int) $detail['item_id'];

                $uniqueKey = $itemId . '-' . $locationId;

                if (isset($processedLocations[$uniqueKey])) {
                    throw ValidationException::withMessages([
                        'details' => 'Barang dan lokasi rak yang sama tidak boleh dimasukkan lebih dari satu kali.',
                    ]);
                }

                $processedLocations[$uniqueKey] = true;

                $location = WarehouseLocation::whereKey($locationId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $location->warehouse_id !== (int) $validated['warehouse_id']) {
                    throw ValidationException::withMessages([
                        'details' => 'Lokasi rak tidak sesuai dengan gudang yang dipilih.',
                    ]);
                }

                $item = Item::whereKey($itemId)
                    ->where('is_active', true)
                    ->first();

                if (!$item) {
                    throw ValidationException::withMessages([
                        'details' => 'Barang tidak ditemukan atau sedang tidak aktif.',
                    ]);
                }

                $stock = Stock::where('item_id', $itemId)
                    ->where('warehouse_location_id', $locationId)
                    ->lockForUpdate()
                    ->first();

                $systemQuantity = $stock ? (int) $stock->quantity : 0;
                $physicalQuantity = (int) $detail['physical_quantity'];
                $difference = $physicalQuantity - $systemQuantity;

                $stockOpname->details()->create([
                    'item_id' => $itemId,
                    'warehouse_location_id' => $locationId,
                    'system_quantity' => $systemQuantity,
                    'physical_quantity' => $physicalQuantity,
                    'difference' => $difference,
                ]);

                $auditDetails[] = [
                    'item_id' => $itemId,
                    'item_name' => $item->name,
                    'location' => $location->rack_code,
                    'system_quantity' => $systemQuantity,
                    'physical_quantity' => $physicalQuantity,
                    'difference' => $difference,
                ];
            }

            return [
                'stock_opname' => $stockOpname,
                'details' => $auditDetails,
            ];
        });

        $savedOpname = $result['stock_opname'];

        // AUDIT LOG
        app(AuditLogService::class)->created(
            'Stock Opname',
            'Membuat stock opname: ' . $savedOpname->opname_code,
            [
                'opname_code' => $savedOpname->opname_code,
                'warehouse_id' => $savedOpname->warehouse_id,
                'opname_date' => $savedOpname->opname_date,
                'status' => $savedOpname->status,
                'details' => $result['details'],
            ]
        );

        // NOTIFIKASI STOCK OPNAME BARU
        app(NotificationService::class)->notifyStockOpname(
            $savedOpname,
            'pending',
            'Stock opname ' . $savedOpname->opname_code
                . ' telah dibuat dan menunggu persetujuan Admin.'
        );

        return redirect()
            ->route('stock-opnames.index')
            ->with('success', 'Stock opname berhasil dibuat dan menunggu persetujuan Admin.');
    }

    /**
     * Menyetujui stock opname dan menyesuaikan stok.
     */
    public function approve(Request $request, StockOpname $stockOpname)
    {
        $validated = $request->validate([
            'approval_notes' => [
                'nullable',
                'string',
            ],
        ]);

        $result = DB::transaction(function () use ($stockOpname, $validated) {

            $opname = StockOpname::whereKey($stockOpname->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($opname->status !== 'pending') {
                throw ValidationException::withMessages([
                    'stock_opname' => 'Stock opname ini sudah diproses sebelumnya.',
                ]);
            }

            $details = $opname->details()
                ->orderBy('id')
                ->get();

            $auditDetails = [];
            $affectedItemIds = [];

            foreach ($details as $detail) {

                $location = WarehouseLocation::whereKey(
                    $detail->warehouse_location_id
                )
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $location->warehouse_id !== (int) $opname->warehouse_id) {
                    throw ValidationException::withMessages([
                        'stock_opname' => 'Terdapat lokasi rak yang tidak sesuai dengan gudang stock opname.',
                    ]);
                }

                $stock = Stock::where('item_id', $detail->item_id)
                    ->where('warehouse_location_id', $detail->warehouse_location_id)
                    ->lockForUpdate()
                    ->first();

                $currentQuantity = $stock ? (int) $stock->quantity : 0;

                $adjustment = (int) $detail->physical_quantity - $currentQuantity;

                if (!$stock) {
                    $stock = Stock::create([
                        'item_id' => $detail->item_id,
                        'warehouse_location_id' => $detail->warehouse_location_id,
                        'quantity' => 0,
                    ]);
                }

                $stock->update([
                    'quantity' => $detail->physical_quantity,
                ]);

                $item = Item::find($detail->item_id);

                $affectedItemIds[] = $detail->item_id;

                $auditDetails[] = [
                    'item_id' => $detail->item_id,
                    'item_name' => $item?->name,
                    'location' => $location->rack_code,
                    'previous_quantity' => $currentQuantity,
                    'physical_quantity' => (int) $detail->physical_quantity,
                    'adjustment' => $adjustment,
                ];
            }

            $opname->update([
                'status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'approval_notes' => $validated['approval_notes'] ?? null,
            ]);

            return [
                'opname' => $opname,
                'details' => $auditDetails,
                'affected_item_ids' => array_unique($affectedItemIds),
            ];
        });

        $approvedOpname = $result['opname'];

        // AUDIT LOG PERSETUJUAN
        app(AuditLogService::class)->activity(
            'Stock Opname',
            'Menyetujui stock opname: ' . $approvedOpname->opname_code
        );

        // AUDIT LOG PENYESUAIAN STOK
        app(AuditLogService::class)->updated(
            'Penyesuaian Stok',
            'Penyesuaian stok melalui stock opname: ' . $approvedOpname->opname_code,
            [],
            [
                'opname_code' => $approvedOpname->opname_code,
                'approved_by' => auth()->id(),
                'approval_notes' => $approvedOpname->approval_notes,
                'details' => $result['details'],
            ]
        );

        // NOTIFIKASI STOCK OPNAME DISETUJUI
        $notificationService = app(NotificationService::class);

        $notificationService->notifyStockOpname(
            $approvedOpname,
            'approved',
            'Stock opname ' . $approvedOpname->opname_code
                . ' telah disetujui. Stok barang telah disesuaikan.'
        );

        // PERIKSA STOK MINIMUM SETELAH PENYESUAIAN
        $items = Item::whereIn('id', $result['affected_item_ids'])->get();

        foreach ($items as $item) {
            $notificationService->checkItemStock($item);
        }

        return redirect()
            ->route('stock-opnames.index')
            ->with('success', 'Stock opname berhasil disetujui dan stok telah disesuaikan.');
    }

    /**
     * Menolak stock opname.
     */
    public function reject(Request $request, StockOpname $stockOpname)
    {
        $validated = $request->validate([
            'approval_notes' => [
                'required',
                'string',
            ],
        ]);

        $rejectedOpname = DB::transaction(function () use ($stockOpname, $validated) {

            $opname = StockOpname::whereKey($stockOpname->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($opname->status !== 'pending') {
                throw ValidationException::withMessages([
                    'stock_opname' => 'Stock opname ini sudah diproses sebelumnya.',
                ]);
            }

            $opname->update([
                'status' => 'rejected',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'approval_notes' => $validated['approval_notes'],
            ]);

            return $opname;
        });

        // AUDIT LOG PENOLAKAN
        app(AuditLogService::class)->activity(
            'Stock Opname',
            'Menolak stock opname: ' . $rejectedOpname->opname_code
                . '. Alasan: ' . $rejectedOpname->approval_notes
        );

        // NOTIFIKASI STOCK OPNAME DITOLAK
        app(NotificationService::class)->notifyStockOpname(
            $rejectedOpname,
            'rejected',
            'Stock opname ' . $rejectedOpname->opname_code
                . ' ditolak. Alasan: ' . $rejectedOpname->approval_notes
        );

        return redirect()
            ->route('stock-opnames.index')
            ->with('success', 'Stock opname berhasil ditolak.');
    }
}
