<?php

namespace App\Http\Controllers\dashbord;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Services\DashboardService;
use Illuminate\Http\Request;

class dashbordController extends Controller
{
    /** Landing page after login; users without the Dashboard permission go to their first allowed module. */
    public function index(Request $request, DashboardService $dashboard)
    {
        $user = $request->user();

        if (! $user->can('Dashboard')) {
            return redirect()->route($this->fallbackRoute($user));
        }

        if ($request->boolean('refresh')) {
            $dashboard->flush();
        }

        return view('dashbord.index', [
            'd'             => $dashboard->data(),
            'contractTypes' => Contract::TYPES,
        ]);
    }

    private function fallbackRoute($user): string
    {
        $candidates = [
            'clients'    => 'clients.index',
            'projects'   => 'projects.index',
            'offers'     => 'offers.index',
            'contracts'  => 'contracts.index',
            'finance'    => 'finance.transactions.index',
            'employees'  => 'employees.index',
            'leaves'     => 'employees.leaves',
            'attendance' => 'attendance.check',
        ];

        foreach ($candidates as $permission => $route) {
            if ($user->can($permission)) {
                return $route;
            }
        }

        return 'notifications.index';
    }
}
