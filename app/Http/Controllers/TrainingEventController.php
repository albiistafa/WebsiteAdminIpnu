<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentRequest;
use App\Http\Requests\TrainingEventRequest;
use App\Models\Organization;
use App\Models\TrainingEvent;
use App\Models\TrainingType;
use App\Support\DocumentUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;
use League\Flysystem\UnableToWriteFile;

class TrainingEventController extends Controller
{
    public function index(): View
    {
        $search = request()->query('search');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $type = request()->query('type');
        $types = TrainingType::orderBy('body')->orderBy('name')->get();
        $type = is_string($type) && $types->contains('id', $type) ? $type : null;
        $ids = request()->user()->accessibleOrganizations()->pluck('id');
        $query = TrainingEvent::with(['organization', 'type'])->whereIn('organization_id', $ids)->latest('starts_at');
        if ($search !== '') $query->where(fn ($q) => $q->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($search).'%'])->orWhereHas('organization', fn ($o) => $o->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($search).'%'])));
        if ($type) $query->where('training_type_id', $type);
        $filters = array_filter(compact('search', 'type'), fn ($value) => $value !== null && $value !== '');

        return view('trainings.index', ['trainings' => $query->paginate(15)->appends($filters), 'filters' => $filters, 'types' => $types]);
    }

    public function create(): View
    {
        $organizations = request()->user()->manageableOrganizations()->orderBy('name')->get();
        abort_if($organizations->isEmpty(), 403);

        return view('trainings.form', ['training' => new TrainingEvent, 'organizations' => $organizations, 'types' => TrainingType::where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(TrainingEventRequest $request): RedirectResponse
    {
        $org = Organization::findOrFail($request->organization_id);
        abort_unless($request->user()->canManageOrganization($org), 403);
        TrainingEvent::create($request->validated());

        return redirect()->route('trainings.index')->with('status', 'Kegiatan kaderisasi berhasil dibuat.');
    }

    public function edit(TrainingEvent $training): View
    {
        abort_unless(request()->user()->canManageOrganization($training->organization), 403);

        $training->load('proposalDocuments');

        return view('trainings.form', ['training' => $training, 'organizations' => request()->user()->manageableOrganizations()->orderBy('name')->get(), 'types' => TrainingType::where('is_active', true)->orderBy('name')->get()]);
    }

    public function update(TrainingEventRequest $request, TrainingEvent $training): RedirectResponse
    {
        abort_unless($request->user()->canManageOrganization($training->organization), 403);
        $organization = Organization::findOrFail($request->organization_id);
        abort_unless($request->user()->canManageOrganization($organization), 403);
        if ($organization->id !== $training->organization_id && $training->proposalDocuments()->exists()) {
            throw ValidationException::withMessages(['organization_id' => 'Organisasi tidak dapat diganti setelah PDF pengajuan diunggah.']);
        }
        $training->update($request->validated());

        return redirect()->route('trainings.index')->with('status', 'Kegiatan kaderisasi berhasil diperbarui.');
    }

    public function submit(TrainingEvent $training): RedirectResponse
    {
        abort_unless(request()->user()->canManageOrganization($training->organization), 403);
        abort_unless(in_array($training->approval_status, ['draft', 'returned'], true), 403);
        request()->validate(['file' => ['required', ...DocumentRequest::pdfRules()]]);

        try {
            DB::transaction(function () use ($training): void {
                $document = DocumentUpload::store(request()->file('file'), request()->user(), [
                    'organization_id' => $training->organization_id,
                    'category' => 'training_proposal',
                    'title' => 'Pengajuan '.$training->name,
                    'access_level' => 'private',
                ]);
                $training->proposalDocuments()->attach($document->id, ['document_type' => 'proposal']);
                $training->update(['approval_status' => 'submitted', 'submitted_by' => request()->user()->id]);
            });
        } catch (UnableToWriteFile $exception) {
            report($exception);

            return back()->withErrors(['file' => 'Dokumen pengajuan belum dapat disimpan. Coba kembali atau hubungi superadmin.']);
        }

        return back()->with('status', 'Kegiatan diajukan. PDF sedang diperiksa sebelum dapat diunduh.');
    }

    public function review(TrainingEvent $training): RedirectResponse
    {
        $user = request()->user();
        abort_unless($user->canManageOrganization($training->organization) && ($user->isSuperadmin() || $user->hasRole('PC_BPH')), 403);
        if ($training->submitted_by === $user->id) {
            return back()->withErrors(['approval' => 'Kegiatan ini harus diperiksa oleh BPH atau superadmin lain.']);
        }
        $data = request()->validate(['decision' => ['required', 'in:approved,returned'], 'review_note' => ['nullable', 'string', 'max:2000']]);
        $proposal = $training->proposalDocuments()->latest('documents.created_at')->first();
        if ($data['decision'] === 'approved' && $proposal && $proposal->scan_status !== 'clean') {
            throw ValidationException::withMessages(['file' => 'Tunggu pemeriksaan PDF pengajuan selesai sebelum menyetujui kegiatan.']);
        }
        DB::transaction(fn () => $training->update(['approval_status' => $data['decision'], 'reviewed_by' => $user->id, 'review_note' => $data['review_note'] ?? null]));

        return back()->with('status', 'Keputusan pengesahan kaderisasi berhasil disimpan.');
    }
    public function destroy(TrainingEvent $training): RedirectResponse
    {
        return $this->softDelete($training, $training->name);
    }
}
