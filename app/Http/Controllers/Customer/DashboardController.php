<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PoPeriod;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $customer = $user->customer;

        $activePo = PoPeriod::cachedActive();

        $ordersQuery = $customer ? $customer->orders() : Order::whereNull('id');

        $statusCounts = (clone $ordersQuery)
            ->selectRaw('status, COUNT(*) AS aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $totalOrders = (int) $statusCounts->sum();
        $waitingPayment = (int) ($statusCounts[Order::STATUS_WAITING_PAYMENT] ?? 0);
        $processing = (int) ($statusCounts[Order::STATUS_PAYMENT_VERIFIED] ?? 0)
            + (int) ($statusCounts[Order::STATUS_PROCESSING] ?? 0);
        $completed = (int) ($statusCounts[Order::STATUS_COMPLETED] ?? 0);

        $recentOrders = (clone $ordersQuery)->with(['poPeriod', 'payment'])->latest()->take(5)->get();

        return view('customer.dashboard', compact(
            'customer',
            'activePo',
            'totalOrders',
            'waitingPayment',
            'processing',
            'completed',
            'recentOrders'
        ));
    }
}
