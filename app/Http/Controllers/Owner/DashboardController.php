<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PoPeriod;
use App\Models\Order;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $activePo = PoPeriod::cachedActive();

        $totalOrdersCount = Order::count();
        $totalCustomersCount = Customer::count();
        $totalRevenue = Payment::where('verification_status', Payment::STATUS_VALID)->sum('amount');
        $activeProductsCount = Product::active()->count();

        // Breakdown for the active PO period (or all if none)
        $batchOrdersQuery = $activePo ? Order::where('po_period_id', $activePo->id) : Order::query();

        $statusBreakdown = [
            'waiting' => (clone $batchOrdersQuery)->where('status', Order::STATUS_WAITING_PAYMENT)->count(),
            'verified' => (clone $batchOrdersQuery)->where('status', Order::STATUS_PAYMENT_VERIFIED)->count(),
            'processing' => (clone $batchOrdersQuery)->where('status', Order::STATUS_PROCESSING)->count(),
            'shipped' => (clone $batchOrdersQuery)->where('status', Order::STATUS_SHIPPED)->count(),
            'completed' => (clone $batchOrdersQuery)->where('status', Order::STATUS_COMPLETED)->count(),
            'cancelled' => (clone $batchOrdersQuery)->where('status', Order::STATUS_CANCELLED)->count(),
        ];

        // Verified revenue & bottle volume across up to 6 latest PO periods
        $recentPeriods = PoPeriod::orderByDesc('start_date')->orderByDesc('id')->take(6)->get()->reverse()->values();
        $periodIds = $recentPeriods->pluck('id')->all();

        $revenueByPeriod = empty($periodIds)
            ? collect()
            : DB::table('payments')
                ->join('orders', 'orders.id', '=', 'payments.order_id')
                ->whereIn('orders.po_period_id', $periodIds)
                ->where('payments.verification_status', Payment::STATUS_VALID)
                ->groupBy('orders.po_period_id')
                ->selectRaw('orders.po_period_id, SUM(payments.amount) AS verified_revenue, COUNT(DISTINCT orders.id) AS verified_orders')
                ->get()
                ->keyBy('po_period_id');

        $bottlesByPeriod = empty($periodIds)
            ? collect()
            : DB::table('order_details')
                ->join('orders', 'orders.id', '=', 'order_details.order_id')
                ->whereIn('orders.po_period_id', $periodIds)
                ->whereExists(function ($payments) {
                    $payments->selectRaw('1')->from('payments')
                        ->whereColumn('payments.order_id', 'orders.id')
                        ->where('payments.verification_status', Payment::STATUS_VALID);
                })
                ->groupBy('orders.po_period_id')
                ->selectRaw('orders.po_period_id, SUM(order_details.quantity) AS verified_bottles')
                ->get()
                ->keyBy('po_period_id');

        $maxPeriodRevenue = max(1, (float) $revenueByPeriod->max('verified_revenue'));
        $poTrends = $recentPeriods->map(function (PoPeriod $period) use ($revenueByPeriod, $bottlesByPeriod, $maxPeriodRevenue) {
            $revRow = $revenueByPeriod->get($period->id);
            $botRow = $bottlesByPeriod->get($period->id);
            $revenue = (float) ($revRow->verified_revenue ?? 0);

            return [
                'id' => $period->id,
                'name' => $period->name,
                'status' => $period->status,
                'date_range' => $period->start_date->format('d M') . ' – ' . $period->end_date->format('d M Y'),
                'revenue' => $revenue,
                'orders' => (int) ($revRow->verified_orders ?? 0),
                'bottles' => (int) ($botRow->verified_bottles ?? 0),
                'bar_pct' => $revenue > 0 ? max(6, (int) round(($revenue / $maxPeriodRevenue) * 100)) : 0,
            ];
        });

        // Top 5 best-selling perfumes based on verified payments only
        $topProductRows = DB::table('order_details')
            ->join('orders', 'orders.id', '=', 'order_details.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_details.product_id')
            ->whereExists(function ($payments) {
                $payments->selectRaw('1')->from('payments')
                    ->whereColumn('payments.order_id', 'orders.id')
                    ->where('payments.verification_status', Payment::STATUS_VALID);
            })
            ->groupBy('order_details.product_id')
            ->selectRaw('order_details.product_id, MIN(order_details.product_name) AS product_name, COALESCE(MIN(products.category), ?) AS category, SUM(order_details.quantity) AS total_bottles, SUM(order_details.subtotal) AS total_sales', ['Parfum'])
            ->orderByDesc('total_bottles')
            ->limit(5)
            ->get();

        $maxTopBottles = max(1, (int) $topProductRows->max('total_bottles'));
        $topProducts = $topProductRows->map(function ($row) use ($maxTopBottles) {
            $bottles = (int) $row->total_bottles;
            return [
                'product_name' => $row->product_name,
                'category' => $row->category,
                'total_bottles' => $bottles,
                'total_sales' => (float) $row->total_sales,
                'bar_pct' => max(8, (int) round(($bottles / $maxTopBottles) * 100)),
            ];
        });

        $recentAuditCount = AuditLog::count();

        return view('owner.dashboard', compact(
            'activePo',
            'totalOrdersCount',
            'totalCustomersCount',
            'totalRevenue',
            'activeProductsCount',
            'statusBreakdown',
            'poTrends',
            'topProducts',
            'recentAuditCount'
        ));
    }
}

