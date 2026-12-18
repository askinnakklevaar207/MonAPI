<?php

namespace App\Http\Controllers;

use App\Models\Target;
use App\Models\Alert;
use App\Models\Incident;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $teamIds = $user->teams->pluck('id');

        $targets = Target::whereIn('team_id', $teamIds)->count();
        $activeAlerts = Alert::whereIn('target_id', function($q) use ($teamIds) {
            $q->select('id')->from('targets')->whereIn('team_id', $teamIds);
        })->whereNull('resolved_at')->count();
        $openIncidents = Incident::where('status', 'open')->count();

        return view('dashboard.custom', compact('targets', 'activeAlerts', 'openIncidents'));
    }
}
