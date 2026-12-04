<?php

namespace App\Http\Controllers;

use App\Http\Requests\DispositionRequest;
use App\Http\Requests\LetterSignerRequest;
use App\Models\Disposition;
use App\Models\Letter;
use App\Models\Person;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LetterWorkflowController extends Controller
{
    public function index(Letter $letter): View
    {
        abort_unless(request()->user()->canManageOrganization($letter->organization), 403);
        $people = Person::whereHas('memberships', fn ($query) => $query->where('organization_id', $letter->organization_id))->orderBy('full_name')->get();
        $users = User::where('status', 'active')->whereHas('organizationAccess', fn ($query) => $query->where('organization_id', $letter->organization_id)->where('is_active', true))->with('person')->get();

        return view('letters.workflow', ['letter' => $letter->load(['signers.person', 'dispositions.assignee']), 'people' => $people, 'users' => $users]);
    }

    public function storeSigner(LetterSignerRequest $request, Letter $letter): RedirectResponse
    {
        abort_unless($request->user()->canManageOrganization($letter->organization), 403);
        if (! Person::whereKey($request->person_id)->whereHas('memberships', fn ($query) => $query->where('organization_id', $letter->organization_id))->exists()) {
            throw ValidationException::withMessages(['person_id' => 'Pilih penandatangan dari anggota organisasi pengirim.']);
        }
        $letter->signers()->create($request->validated());

        return back()->with('status', 'Penandatangan ditambahkan.');
    }

    public function storeDisposition(DispositionRequest $request, Letter $letter): RedirectResponse
    {
        abort_unless($request->user()->canManageOrganization($letter->organization), 403);
        if (! User::whereKey($request->assigned_to)->whereHas('organizationAccess', fn ($query) => $query->where('organization_id', $letter->organization_id)->where('is_active', true))->exists()) {
            throw ValidationException::withMessages(['assigned_to' => 'Pilih pengguna aktif dari organisasi pengirim.']);
        }
        $letter->dispositions()->create($request->validated());

        return back()->with('status', 'Disposisi ditambahkan.');
    }

    public function editDisposition(Disposition $disposition): View
    {
        $canManage = request()->user()->canManageOrganization($disposition->letter->organization);
        abort_unless($canManage || $disposition->assigned_to === request()->user()->id, 403);

        return view('letters.disposition', ['disposition' => $disposition->load(['letter.organization', 'assignee.person'])]);
    }

    public function updateDisposition(DispositionRequest $request, Disposition $disposition): RedirectResponse
    {
        $letter = $disposition->letter;
        $canManage = $request->user()->canManageOrganization($letter->organization);
        abort_unless($canManage || $disposition->assigned_to === $request->user()->id, 403);
        $data = $request->validated();
        if ($canManage) {
            if (! User::whereKey($data['assigned_to'])->whereHas('organizationAccess', fn ($query) => $query->where('organization_id', $letter->organization_id)->where('is_active', true))->exists()) {
                throw ValidationException::withMessages(['assigned_to' => 'Pilih pengguna aktif dari organisasi pengirim.']);
            }
        } else {
            $data['assigned_to'] = $disposition->assigned_to;
            $data['instruction'] = $disposition->instruction;
            $data['due_date'] = $disposition->due_date;
        }
        $data['completed_at'] = $data['status'] === 'completed' ? now() : null;
        $disposition->update($data);

        return back()->with('status', 'Disposisi diperbarui.');
    }
}
