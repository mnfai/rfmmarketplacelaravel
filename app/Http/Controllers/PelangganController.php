<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class PelangganController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                  ->orWhere('phone', 'ilike', "%{$search}%")
                  ->orWhere('username', 'ilike', "%{$search}%");
            });
        }

        if ($platform = $request->input('platform')) {
            $query->where('platform', $platform);
        }

        if ($stage = $request->input('stage')) {
            $query->where('tag', $stage);
        }

        $totalAll = Customer::count();

        if ($request->input('export') === '1') {
            return $this->exportCsv($query);
        }

        $customers = $query->orderByDesc('last_order_at')->paginate(15)->withQueryString();

        return view('pelanggan.index', compact('customers', 'totalAll'));
    }

    public function show(int $id)
    {
        $customer = Customer::findOrFail($id);
        $followUp = $customer->followUp;
        $orders   = Order::where('customer_username', $customer->username)
            ->where('platform', $customer->platform)
            ->orderByDesc('ordered_at')
            ->get();

        return view('pelanggan.show', compact('customer', 'followUp', 'orders'));
    }

    private function exportCsv($query)
    {
        $bom      = "\xEF\xBB\xBF";
        $headers  = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="pelanggan_' . now()->format('Ymd_His') . '.csv"',
        ];

        $callback = function () use ($bom, $query) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, $bom);
            fputcsv($handle, ['No', 'Nama', 'Username', 'No. HP', 'Platform', 'Stage', 'RFM Segment', 'Total Order', 'Total Spend', 'Last Order']);

            $i = 1;
            $query->chunk(500, function ($customers) use ($handle, &$i) {
                foreach ($customers as $c) {
                    fputcsv($handle, [
                        $i++,
                        $c->name ?? '',
                        $c->username,
                        $c->phone ?? '',
                        ucfirst($c->platform),
                        $c->tag_label,
                        $c->segment_label ?? '',
                        $c->total_orders,
                        $c->total_spend,
                        $c->last_order_at?->format('d M Y') ?? '',
                    ]);
                }
            });
            fclose($handle);
        };

        return Response::stream($callback, 200, $headers);
    }
}
