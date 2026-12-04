<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountApprovalController extends Controller
{
    public function index(): View
    {
        $search = request()->query('search');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $body = request()->query('body');
        $body = in_array($body, ['IPNU', 'IPPNU', 'BERSAMA'], true) ? $body : null;
        $reviewer = request()->user();
        abort_unless($reviewer->isSuperadmin() || $reviewer->hasRole('PC_BPH'), 403);
        $users = User::with(['person', 'organizationAccess.organization'])->where('status', 'pending');
        if (! $reviewer->isSuperadmin()) {
            $bodies = $reviewer->organizationAccess()->where('role', 'PC_BPH')->where('is_active', true)
                ->with('organization')->get()->pluck('organization.body');
            $users->whereHas('organizationAccess.organization', fn ($query) => $query->whereIn('body', $bodies));
        }
        if ($search !== '') $users->where(fn ($q) => $q->whereRaw('LOWER(email) LIKE ?', ['%'.mb_strtolower($search).'%'])->orWhereHas('person', fn ($p) => $p->whereRaw('LOWER(full_name) LIKE ?', ['%'.mb_strtolower($search).'%'])));
        if ($body) $users->whereHas('organizationAccess.organization', fn ($o) => $o->where('body', $body));
        $filters = array_filter(compact('search', 'body'), fn ($value) => $value !== null && $value !== '');

        return view('approvals.accounts', ['users' => $users->paginate(15)->appends($filters), 'filters' => $filters]);
    }

    public function update(User $user): RedirectResponse
    {
        $reviewer = request()->user();
        abort_unless($reviewer->isSuperadmin() || $reviewer->hasRole('PC_BPH'), 403);
        if ($user->id === $reviewer->id) {
            throw ValidationException::withMessages(['decision' => 'Akun Anda harus diperiksa oleh BPH atau superadmin lain.']);
        }
        abort_unless($user->organizationAccess->contains(fn ($access) => $reviewer->canManageOrganization($access->organization)), 403);
        $data = request()->validate(['decision' => ['required', 'in:active,rejected'], 'role' => ['required_if:decision,active', 'in:MEMBER,ORG_ADMIN,PC_BPH']]);
        DB::transaction(function () use ($data, $user, $reviewer) {
            $user->update(['status' => $data['decision']]);
            if ($data['decision'] === 'active') {
                $user->organizationAccess()->update(['role' => $data['role'], 'is_active' => true, 'approved_by' => $reviewer->id, 'approved_at' => now()]);
            }
            DB::table('sessions')->where('user_id', $user->id)->delete();
        });

        return back()->with('status', 'Status akun berhasil diperbarui.');
    }
}
