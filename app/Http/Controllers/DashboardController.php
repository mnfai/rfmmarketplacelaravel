<?php

namespace App\Http\Controllers;

use App\Helpers\BladeHelpers;
use App\Models\Customer;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        // Use most-recent month with actual order data, not today's calendar month
        $latestOrderMonth = Order::selectRaw("DATE_TRUNC('month', ordered_at::timestamp) as month")
            ->orderByDesc('month')
            ->value('month');

        $activeMonth   = $latestOrderMonth ? Carbon::parse($latestOrderMonth) : now()->startOfMonth();
        $currentStart  = $activeMonth->copy()->startOfMonth();
        $currentEnd    = $activeMonth->copy()->endOfMonth();
        $previousStart = $activeMonth->copy()->subMonth()->startOfMonth();
        $previousEnd   = $activeMonth->copy()->subMonth()->endOfMonth();

        $idMonths  = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',
                      7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
        $monthLabel = $idMonths[$activeMonth->month] . ' ' . $activeMonth->year;

        // Total customers (all time)
        $totalCustomers     = Customer::count();
        $prevCustomers      = Customer::whereDate('created_at', '<=', $previousEnd)->count();

        // Orders in active month
        $ordersThisMonth = Order::whereBetween('ordered_at', [$currentStart, $currentEnd])->count();
        $ordersPrevMonth = Order::whereBetween('ordered_at', [$previousStart, $previousEnd])->count();

        // Revenue in active month
        $revenueThisMonth = Order::whereBetween('ordered_at', [$currentStart, $currentEnd])->sum('total_amount');
        $revenuePrevMonth = Order::whereBetween('ordered_at', [$previousStart, $previousEnd])->sum('total_amount');

        // Repeat customers (all time — meaningful as a snapshot)
        $repeatThisMonth = Customer::where(function ($q) {
            $q->whereIn('tag', ['repeat', 'vip'])
              ->orWhereIn('rfm_segment', ['champion', 'loyal']);
        })->count();
        $repeatPrevMonth = Customer::where(function ($q) {
            $q->whereIn('tag', ['repeat', 'vip'])
              ->orWhereIn('rfm_segment', ['champion', 'loyal']);
        })->whereDate('created_at', '<=', $previousEnd)->count();

        // Revenue chart — 6 months ending at active month
        $revenueChart = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = $activeMonth->copy()->subMonths($i);
            $revenueChart[] = [
                'month' => BladeHelpers::idMonth($month->month),
                'value' => (int) Order::whereBetween('ordered_at', [
                    $month->copy()->startOfMonth(),
                    $month->copy()->endOfMonth(),
                ])->sum('total_amount'),
            ];
        }

        // Platform distribution — active month
        $platformData = Order::whereBetween('ordered_at', [$currentStart, $currentEnd])
            ->select('platform', DB::raw('count(*) as cnt'))
            ->groupBy('platform')
            ->pluck('cnt', 'platform')
            ->toArray();

        $shopeeCount   = $platformData['shopee'] ?? 0;
        $tiktokCount   = $platformData['tiktok'] ?? 0;
        $platformTotal = $shopeeCount + $tiktokCount;

        // Recent 10 orders
        $recentOrders = Order::latest('ordered_at')
            ->take(10)
            ->get();

        // Top 5 customers by total_spend
        $topCustomers = Customer::orderByDesc('total_spend')->take(5)->get();

        return view('dashboard', compact(
            'totalCustomers', 'prevCustomers',
            'ordersThisMonth', 'ordersPrevMonth',
            'revenueThisMonth', 'revenuePrevMonth',
            'repeatThisMonth', 'repeatPrevMonth',
            'revenueChart',
            'shopeeCount', 'tiktokCount', 'platformTotal',
            'recentOrders', 'topCustomers',
            'monthLabel'
        ));
    }

    private function pctChange(int $current, int $prev): ?float
    {
        if ($prev === 0) return null;
        return round((($current - $prev) / $prev) * 100, 1);
    }
}
