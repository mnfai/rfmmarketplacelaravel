<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\OrderFollowup;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class FollowUpController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->input('tab', 'perjalanan');

        // Tab 1: Journey (order_followups)
        $journeyQuery = OrderFollowup::query()
            ->join('orders', 'order_followups.order_id', '=', 'orders.id')
            ->select('order_followups.*', 'orders.customer_username', 'orders.platform', 'orders.product_name', 'orders.customer_name', 'orders.customer_phone');

        if ($request->filled('platform') && $request->input('platform') !== '') {
            $journeyQuery->where('orders.platform', $request->input('platform'));
        }
        if ($request->filled('touchpoint') && $request->input('touchpoint') !== '') {
            $journeyQuery->where('order_followups.touchpoint', $request->input('touchpoint'));
        }
        if ($request->filled('status') && $request->input('status') !== '') {
            $journeyQuery->where('order_followups.status', $request->input('status'));
        }
        if ($request->filled('search')) {
            $search = $request->input('search');
            $journeyQuery->where(function ($q) use ($search) {
                $q->where('orders.customer_name', 'ilike', "%{$search}%")
                  ->orWhere('orders.customer_username', 'ilike', "%{$search}%")
                  ->orWhere('orders.product_name', 'ilike', "%{$search}%");
            });
        }
        if ($request->filled('date_from')) {
            $journeyQuery->whereDate('order_followups.due_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $journeyQuery->whereDate('order_followups.due_date', '<=', $request->input('date_to'));
        }
        if ($request->has('overdue')) {
            $journeyQuery->where('order_followups.status', 'pending')
                ->whereDate('order_followups.due_date', '<', today());
        }

        // Default sort: overdue pending first, then by due_date asc
        $journeyQuery->orderByRaw("CASE WHEN order_followups.status = 'pending' AND order_followups.due_date < CURRENT_DATE THEN 0 ELSE 1 END")
                     ->orderBy('order_followups.due_date', 'asc');

        $journeyItems = $journeyQuery->paginate(15, ['*'], 'jpage')->withQueryString();

        // Tab 2: Segment (follow_ups joined with customers)
        $segmentQuery = FollowUp::with('customer')
            ->join('customers', 'follow_ups.customer_id', '=', 'customers.id')
            ->select('follow_ups.*')
            ->whereIn('follow_ups.segment', ['champion', 'loyal', 'at_risk', 'lost']);

        if ($request->filled('seg_platform') && $request->input('seg_platform') !== '') {
            $segmentQuery->where('customers.platform', $request->input('seg_platform'));
        }
        if ($request->filled('segment') && $request->input('segment') !== '') {
            $segmentQuery->where('follow_ups.segment', $request->input('segment'));
        }
        if ($request->filled('top_spender') && in_array($request->input('top_spender'), ['1', 'true', 'on'])) {
            $segmentQuery->where('customers.is_top_spender', true);
        }
        if ($request->filled('last_contact') && $request->input('last_contact') !== '') {
            match($request->input('last_contact')) {
                'never'  => $segmentQuery->whereNull('follow_ups.updated_at'),
                '30days' => $segmentQuery->where('follow_ups.updated_at', '<', now()->subDays(30)),
                '60days' => $segmentQuery->where('follow_ups.updated_at', '<', now()->subDays(60)),
                default  => null,
            };
        }
        if ($request->filled('seg_search')) {
            $segSearch = $request->input('seg_search');
            $segmentQuery->where(function ($q) use ($segSearch) {
                $q->where('customers.name', 'ilike', "%{$segSearch}%")
                  ->orWhere('customers.username', 'ilike', "%{$segSearch}%");
            });
        }

        // Sort by segment priority, then by last contact (oldest first)
        $segmentQuery->orderByRaw("CASE follow_ups.segment WHEN 'champion' THEN 1 WHEN 'loyal' THEN 2 WHEN 'at_risk' THEN 3 WHEN 'lost' THEN 4 ELSE 5 END")
                     ->orderByRaw('follow_ups.updated_at ASC NULLS FIRST');

        $segmentItems = $segmentQuery->paginate(15, ['*'], 'spage')->withQueryString();

        // Badges
        $overdueCount  = OrderFollowup::where('status', 'pending')
            ->whereDate('due_date', '<', today())
            ->count();
        $championCount = FollowUp::where('segment', 'champion')->count();

        return view('follow-up.index', compact(
            'tab', 'journeyItems', 'segmentItems', 'overdueCount', 'championCount'
        ));
    }

    public function updateJourney(Request $request, int $id)
    {
        $followup = OrderFollowup::findOrFail($id);

        $validated = $request->validate([
            'status' => ['sometimes', 'in:pending,done,skipped'],
            'notes'  => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);

        if (isset($validated['status']) && $validated['status'] === 'done') {
            $validated['completed_by'] = auth()->id();
            $validated['completed_at'] = now();
        }

        $followup->update($validated);

        return response()->json(['success' => true, 'message' => 'Tersimpan']);
    }

    public function updateSegment(Request $request, int $id)
    {
        $followup = FollowUp::findOrFail($id);

        $validated = $request->validate([
            'contact_status' => ['sometimes', 'in:belum_dihubungi,sudah_dihubungi,menunggu_balasan,terkontak,tidak_responsif'],
            'notes'          => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);

        $validated['updated_by'] = auth()->id();
        $followup->update($validated);

        return response()->json(['success' => true, 'message' => 'Tersimpan']);
    }

    public function export(Request $request)
    {
        $tab = $request->input('tab', 'perjalanan');

        if ($tab === 'perjalanan') {
            $rows = OrderFollowup::join('orders', 'order_followups.order_id', '=', 'orders.id')
                ->select('order_followups.*', 'orders.customer_username', 'orders.platform', 'orders.product_name', 'orders.customer_name')
                ->when($request->platform, fn($q, $p) => $q->where('orders.platform', $p))
                ->when($request->touchpoint, fn($q, $t) => $q->where('order_followups.touchpoint', $t))
                ->when($request->status, fn($q, $s) => $q->where('order_followups.status', $s))
                ->orderBy('order_followups.due_date')
                ->get();

            $headers = ['No. Pesanan tidak disertakan (gunakan filter)'];
            $filename = 'followup_perjalanan_' . now()->format('Ymd_His') . '.csv';
            $bom = "\xEF\xBB\xBF";
            $cb = function () use ($rows, $bom) {
                $h = fopen('php://output', 'w');
                fwrite($h, $bom);
                fputcsv($h, ['No', 'Nama', 'Username', 'Platform', 'Produk', 'Touchpoint', 'Due Date', 'Status', 'Catatan']);
                foreach ($rows as $i => $r) {
                    fputcsv($h, [$i+1, $r->customer_name ?? $r->customer_username, $r->customer_username, $r->platform, $r->product_name, $r->touchpoint, $r->due_date, $r->status, $r->notes ?? '']);
                }
                fclose($h);
            };
        } else {
            $rows = FollowUp::with('customer')
                ->join('customers', 'follow_ups.customer_id', '=', 'customers.id')
                ->select('follow_ups.*')
                ->whereIn('follow_ups.segment', ['champion','loyal','at_risk','lost'])
                ->get();

            $filename = 'followup_segmen_' . now()->format('Ymd_His') . '.csv';
            $bom = "\xEF\xBB\xBF";
            $cb = function () use ($rows, $bom) {
                $h = fopen('php://output', 'w');
                fwrite($h, $bom);
                fputcsv($h, ['No', 'Nama', 'Username', 'Platform', 'Segmen', 'RFM', 'Top Spender', 'Total Order', 'Total Spend', 'Status Kontak', 'Catatan']);
                foreach ($rows as $i => $r) {
                    $c = $r->customer;
                    fputcsv($h, [$i+1, $c->name ?? '', $c->username, $c->platform, $r->segment, $c->rfm_score ?? '', $c->is_top_spender ? 'Ya' : 'Tidak', $c->total_orders, $c->total_spend, $r->contact_status, $r->notes ?? '']);
                }
                fclose($h);
            };
        }

        return \Illuminate\Support\Facades\Response::stream($cb, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function bulk(Request $request)
    {
        $request->validate([
            'ids'  => ['required', 'array', 'min:1'],
            'ids.*'=> ['integer'],
            'type' => ['required', 'in:journey,segment'],
        ]);

        $ids  = $request->input('ids');
        $type = $request->input('type');

        if ($type === 'journey') {
            $request->validate(['status' => ['required', 'in:pending,done,skipped']]);
            $status = $request->input('status');
            $extra  = $status === 'done'
                ? ['completed_by' => auth()->id(), 'completed_at' => now(), 'updated_at' => now()]
                : ['completed_by' => null, 'completed_at' => null, 'updated_at' => now()];
            $updated = OrderFollowup::whereIn('id', $ids)
                ->update(array_merge(['status' => $status], $extra));
        } else {
            $request->validate(['status' => ['required', 'in:belum_dihubungi,sudah_dihubungi,menunggu_balasan,terkontak,tidak_responsif']]);
            $status  = $request->input('status');
            $updated = FollowUp::whereIn('id', $ids)
                ->update(['contact_status' => $status, 'updated_by' => auth()->id(), 'updated_at' => now()]);
        }

        return response()->json([
            'success' => true,
            'message' => "{$updated} baris berhasil diperbarui",
            'updated' => $updated,
        ]);
    }
}
