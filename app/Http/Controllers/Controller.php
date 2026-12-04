<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Letter;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\OrganizationPeriod;
use App\Models\TrainingEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

abstract class Controller
{
    protected function softDelete(Model $model, string $label): RedirectResponse
    {
        abort_unless(request()->user()?->isSuperadmin(), 403);
        request()->validate([
            'confirmation' => ['required', Rule::in([$label])],
        ], [
            'confirmation.in' => 'Teks konfirmasi tidak sama dengan data yang akan dihapus.',
        ]);
        DB::transaction(fn () => $model->delete());

        $index = match ($model::class) {
            Organization::class => 'organizations.index',
            Membership::class => 'members.index',
            OrganizationPeriod::class => 'periods.index',
            TrainingEvent::class => 'trainings.index',
            Letter::class => 'letters.index',
            Document::class => 'documents.index',
        };

        return redirect()->route($index)->with('status', 'Data dihapus dari tampilan. Riwayat tetap tersimpan.');
    }
}
