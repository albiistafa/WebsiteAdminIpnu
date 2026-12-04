<?php

namespace App\Http\Controllers;

use App\Models\Disposition;
use App\Models\OrganizationPeriod;
use App\Models\TrainingEvent;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = request()->user();
        $isReviewer = $user->isSuperadmin() || $user->hasRole('PC_BPH');
        $manageableIds = $user->manageableOrganizations()->pluck('id');
        $organizationCounts = $user->accessibleOrganizations()
            ->whereIn('level', ['PAC', 'PR', 'PK'])
            ->selectRaw('level, COUNT(*) AS total')
            ->groupBy('level')
            ->pluck('total', 'level');

        return view('dashboard', [
            'organizationCounts' => $organizationCounts,
            'pendingUsers' => $isReviewer ? User::where('status', 'pending')->whereHas('organizationAccess', fn ($query) => $query->whereIn('organization_id', $manageableIds))->with('person')->latest()->limit(5)->get() : collect(),
            'pendingPeriods' => $isReviewer ? OrganizationPeriod::whereIn('organization_id', $manageableIds)->where('approval_status', 'submitted')->with('organization')->latest()->limit(5)->get() : collect(),
            'pendingTrainings' => $isReviewer ? TrainingEvent::whereIn('organization_id', $manageableIds)->where('approval_status', 'submitted')->with(['organization', 'type'])->latest()->limit(5)->get() : collect(),
            'openDispositions' => Disposition::where('assigned_to', $user->id)->where('status', 'open')->latest()->limit(5)->get(),
        ]);
    }
}
