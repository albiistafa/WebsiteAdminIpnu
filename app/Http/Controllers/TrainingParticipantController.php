<?php

namespace App\Http\Controllers;

use App\Http\Requests\TrainingParticipantRequest;
use App\Models\Person;
use App\Models\TrainingEvent;
use App\Models\TrainingParticipant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TrainingParticipantController extends Controller
{
    public function index(TrainingEvent $training): View
    {
        abort_unless(request()->user()->canManageOrganization($training->organization), 403);
        $organizationIds = request()->user()->accessibleOrganizations()->pluck('id');
        $people = Person::whereHas('memberships', fn ($query) => $query->whereIn('organization_id', $organizationIds))->orderBy('full_name')->get();

        return view('trainings.participants', ['training' => $training->load('participants.person'), 'people' => $people]);
    }

    public function store(TrainingParticipantRequest $request, TrainingEvent $training): RedirectResponse
    {
        abort_unless($request->user()->canManageOrganization($training->organization), 403);
        $organizationIds = $request->user()->accessibleOrganizations()->pluck('id');
        if (! Person::whereKey($request->person_id)->whereHas('memberships', fn ($query) => $query->whereIn('organization_id', $organizationIds))->exists()) {
            throw ValidationException::withMessages(['person_id' => 'Pilih anggota yang terdaftar di organisasi yang dapat Anda akses.']);
        }
        $training->participants()->create($request->validated());

        return back()->with('status', 'Peserta berhasil ditambahkan.');
    }

    public function update(TrainingParticipantRequest $request, TrainingParticipant $participant): RedirectResponse
    {
        abort_unless($request->user()->canManageOrganization($participant->event->organization), 403);
        $organizationIds = $request->user()->accessibleOrganizations()->pluck('id');
        if (! Person::whereKey($request->person_id)->whereHas('memberships', fn ($query) => $query->whereIn('organization_id', $organizationIds))->exists()) {
            throw ValidationException::withMessages(['person_id' => 'Pilih anggota yang terdaftar di organisasi yang dapat Anda akses.']);
        }
        $participant->update($request->validated());

        return back()->with('status', 'Status peserta diperbarui.');
    }
}
