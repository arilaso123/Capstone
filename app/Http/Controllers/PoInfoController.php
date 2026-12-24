<?php

namespace App\Http\Controllers;

use App\Models\PoPeriod;
use App\Support\AdminContact;

class PoInfoController extends Controller
{
    public function index()
    {
        $todayWib = now('Asia/Jakarta')->toDateString();

        $activePo = PoPeriod::cachedActive();

        $upcomingPoPeriods = PoPeriod::query()
            ->whereDate('start_date', '>', $todayWib)
            ->orderBy('start_date', 'asc')
            ->orderBy('id', 'asc')
            ->take(5)
            ->get();

        $nextPo = $upcomingPoPeriods->first();

        $pastPoPeriods = PoPeriod::query()
            ->whereDate('end_date', '<', $todayWib)
            ->orderByDesc('end_date')
            ->orderByDesc('id')
            ->take(5)
            ->get();

        $adminContact = AdminContact::resolve();

        return view('pages.po-info', compact(
            'activePo',
            'upcomingPoPeriods',
            'nextPo',
            'pastPoPeriods',
            'adminContact',
            'todayWib',
        ));
    }
}
