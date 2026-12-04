<?php

namespace App\Http\Controllers;

use App\Http\Requests\PeriodRequest;
use App\Models\Organization;
use App\Models\OrganizationPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PeriodController extends Controller
{
    public function index(): View
    {
        $search = request()->query('search');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $status = request()->query('status');
        $status = in_array($status, ['draft', 'submitted', 'approved', 'returned'], true) ? $status : null;
        $ids = request()->user()->accessibleOrganizations()->pluck('id');
        $query = OrganizationPeriod::with('organization')->whereIn('organization_id', $ids)->latest('starts_at');
        if ($search !== '') $query->where(fn ($q) => $q->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($search).'%'])->orWhereHas('organization', fn ($o) => $o->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($search).'%'])));
        if ($status) $query->where('approval_status', $status);
        $filters = array_filter(compact('search', 'status'), fn ($value) => $value !== null && $value !== '');

        return view('periods.index', ['periods' => $query->paginate(15)->appends($filters), 'filters' => $filters]);
    }

    public function create(): View
    {
        $organizations = request()->user()->manageableOrganizations()->orderBy('name')->get();
        abort_if($organizations->isEmpty(), 403);

        return view('periods.form', ['period' => new OrganizationPeriod, 'organizations' => $organizations]);
    }

    public function store(PeriodRequest $request): RedirectResponse
    {
        $org = Organization::findOrFail($request->organization_id);
        abort_unless($request->user()->canManageOrganization($org), 403);
        OrganizationPeriod::create($request->validated());

        return redirect()->route('periods.index')->with('status', 'Periode berhasil dibuat.');
    }

    public function edit(OrganizationPeriod $period): View
    {
        abort_unless(request()->user()->canManageOrganization($period->organization), 403);

        return view('periods.form', ['period' => $period, 'organizations' => request()->user()->manageableOrganizations()->orderBy('name')->get()]);
    }

    public function update(PeriodRequest $request, OrganizationPeriod $period): RedirectResponse
    {
        abort_unless($request->user()->canManageOrganization($period->organization), 403);
        $organization = Organization::findOrFail($request->organization_id);
        abort_unless($request->user()->canManageOrganization($organization), 403);
        $period->update($request->validated());

        return redirect()->route('periods.index')->with('status', 'Periode berhasil diperbarui.');
    }

    public function submit(OrganizationPeriod $period): RedirectResponse
    {
        abort_unless(request()->user()->canManageOrganization($period->organization), 403);
        $period->update(['approval_status' => 'submitted', 'submitted_by' => request()->user()->id, 'submitted_at' => now()]);

        return back()->with('status', 'Periode diajukan untuk pengesahan.');
    }

    public function review(OrganizationPeriod $period): RedirectResponse
    {
        abort_unless(request()->user()->canManageOrganization($period->organization) && (request()->user()->hasRole('PC_BPH') || request()->user()->isSuperadmin()), 403);
        if ($period->submitted_by === request()->user()->id) {
            return back()->withErrors(['approval' => 'Periode ini harus diperiksa oleh BPH atau superadmin lain.']);
        }
        $data = request()->validate(['decision' => ['required', 'in:approved,returned'], 'review_note' => ['nullable', 'string', 'max:2000']]);
        DB::transaction(fn () => $period->update(['approval_status' => $data['decision'], 'reviewed_by' => request()->user()->id, 'reviewed_at' => now(), 'review_note' => $data['review_note'] ?? null]));

        return back()->with('status', 'Keputusan pengesahan periode berhasil disimpan.');
    }
    public function destroy(OrganizationPeriod $period): RedirectResponse
    {
        return $this->softDelete($period, $period->name);
    }
}
