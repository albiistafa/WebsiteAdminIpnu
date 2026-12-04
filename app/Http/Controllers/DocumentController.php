<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentRequest;
use App\Models\Document;
use App\Models\Letter;
use App\Models\Organization;
use App\Support\DocumentUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use League\Flysystem\UnableToWriteFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function index(): View
    {
        $search = request()->query('search');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $category = request()->query('category');
        $category = in_array($category, ['SP', 'SK', 'product_law', 'certificate', 'training_report', 'training_proposal', 'letter', 'other'], true) ? $category : null;
        $user = request()->user();
        $accessibleIds = $user->accessibleOrganizations()->pluck('id');
        $manageableIds = $user->manageableOrganizations()->pluck('id');
        $query = Document::with('organization')->where(function ($query) use ($user, $accessibleIds, $manageableIds) {
            $query->where(fn ($q) => $q->whereIn('organization_id', $accessibleIds)->where('access_level', 'organization'))
                ->orWhereIn('organization_id', $manageableIds)
                ->orWhere('uploaded_by', $user->id);
            if ($user->isSuperadmin() || $user->hasRole('PC_BPH')) {
                $query->orWhere(fn ($q) => $q->whereIn('organization_id', $accessibleIds)->where('access_level', 'pc'));
            }
        })->latest();
        if ($search !== '') {
            $term = '%'.mb_strtolower($search).'%';
            $query->where(fn ($q) => $q
                ->whereRaw('LOWER(title) LIKE ?', [$term])
                ->orWhereRaw('LOWER(document_number) LIKE ?', [$term]));
        }
        if ($category) $query->where('category', $category);
        $filters = array_filter(compact('search', 'category'), fn ($value) => $value !== null && $value !== '');

        return view('documents.index', ['documents' => $query->paginate(15)->appends($filters), 'filters' => $filters]);
    }

    public function create(): View
    {
        $organizations = request()->user()->manageableOrganizations()->orderBy('name')->get();
        abort_if($organizations->isEmpty(), 403);

        return view('documents.form', ['organizations' => $organizations]);
    }

    public function store(DocumentRequest $request): RedirectResponse
    {
        $org = Organization::findOrFail($request->organization_id);
        abort_unless($request->user()->canManageOrganization($org), 403);
        try {
            DocumentUpload::store($request->file('file'), $request->user(), $request->safe()->except('file'));
        } catch (UnableToWriteFile $exception) {
            report($exception);

            return back()->withInput($request->safe()->except('file'))->withErrors([
                'file' => 'Dokumen belum dapat disimpan. Coba kembali atau hubungi superadmin.',
            ]);
        }

        return redirect()->route('documents.index')->with('status', 'Dokumen disimpan. File sedang diperiksa sebelum bisa diunduh.');
    }

    public function download(Document $document): StreamedResponse
    {
        $user = request()->user();
        $canRead = match ($document->access_level) {
            'organization' => $user->accessibleOrganizations()->whereKey($document->organization_id)->exists(),
            'pc' => $user->isSuperadmin() || $user->hasRole('PC_BPH'),
            'private' => $document->uploaded_by === $user->id || $user->canManageOrganization($document->organization),
            default => false,
        };
        abort_unless($canRead, 403);
        abort_unless($document->scan_status === 'clean', 423, 'File belum siap diunduh. Coba lagi setelah pemeriksaan selesai.');

        return Storage::disk('private')->download($document->storage_path, $document->original_filename, ['Content-Type' => 'application/octet-stream']);
    }

    public function destroy(Document $document): RedirectResponse
    {
        abort_unless(request()->user()->isSuperadmin(), 403);
        if (DB::table('training_documents')->where('document_id', $document->id)->exists()) {
            throw ValidationException::withMessages(['file' => 'File ini masih dipakai oleh kegiatan kaderisasi.']);
        }
        if (Letter::where('final_document_id', $document->id)->exists()) {
            throw ValidationException::withMessages(['file' => 'File ini masih dipakai oleh surat. Hapus suratnya lebih dulu jika memang tidak diperlukan.']);
        }

        return $this->softDelete($document, $document->title);
    }
}
