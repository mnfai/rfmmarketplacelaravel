<?php

namespace App\Http\Controllers;

use App\Imports\ShopeeImport;
use App\Imports\TikTokImport;
use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\ImportLog;
use App\Models\Order;
use App\Models\OrderFollowup;
use App\Services\CustomerRFMService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportController extends Controller
{
    public function index()
    {
        $shopeeHistory = ImportLog::where('platform', 'shopee')
            ->with('uploader')
            ->latest()
            ->limit(5)
            ->get();

        $tiktokHistory = ImportLog::where('platform', 'tiktok')
            ->with('uploader')
            ->latest()
            ->limit(5)
            ->get();

        // Keep last-import shorthand for the upload cards
        $lastShopee = $shopeeHistory->first();
        $lastTiktok = $tiktokHistory->first();

        return view('import', compact('lastShopee', 'lastTiktok', 'shopeeHistory', 'tiktokHistory'));
    }

    // ── Standard (non-streaming) import ──────────────────────────────────

    public function shopee(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx', 'max:10240']]);
        return $this->runImport($request, new ShopeeImport(), 'shopee');
    }

    public function tiktok(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx', 'max:10240']]);
        return $this->runImport($request, new TikTokImport(), 'tiktok');
    }

    private function runImport(Request $request, $importer, string $platform)
    {
        try {
            Excel::import($importer, $request->file('file'));
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal memproses file: ' . $e->getMessage());
        }

        $warnings = $importer->hasDeliveryColumns ? []
            : ['Kolom tanggal pengiriman tidak ditemukan — follow-up otomatis tidak dibuat untuk batch ini.'];

        $log = ImportLog::create([
            'platform'          => $platform,
            'filename'          => $request->file('file')->getClientOriginalName(),
            'rows_processed'    => $importer->rowsProcessed,
            'rows_imported'     => $importer->rowsImported,
            'rows_skipped'      => $importer->rowsSkipped,
            'new_customers'     => $importer->newCustomers,
            'updated_customers' => $importer->updatedCustomers,
            'errors'            => count($importer->errors) ? $importer->errors : null,
            'order_ids'         => $importer->insertedOrderIds ?: null,
            'imported_by'       => auth()->id(),
        ]);

        (new CustomerRFMService())->recalculateAll();

        return redirect()->route('import.index')->with('import_result', [
            'platform'          => $platform,
            'log_id'            => $log->id,
            'rows_processed'    => $importer->rowsProcessed,
            'rows_imported'     => $importer->rowsImported,
            'rows_skipped'      => $importer->rowsSkipped,
            'new_customers'     => $importer->newCustomers,
            'updated_customers' => $importer->updatedCustomers,
            'errors'            => $importer->errors,
            'warnings'          => $warnings,
        ]);
    }

    // ── Streaming import (SSE progress) ──────────────────────────────────

    public function shopeeStream(Request $request): StreamedResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx', 'max:10240']]);
        $path         = $request->file('file')->store('imports/temp');
        $originalName = $request->file('file')->getClientOriginalName();
        $userId       = auth()->id();

        return $this->streamImport(
            storage_path('app/private/' . $path),
            $path, $originalName, $userId,
            new ShopeeImport(), 'shopee'
        );
    }

    public function tiktokStream(Request $request): StreamedResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx', 'max:10240']]);
        $path         = $request->file('file')->store('imports/temp');
        $originalName = $request->file('file')->getClientOriginalName();
        $userId       = auth()->id();

        return $this->streamImport(
            storage_path('app/private/' . $path),
            $path, $originalName, $userId,
            new TikTokImport(), 'tiktok'
        );
    }

    private function streamImport(
        string $fullPath, string $storagePath, string $originalName,
        int $userId, $importer, string $platform
    ): StreamedResponse {
        session()->save();

        return response()->stream(function () use (
            $fullPath, $storagePath, $originalName, $userId, $importer, $platform
        ) {
            while (ob_get_level() > 0) ob_end_flush();

            $emit = function (string $stage, int $percent, string $message) {
                $data = json_encode(['stage' => $stage, 'percent' => $percent, 'message' => $message]);
                echo "data: {$data}\n\n";
                flush();
            };

            $importer->onProgress = $emit;

            try {
                Excel::import($importer, $fullPath);

                $emit('rfm', 88, 'Menghitung segmen RFM...');
                (new CustomerRFMService())->recalculateAll();
                $emit('rfm', 95, 'Segmen RFM diperbarui.');

                $warnings = $importer->hasDeliveryColumns ? []
                    : ['Kolom tanggal pengiriman tidak ditemukan — follow-up otomatis tidak dibuat untuk batch ini.'];

                $log = ImportLog::create([
                    'platform'          => $platform,
                    'filename'          => $originalName,
                    'rows_processed'    => $importer->rowsProcessed,
                    'rows_imported'     => $importer->rowsImported,
                    'rows_skipped'      => $importer->rowsSkipped,
                    'new_customers'     => $importer->newCustomers,
                    'updated_customers' => $importer->updatedCustomers,
                    'errors'            => count($importer->errors) ? $importer->errors : null,
                    'order_ids'         => $importer->insertedOrderIds ?: null,
                    'imported_by'       => $userId,
                ]);

                $stats = [
                    'platform'          => $platform,
                    'log_id'            => $log->id,
                    'rows_processed'    => $importer->rowsProcessed,
                    'rows_imported'     => $importer->rowsImported,
                    'rows_skipped'      => $importer->rowsSkipped,
                    'new_customers'     => $importer->newCustomers,
                    'updated_customers' => $importer->updatedCustomers,
                    'errors'            => $importer->errors,
                    'warnings'          => $warnings,
                ];

                session(['import_result' => $stats]);
                session()->save();

                $payload = json_encode(['done' => true, 'percent' => 100, 'stats' => $stats]);
                echo "data: {$payload}\n\n";
                flush();

            } catch (\Exception $e) {
                $payload = json_encode(['error' => true, 'message' => $e->getMessage()]);
                echo "data: {$payload}\n\n";
                flush();
            } finally {
                Storage::delete($storagePath);
            }
        }, 200, [
            'Content-Type'      => 'text/event-stream',
            'Cache-Control'     => 'no-cache, no-store',
            'X-Accel-Buffering' => 'no',
            'Connection'        => 'keep-alive',
        ]);
    }

    // ── Feature A: Delete individual import batch ─────────────────────────

    public function destroy(ImportLog $importLog): RedirectResponse
    {
        // Only uploader or admin can delete
        if (auth()->id() !== $importLog->imported_by && !auth()->user()->isAdmin()) {
            abort(403, 'Anda tidak berhak menghapus import ini.');
        }

        $orderIds = $importLog->order_ids ?? [];

        DB::transaction(function () use ($orderIds, $importLog) {
            if (!empty($orderIds)) {
                // 1. Delete order_followups
                OrderFollowup::whereIn('order_id', $orderIds)->delete();

                // 2. Get affected customers before deleting orders
                $affectedCustomers = Order::whereIn('id', $orderIds)
                    ->select('customer_username', 'platform')
                    ->distinct()
                    ->get();

                // 3. Delete orders
                Order::whereIn('id', $orderIds)->delete();

                // 4. Recalculate each affected customer's totals
                foreach ($affectedCustomers as $affected) {
                    $customer = Customer::where('username', $affected->customer_username)
                        ->where('platform', $affected->platform)
                        ->first();

                    if (!$customer) continue;

                    $remaining = Order::where('customer_username', $customer->username)
                        ->where('platform', $customer->platform)
                        ->selectRaw('COUNT(*) as cnt, SUM(total_amount) as spend, MAX(ordered_at) as latest, MAX(product_name) as last_prod')
                        ->first();

                    if (!$remaining || $remaining->cnt == 0) {
                        FollowUp::where('customer_id', $customer->id)->delete();
                        $customer->delete();
                    } else {
                        $customer->update([
                            'total_orders'  => $remaining->cnt,
                            'total_spend'   => $remaining->spend,
                            'last_order_at' => $remaining->latest,
                            'last_product'  => $remaining->last_prod,
                        ]);
                    }
                }
            }

            $importLog->delete();
            (new CustomerRFMService())->recalculateAll();
        });

        return redirect()->route('import.index')
            ->with('success', 'Import berhasil dihapus dan data terkait telah disesuaikan.');
    }

    // ── Feature B: Clear all platform data (admin only) ───────────────────

    public function clearPlatform(string $platform): JsonResponse
    {
        if (!in_array($platform, ['shopee', 'tiktok'])) {
            return response()->json(['success' => false, 'message' => 'Platform tidak valid'], 422);
        }

        $platformLabel = $platform === 'shopee' ? 'Shopee' : 'TikTok Shop';

        DB::transaction(function () use ($platform) {
            $orderIds    = Order::where('platform', $platform)->pluck('id')->toArray();
            $customerIds = Customer::where('platform', $platform)->pluck('id')->toArray();

            if (!empty($orderIds))    OrderFollowup::whereIn('order_id', $orderIds)->delete();
            if (!empty($customerIds)) FollowUp::whereIn('customer_id', $customerIds)->delete();

            Order::where('platform', $platform)->delete();
            Customer::where('platform', $platform)->delete();
            ImportLog::where('platform', $platform)->delete();

            (new CustomerRFMService())->recalculateAll();
        });

        Log::warning('Platform data cleared', [
            'platform'   => $platform,
            'cleared_by' => auth()->user()->email,
            'timestamp'  => now()->toISOString(),
        ]);

        return response()->json(['success' => true, 'message' => "Semua data {$platformLabel} berhasil dihapus."]);
    }
}
