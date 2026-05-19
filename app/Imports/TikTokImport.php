<?php

namespace App\Imports;

use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\Order;
use App\Models\OrderFollowup;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use Maatwebsite\Excel\Concerns\WithStartRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class TikTokImport implements ToCollection, WithHeadingRow, WithStartRow, WithCalculatedFormulas
{
    public int   $rowsProcessed    = 0;
    public int   $rowsImported     = 0;
    public int   $rowsSkipped      = 0;
    public int   $newCustomers     = 0;
    public int   $updatedCustomers = 0;
    public array $errors           = [];
    public bool  $hasDeliveryColumns = false;
    public array $insertedOrderIds = [];

    /** @var \Closure|null  Set by streaming controller to emit SSE progress events. */
    public ?\Closure $onProgress = null;

    // Row 2 in TikTok exports is a column description row, not data
    public function startRow(): int
    {
        return 3;
    }

    public function collection(Collection $rows): void
    {
        set_time_limit(600);
        ini_set('memory_limit', '512M');

        $now         = now();
        $validOrders = [];

        $this->emit('parsing', 5, 'Membaca file...');

        // ── PASS 1: Parse all rows (zero DB ops) ──────────────────────────
        foreach ($rows as $row) {
            $this->rowsProcessed++;
            try {
                $parsed = $this->parseRow($row->toArray(), $this->rowsProcessed);
                if ($parsed === null) {
                    $this->rowsSkipped++;
                } else {
                    $validOrders[] = $parsed;
                    if ($parsed['shipped_date'] || $parsed['delivery_date']) {
                        $this->hasDeliveryColumns = true;
                    }
                }
            } catch (\Exception $e) {
                $this->errors[]  = ['row' => $this->rowsProcessed, 'reason' => $e->getMessage()];
                $this->rowsSkipped++;
            }
        }

        $this->emit('parsing', 20, "Selesai membaca {$this->rowsProcessed} baris.");

        if (empty($validOrders)) {
            return;
        }

        // ── Deduplicate within file ────────────────────────────────────────
        $deduped = [];
        foreach ($validOrders as $o) {
            if (!isset($deduped[$o['order_number']])) {
                $deduped[$o['order_number']] = $o;
            } else {
                $this->rowsSkipped++;
            }
        }
        $validOrders = array_values($deduped);

        // ── PASS 2: ONE query to find all existing order numbers ───────────
        $this->emit('checking', 28, 'Memeriksa duplikat...');

        $allNumbers    = array_column($validOrders, 'order_number');
        $existingNums  = Order::whereIn('order_number', $allNumbers)
            ->pluck('order_number')
            ->flip()
            ->toArray();

        $newOrders = array_values(array_filter(
            $validOrders,
            fn($o) => !isset($existingNums[$o['order_number']])
        ));

        $this->rowsSkipped += count($validOrders) - count($newOrders);

        $this->emit('checking', 35, count($newOrders) . ' pesanan baru ditemukan.');

        if (empty($newOrders)) {
            return;
        }

        // ── PASS 3: Bulk insert orders ─────────────────────────────────────
        $this->emit('orders', 38, 'Menyimpan pesanan...');

        $insertedOrders = [];
        foreach (array_chunk($newOrders, 500) as $chunk) {
            $insertData = array_map(fn($o) => $this->toOrderRow($o, $now), $chunk);
            Order::upsert($insertData, ['order_number'], []);
            $nums   = array_column($chunk, 'order_number');
            $loaded = Order::whereIn('order_number', $nums)->get()->keyBy('order_number');
            foreach ($loaded as $o) {
                $insertedOrders[] = $o;
            }
        }
        $this->rowsImported     = count($insertedOrders);
        $this->insertedOrderIds = array_map(fn($o) => $o->id, $insertedOrders);

        $this->emit('orders', 50, "{$this->rowsImported} pesanan disimpan.");

        // ── PASS 4: Batch customer upserts ─────────────────────────────────
        $this->emit('customers', 52, 'Memproses data pelanggan...');

        $customerGroups = [];
        foreach ($newOrders as $o) {
            $key = $o['customer_username'];
            if (!isset($customerGroups[$key])) {
                $customerGroups[$key] = [
                    'username'      => $o['customer_username'],
                    'name'          => $o['customer_name'],
                    'phone'         => $o['customer_phone'],
                    'total_orders'  => 0,
                    'total_spend'   => 0,
                    'last_order_at' => null,
                    'last_product'  => null,
                ];
            }
            $g = &$customerGroups[$key];
            $g['total_orders']++;
            $g['total_spend'] += $o['total_amount'];
            if (!$g['last_order_at'] || $o['ordered_at'] > $g['last_order_at']) {
                $g['last_order_at'] = $o['ordered_at'];
                $g['last_product']  = $o['product_name'];
            }
            unset($g);
        }

        $usernames         = array_keys($customerGroups);
        $existingCustomers = Customer::where('platform', 'tiktok')
            ->whereIn('username', $usernames)
            ->get()
            ->keyBy('username');

        $chunks      = array_chunk(array_values($customerGroups), 200);
        $totalChunks = count($chunks);

        foreach ($chunks as $chunkIdx => $chunk) {
            [$newCount, $updCount] = DB::transaction(function () use ($chunk, $existingCustomers) {
                $newCount = 0;
                $updCount = 0;
                foreach ($chunk as $data) {
                    $existing = $existingCustomers->get($data['username']);
                    if ($existing) {
                        $updates = [
                            'total_orders' => $existing->total_orders + $data['total_orders'],
                            'total_spend'  => $existing->total_spend  + $data['total_spend'],
                        ];
                        if (!$existing->last_order_at || $data['last_order_at'] > $existing->last_order_at) {
                            $updates['last_order_at'] = $data['last_order_at'];
                            $updates['last_product']  = $data['last_product'];
                        }
                        if (!$existing->name  && $data['name'])  $updates['name']  = $data['name'];
                        if (!$existing->phone && $data['phone']) $updates['phone'] = $data['phone'];
                        $existing->update($updates);
                        $updCount++;
                    } else {
                        $customer = Customer::create([
                            'username'      => $data['username'],
                            'platform'      => 'tiktok',
                            'name'          => $data['name'],
                            'phone'         => $data['phone'],
                            'total_orders'  => $data['total_orders'],
                            'total_spend'   => $data['total_spend'],
                            'last_order_at' => $data['last_order_at'],
                            'last_product'  => $data['last_product'],
                            'tag'           => 'new',
                        ]);
                        FollowUp::create([
                            'customer_id'    => $customer->id,
                            'contact_status' => 'belum_dihubungi',
                        ]);
                        $newCount++;
                    }
                }
                return [$newCount, $updCount];
            });

            $this->newCustomers     += $newCount;
            $this->updatedCustomers += $updCount;

            $pct = 52 + (int)(($chunkIdx + 1) / max($totalChunks, 1) * 23);
            $this->emit('customers', $pct, "Pelanggan: {$this->newCustomers} baru, {$this->updatedCustomers} diperbarui.");
        }

        // ── PASS 5: Bulk insert order_followups ───────────────────────────
        $this->emit('followups', 78, 'Membuat tugas follow-up...');

        $followupData = [];
        foreach ($insertedOrders as $order) {
            if ($order->shipped_date) {
                $followupData[] = [
                    'order_id'   => $order->id,
                    'touchpoint' => 'shipped',
                    'status'     => 'pending',
                    'due_date'   => $order->shipped_date->toDateString(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if ($order->delivery_date) {
                $followupData[] = [
                    'order_id'   => $order->id,
                    'touchpoint' => 'd14',
                    'status'     => 'pending',
                    'due_date'   => $order->delivery_date->copy()->addDays(14)->toDateString(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $followupData[] = [
                    'order_id'   => $order->id,
                    'touchpoint' => 'd35',
                    'status'     => 'pending',
                    'due_date'   => $order->delivery_date->copy()->addDays(35)->toDateString(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($followupData, 500) as $chunk) {
            OrderFollowup::upsert($chunk, ['order_id', 'touchpoint'], []);
        }

        $this->emit('followups', 85, count($followupData) . ' tugas follow-up dibuat.');
    }

    private function parseRow(array $row, int $rowNum): ?array
    {
        $orderNumber    = trim(
            $row['order_id']  ?? $row['order_id_']  ??
            $row['order_id1'] ?? ''
        );
        $username       = strtolower(trim(
            $row['buyer_username']  ?? $row['buyer_username_'] ??
            $row['username']        ?? $row['buyer']           ?? ''
        ));
        $name           = trim(
            $row['recipient'] ?? $row['nama_penerima'] ?? $row['recipient_name'] ?? ''
        ) ?: null;
        $phone          = $this->normalizePhone(
            $row['phone_']    ?? $row['phone']        ??
            $row['phone_number'] ?? $row['nomor_telepon'] ?? ''
        );
        $product        = trim(
            $row['product_name'] ?? $row['nama_produk'] ?? ''
        );
        $quantity       = (int) ($row['quantity'] ?? $row['qty'] ?? 1);
        $amount         = $this->parseAmount(
            $row['order_amount']              ??
            $row['total_amount']              ??
            $row['grand_total']               ??
            $row['total_settlement_amount']   ??
            $row['subtotal']                  ?? '0'
        );
        $orderedAt      = $this->parseDate(
            $row['order_create_time'] ??
            $row['created_time']      ??
            $row['order_date']        ??
            $row['waktu_pesanan']     ?? ''
        );
        $orderStatus    = trim($row['order_status'] ?? $row['status'] ?? '');
        $deliveryStatus = trim($row['delivery_status'] ?? '') ?: null;
        $shippedDate    = $this->parseDate(
            $row['shipped_time']     ??
            $row['ship_time']        ??
            $row['waktu_pengiriman'] ?? null
        );
        $deliveryDate   = $this->parseDate(
            $row['delivered_time']   ??
            $row['delivery_date']    ??
            $row['delivered_date']   ??
            $row['waktu_diterima']   ?? null
        );

        // Fix 1: silent skip — legitimately empty in cancelled/refunded rows
        if (!$orderNumber || !$username || !$product) {
            return null;
        }

        // Hard errors: amount or date missing indicates real data corruption
        if (!$amount || !$orderedAt) {
            $missing = [];
            if (!$amount)    $missing[] = 'Order Amount';
            if (!$orderedAt) $missing[] = 'Order Create Time';
            throw new \Exception('Kolom wajib kosong: ' . implode(', ', $missing));
        }

        return [
            'order_number'      => $orderNumber,
            'customer_username' => $username,
            'customer_name'     => $name,
            'customer_phone'    => $phone,
            'product_name'      => $product,
            'quantity'          => $quantity,
            'total_amount'      => $amount,
            'order_status'      => $orderStatus,
            'delivery_status'   => $deliveryStatus,
            'shipped_date'      => $shippedDate,
            'delivery_date'     => $deliveryDate,
            'ordered_at'        => $orderedAt,
        ];
    }

    private function toOrderRow(array $o, $now): array
    {
        return [
            'order_number'      => $o['order_number'],
            'platform'          => 'tiktok',
            'customer_username' => $o['customer_username'],
            'customer_name'     => $o['customer_name'],
            'customer_phone'    => $o['customer_phone'],
            'product_name'      => $o['product_name'],
            'quantity'          => $o['quantity'],
            'total_amount'      => $o['total_amount'],
            'order_status'      => $o['order_status'],
            'delivery_status'   => $o['delivery_status'],
            'shipped_date'      => $o['shipped_date']?->toDateString(),
            'delivery_date'     => $o['delivery_date']?->toDateString(),
            'ordered_at'        => $o['ordered_at']?->toDateString(),
            'created_at'        => $now,
            'updated_at'        => $now,
        ];
    }

    private function emit(string $stage, int $percent, string $message): void
    {
        if ($this->onProgress) {
            ($this->onProgress)($stage, $percent, $message);
        }
    }

    private function normalizePhone($value): ?string
    {
        if (!$value) return null;
        $digits = preg_replace('/\D/', '', (string) $value);
        if (!$digits) return null;
        if (str_starts_with($digits, '62')) {
            $digits = '0' . substr($digits, 2);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '0' . $digits;
        }
        return $digits;
    }

    private function parseAmount($value): int
    {
        if (!$value) return 0;
        return (int) preg_replace('/[^0-9]/', '', (string) $value);
    }

    private function parseDate($value): ?Carbon
    {
        if (!$value) return null;
        if (is_numeric($value) && $value > 40000) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject($value));
            } catch (\Exception) {}
        }
        $formats = [
            'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d',
            'd/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y',
            'd-m-Y H:i:s', 'd-m-Y H:i', 'd-m-Y',
            'm/d/Y H:i:s', 'm/d/Y',
        ];
        foreach ($formats as $fmt) {
            try {
                return Carbon::createFromFormat($fmt, trim((string) $value));
            } catch (\Exception) {}
        }
        try {
            return Carbon::parse((string) $value);
        } catch (\Exception) {}
        return null;
    }
}
