<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PublicInquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PublicInquiryController extends Controller
{
    public function index(): View
    {
        $user = request()->user();
        $manageableIds = $user->manageableOrganizations()->pluck('id');
        abort_unless($user->isSuperadmin() || $user->hasRole('PC_BPH') || $manageableIds->isNotEmpty(), 403);

        $search = request()->query('search');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $status = request()->query('status');
        $status = in_array($status, ['new', 'in_progress', 'completed', 'archived'], true) ? $status : null;

        $query = PublicInquiry::query()->with(['organization', 'reviewer.person'])->latest();

        if (! $user->isSuperadmin()) {
            $query->where(function ($sub) use ($user, $manageableIds) {
                $sub->whereIn('organization_id', $manageableIds);
                if ($user->hasRole('PC_BPH')) {
                    $bodies = $user->organizationAccess()
                        ->where('role', 'PC_BPH')
                        ->where('is_active', true)
                        ->with('organization')
                        ->get()
                        ->pluck('organization.body')
                        ->filter()
                        ->unique();
                    $sub->orWhere(fn ($nullOrg) => $nullOrg->whereNull('organization_id')->whereIn('body', $bodies));
                }
            });
        }

        if ($search !== '') {
            $like = '%'.mb_strtolower($search).'%';
            $query->where(fn ($q) => $q
                ->whereRaw('LOWER(reference_code) LIKE ?', [$like])
                ->orWhereRaw('LOWER(full_name) LIKE ?', [$like])
                ->orWhereRaw('LOWER(institution) LIKE ?', [$like])
                ->orWhereRaw('LOWER(pac_name) LIKE ?', [$like]));
        }

        if ($status !== null) {
            $query->where('status', $status);
        }

        $filters = array_filter(compact('search', 'status'), fn ($value) => $value !== null && $value !== '');

        return view('inquiries.index', [
            'inquiries' => $query->paginate(15)->appends($filters),
            'filters' => $filters,
        ]);
    }

    public function update(PublicInquiry $inquiry): RedirectResponse
    {
        $reviewer = request()->user();
        $allowed = $reviewer->isSuperadmin()
            || ($inquiry->organization !== null && $reviewer->canManageOrganization($inquiry->organization))
            || ($inquiry->organization === null && $reviewer->hasRole('PC_BPH') && $reviewer->organizationAccess()
                ->where('role', 'PC_BPH')
                ->where('is_active', true)
                ->with('organization')
                ->get()
                ->pluck('organization.body')
                ->contains($inquiry->body));

        abort_unless($allowed, 403);

        $data = request()->validate([
            'status' => ['required', 'in:new,in_progress,completed,archived'],
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($inquiry, $data, $reviewer) {
            $before = ['status' => $inquiry->status, 'review_note' => $inquiry->review_note];
            $inquiry->update([
                'status' => $data['status'],
                'review_note' => isset($data['review_note']) ? trim($data['review_note']) : null,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            AuditLog::create([
                'user_id' => $reviewer->id,
                'action' => 'public_inquiry_updated',
                'entity_type' => PublicInquiry::class,
                'entity_id' => $inquiry->id,
                'before_data' => $before,
                'after_data' => [
                    'status' => $inquiry->status,
                    'review_note' => $inquiry->review_note,
                ],
                'created_at' => now(),
            ]);
        });

        return back()->with('status', "Status permohonan {$inquiry->reference_code} diperbarui.");
    }
}
