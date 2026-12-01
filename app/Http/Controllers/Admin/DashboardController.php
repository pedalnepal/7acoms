<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AbstractSubmission;
use App\Models\Registration;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view dashboard');
    }

    public function index()
    {
        // One grouped query; soft-deleted registrations are left out, matching
        // the list each card links to.
        $byStatus = Registration::query()
            ->selectRaw('payment_status, COUNT(*) as total')
            ->groupBy('payment_status')
            ->pluck('total', 'payment_status');

        return view('admin.dashboard', [
            'totalRegistrations' => Registration::count(),
            'paidRegistrations'    => (int) $byStatus->get(Registration::PAYMENT_PAID, 0),
            'pendingRegistrations' => (int) $byStatus->get(Registration::PAYMENT_PENDING, 0),
            'failedRegistrations'  => (int) $byStatus->get(Registration::PAYMENT_FAILED, 0),
            'unpaidRegistrations'  => (int) $byStatus->get(Registration::PAYMENT_UNPAID, 0),
            'totalAbstracts'     => AbstractSubmission::count(),
        ]);
    }
}
