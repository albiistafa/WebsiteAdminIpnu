<?php

namespace App\Http\Controllers;

use App\Http\Requests\ManagementAssignmentRequest;
use App\Models\ManagementAssignment;
use App\Models\Organization;
use App\Models\OrganizationPeriod;
use App\Models\Person;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PeriodManagementController extends Controller
{
    public function index(OrganizationPeriod $period): View
    {
        abort_unless(request()->user()->canManageOrganization($period->organization), 403);
        $people = $this->eligiblePeople($period)->orderBy('full_name')->get();

        return view('periods.management', ['period' => $period->load('assignments.person'), 'people' => $people]);
    }

    public function store(ManagementAssignmentRequest $request, OrganizationPeriod $period): RedirectResponse
    {
        abort_unless($request->user()->canManageOrganization($period->organization), 403);
        if (! $this->eligiblePeople($period)->whereKey($request->person_id)->exists()) {
            throw ValidationException::withMessages(['person_id' => 'Pilih anggota dari organisasi ini atau turunannya.']);
        }
        $period->assignments()->create($request->validated());

        return back()->with('status', 'Pengurus berhasil ditambahkan.');
    }

    public function update(ManagementAssignmentRequest $request, ManagementAssignment $assignment): RedirectResponse
    {
        abort_unless($request->user()->canManageOrganization($assignment->period->organization), 403);
        if (! $this->eligiblePeople($assignment->period)->whereKey($request->person_id)->exists()) {
            throw ValidationException::withMessages(['person_id' => 'Pilih anggota dari organisasi ini atau turunannya.']);
        }
        $assignment->update($request->validated());

        return back()->with('status', 'Riwayat jabatan diperbarui.');
    }

    private function eligiblePeople(OrganizationPeriod $period): Builder
    {
        $organizationIds = [$period->organization_id];
        $parentIds = $organizationIds;

        while ($parentIds !== []) {
            $parentIds = array_values(array_diff(
                Organization::whereIn('parent_id', $parentIds)->pluck('id')->all(),
                $organizationIds,
            ));
            $organizationIds = [...$organizationIds, ...$parentIds];
        }

        return Person::whereHas('memberships', fn ($query) => $query->whereIn('organization_id', $organizationIds));
    }
}
