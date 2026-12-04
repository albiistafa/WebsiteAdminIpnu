<?php

namespace App\Http\Controllers;

use App\Http\Requests\LetterRequest;
use App\Models\Letter;
use App\Models\Organization;
use App\Models\OrganizationPeriod;
use App\Support\DocumentUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use League\Flysystem\UnableToWriteFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LetterController extends Controller
{
    public function index(): View
    {
        $search = request()->query('search');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $direction = request()->query('direction');
        $direction = in_array($direction, ['incoming', 'outgoing', 'internal'], true) ? $direction : null;
        $ids = request()->user()->accessibleOrganizations()->pluck('id');
        $query = Letter::with(['organization', 'recipientOrganization'])
            ->where(fn ($q) => $q->whereIn('organization_id', $ids)
                ->orWhere(fn ($incoming) => $incoming->whereIn('recipient_organization_id', $ids)->whereNotNull('sent_at')))
            ->latest('letter_date');
        if ($search !== '') {
            $term = '%'.mb_strtolower($search).'%';
            $query->where(fn ($q) => $q
                ->whereRaw('LOWER(letter_number) LIKE ?', [$term])
                ->orWhereRaw('LOWER(subject) LIKE ?', [$term]));
        }
        if ($direction === 'internal') $query->whereNotNull('sent_at');
        elseif ($direction) $query->whereNull('sent_at')->where('direction', $direction);
        $filters = array_filter(compact('search', 'direction'), fn ($value) => $value !== null && $value !== '');

        return view('letters.index', ['letters' => $query->paginate(15)->appends($filters), 'filters' => $filters]);
    }

    public function create(): View
    {
        return $this->form(new Letter);
    }

    public function store(LetterRequest $request): RedirectResponse
    {
        $org = Organization::findOrFail($request->organization_id);
        abort_unless($request->user()->canManageOrganization($org), 403);
        try {
            $letter = DB::transaction(function () use ($request) {
                $data = $request->safe()->except('file');
                if ($request->hasFile('file')) {
                    $data['final_document_id'] = $this->uploadFile($request);
                }

                return Letter::create($data);
            });
        } catch (UnableToWriteFile $exception) {
            report($exception);

            return back()->withInput($request->safe()->except('file'))->withErrors(['file' => 'File surat belum dapat disimpan. Coba lagi atau hubungi superadmin.']);
        }

        return redirect()->route($letter->recipient_organization_id ? 'letters.show' : 'letters.index', $letter->recipient_organization_id ? $letter : [])->with('status', 'Surat berhasil dicatat.');
    }

    public function edit(Letter $letter): View
    {
        abort_unless(request()->user()->canManageOrganization($letter->organization), 403);
        abort_if($letter->sent_at, 403);

        return $this->form($letter);
    }

    public function update(LetterRequest $request, Letter $letter): RedirectResponse
    {
        abort_unless($request->user()->canManageOrganization($letter->organization), 403);
        $organization = Organization::findOrFail($request->organization_id);
        abort_unless($request->user()->canManageOrganization($organization), 403);
        try {
            DB::transaction(function () use ($letter, $request) {
                $current = Letter::whereKey($letter->id)->lockForUpdate()->firstOrFail();
                abort_if($current->sent_at, 403);
                $data = $request->safe()->except('file');
                if ($request->hasFile('file')) {
                    $data['final_document_id'] = $this->uploadFile($request);
                } elseif ($current->final_document_id && $current->organization_id !== $data['organization_id']) {
                    throw ValidationException::withMessages(['file' => 'Unggah ulang file surat saat mengganti organisasi pengirim.']);
                }
                $current->update($data);
            });
        } catch (UnableToWriteFile $exception) {
            report($exception);

            return back()->withInput($request->safe()->except('file'))->withErrors(['file' => 'File surat belum dapat disimpan. Coba lagi atau hubungi superadmin.']);
        }

        $letter->refresh();

        return redirect()->route($letter->recipient_organization_id ? 'letters.show' : 'letters.index', $letter->recipient_organization_id ? $letter : [])->with('status', 'Surat berhasil diperbarui.');
    }

    public function show(Letter $letter): View
    {
        $ids = request()->user()->accessibleOrganizations()->pluck('id');
        abort_unless($ids->contains($letter->organization_id) || ($letter->sent_at && $ids->contains($letter->recipient_organization_id)), 403);

        return view('letters.show', ['letter' => $letter->load(['organization', 'recipientOrganization', 'finalDocument'])]);
    }

    public function send(Letter $letter): RedirectResponse
    {
        abort_unless(request()->user()->canManageOrganization($letter->organization), 403);
        DB::transaction(function () use ($letter) {
            $current = Letter::whereKey($letter->id)->lockForUpdate()->firstOrFail();
            if ($current->sent_at) {
                throw ValidationException::withMessages(['file' => 'Surat ini sudah dikirim.']);
            }
            if ($current->status !== 'final' || $current->direction !== 'outgoing' || ! $current->recipient_organization_id) {
                throw ValidationException::withMessages(['file' => 'Pilih Surat keluar, organisasi tujuan, dan status Final sebelum mengirim.']);
            }
            $document = $current->finalDocument;
            if (! $document || $document->organization_id !== $current->organization_id) {
                throw ValidationException::withMessages(['file' => 'Unggah file PDF surat sebelum mengirim.']);
            }
            if ($document->scan_status !== 'clean' || ! Storage::disk('private')->exists($document->storage_path)) {
                throw ValidationException::withMessages(['file' => 'File surat belum siap. Tunggu pemeriksaan selesai atau unggah ulang jika ditolak.']);
            }
            if (! ($current->recipient_organization_id !== $current->organization_id
                && Organization::whereKey($current->organization_id)->where('status', 'active')->exists()
                && Organization::whereKey($current->recipient_organization_id)->where('status', 'active')->exists())) {
                throw ValidationException::withMessages(['recipient_organization_id' => 'Organisasi pengirim atau tujuan tidak aktif. Pilih organisasi lain.']);
            }
            $current->forceFill(['sent_at' => now()])->save();
        });

        return redirect()->route('letters.show', $letter)->with('status', 'Surat terkirim ke organisasi tujuan.');
    }

    public function download(Letter $letter): StreamedResponse
    {
        $ids = request()->user()->accessibleOrganizations()->pluck('id');
        abort_unless($ids->contains($letter->organization_id) || ($letter->sent_at && $ids->contains($letter->recipient_organization_id)), 403);
        $document = $letter->finalDocument;
        abort_unless($document && $document->scan_status === 'clean' && Storage::disk('private')->exists($document->storage_path), 423);

        return Storage::disk('private')->download($document->storage_path, $document->original_filename, ['Content-Type' => 'application/octet-stream']);
    }

    private function uploadFile(LetterRequest $request): string
    {
        return DocumentUpload::store($request->file('file'), $request->user(), [
            'organization_id' => $request->organization_id,
            'category' => 'letter',
            'title' => $request->subject,
            'document_number' => $request->letter_number,
            'issued_at' => $request->letter_date,
            'access_level' => 'private',
        ])->id;
    }

    private function form(Letter $letter): View
    {
        $organizations = request()->user()->manageableOrganizations()->orderBy('name')->get();
        abort_if($organizations->isEmpty(), 403);

        return view('letters.form', [
            'letter' => $letter,
            'organizations' => $organizations,
            'recipients' => Organization::where('status', 'active')->orderBy('name')->get(),
            'periods' => OrganizationPeriod::with('organization')->whereIn('organization_id', $organizations->pluck('id'))->orderByDesc('starts_at')->get(),
        ]);
    }

    public function destroy(Letter $letter): RedirectResponse
    {
        return $this->softDelete($letter, $letter->letter_number);
    }
}
