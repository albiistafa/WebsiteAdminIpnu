<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrganizationRequest;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function index(): View
    {
        $search = request()->query('search');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $level = request()->query('level');
        $level = in_array($level, ['PC', 'PAC', 'PR', 'PK'], true) ? $level : null;
        $body = request()->query('body');
        $body = in_array($body, ['IPNU', 'IPPNU', 'BERSAMA'], true) ? $body : null;

        $query = request()->user()->accessibleOrganizations()->with('parent')->orderBy('level')->orderBy('name');
        if ($search !== '') {
            $query->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($search).'%']);
        }
        if ($level) {
            $query->where('level', $level);
        }
        if ($body) {
            $query->where('body', $body);
        }

        $filters = array_filter(compact('search', 'level', 'body'), fn ($value) => $value !== null && $value !== '');

        return view('organizations.index', [
            'organizations' => $query->paginate(15)->appends($filters),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        abort_unless(request()->user()->isSuperadmin(), 403);

        return view('organizations.form', ['organization' => new Organization, 'parents' => Organization::orderBy('name')->get()]);
    }

    public function store(OrganizationRequest $request): RedirectResponse
    {
        abort_unless($request->user()->isSuperadmin(), 403);
        Organization::create($request->validated());

        return redirect()->route('organizations.index')->with('status', 'Organisasi berhasil ditambahkan.');
    }

    public function edit(Organization $organization): View
    {
        abort_unless(request()->user()->canManageOrganization($organization), 403);

        return view('organizations.form', ['organization' => $organization, 'parents' => Organization::whereKeyNot($organization->id)->orderBy('name')->get()]);
    }

    public function update(OrganizationRequest $request, Organization $organization): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canManageOrganization($organization), 403);
        $data = $request->validated();
        if (! $user->isSuperadmin()) {
            abort_unless(
                $data['body'] === $organization->body
                && $data['level'] === $organization->level
                && ($data['parent_id'] ?? null) === $organization->parent_id,
                403
            );
        }
        $organization->update($data);

        return redirect()->route('organizations.index')->with('status', 'Organisasi berhasil diperbarui.');
    }
    public function destroy(Organization $organization): RedirectResponse
    {
        return $this->softDelete($organization, $organization->name);
    }
}
