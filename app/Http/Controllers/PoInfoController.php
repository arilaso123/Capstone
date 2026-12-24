<?php

namespace App\Http\Controllers;

use App\Models\PoPeriod;
use App\Support\AdminContact;

class PoInfoController extends Controller
{
    public function index()
    {
        $activePo = PoPeriod::cachedActive();
        $pastPoPeriods = PoPeriod::where('status', PoPeriod::STATUS_CLOSED)
            ->latest()
            ->take(5)
            ->get();
        $adminContact = AdminContact::resolve();

        return view('pages.po-info', compact('activePo', 'pastPoPeriods', 'adminContact'));
    }
}
