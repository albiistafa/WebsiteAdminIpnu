<?php

namespace App\Http\Controllers;

use App\Http\Requests\MemberRequest;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\Person;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(): View
    {
        $search = request()->query('search');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $status = request()->query('status');
        $status = in_array($status, ['active', 'inactive', 'alumni'], true) ? $status : null;
        $orgIds = request()->user()->memberOrganizations()->pluck('id');
        $query = Membership::with(['person', 'organization'])->whereIn('organization_id', $orgIds)->latest();
        if ($search !== '') {
            $term = '%'.mb_strtolower($search).'%';
            $query->where(fn ($q) => $q
                ->whereHas('person', fn ($person) => $person->whereRaw('LOWER(full_name) LIKE ?', [$term]))
                ->orWhereRaw('LOWER(member_number) LIKE ?', [$term]));
        }
        if ($status) $query->where('status', $status);
        $filters = array_filter(compact('search', 'status'), fn ($value) => $value !== null && $value !== '');

        return view('members.index', ['memberships' => $query->paginate(15)->appends($filters), 'filters' => $filters]);
    }

    public function create(): View
    {
        $organizations = request()->user()->manageableMemberOrganizations()->orderBy('name')->get();
        abort_if($organizations->isEmpty(), 403);

        return view('members.form', ['membership' => new Membership, 'person' => new Person, 'organizations' => $organizations]);
    }

    public function store(MemberRequest $request): RedirectResponse
    {
        $organization = Organization::findOrFail($request->organization_id);
        abort_unless($request->user()->canManageMemberOrganization($organization), 403);
        DB::transaction(function () use ($request) {
            $person = Person::create($request->safe()->only(['full_name', 'gender', 'birth_date', 'phone', 'personal_email', 'address', 'education']));
            Membership::create([...$request->safe()->only(['organization_id', 'body', 'member_number', 'joined_at', 'status']), 'person_id' => $person->id]);
        });

        return redirect()->route('members.index')->with('status', 'Anggota berhasil ditambahkan.');
    }

    public function edit(Membership $membership): View
    {
        abort_unless(request()->user()->canManageMemberOrganization($membership->organization), 403);

        return view('members.form', ['membership' => $membership, 'person' => $membership->person, 'organizations' => request()->user()->manageableMemberOrganizations()->orderBy('name')->get()]);
    }

    public function update(MemberRequest $request, Membership $membership): RedirectResponse
    {
        abort_unless($request->user()->canManageMemberOrganization($membership->organization), 403);
        $organization = Organization::findOrFail($request->organization_id);
        abort_unless($request->user()->canManageMemberOrganization($organization), 403);
        DB::transaction(function () use ($request, $membership) {
            $membership->person->update($request->safe()->only(['full_name', 'gender', 'birth_date', 'phone', 'personal_email', 'address', 'education']));
            $membership->update($request->safe()->only(['organization_id', 'body', 'member_number', 'joined_at', 'status']));
        });

        return redirect()->route('members.index')->with('status', 'Data anggota berhasil diperbarui.');
    }
    public function destroy(Membership $membership): RedirectResponse
    {
        return $this->softDelete($membership, $membership->person->full_name);
    }
}
