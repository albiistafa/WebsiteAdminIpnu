<x-layouts.app title="Arsip dokumen">
    <div class="page-head">
        <div><h1 class="page-title">Arsip dokumen</h1><p class="page-copy">Dokumen dapat diunduh setelah pemeriksaan file selesai.</p></div>
        @if(auth()->user()->manageableOrganizations()->exists())<a class="btn btn-primary" href="{{ route('documents.create') }}">Unggah dokumen</a>@endif
    </div>
    <x-list-filter route="documents.index" :filters="$filters" search-label="Cari dokumen" placeholder="Judul atau nomor dokumen" category-label="Kategori" category-name="category" :categories="['SP' => 'SP', 'SK' => 'SK', 'product_law' => 'Produk hukum', 'certificate' => 'Sertifikat', 'training_report' => 'Laporan kaderisasi', 'training_proposal' => 'Pengajuan kaderisasi', 'letter' => 'Surat', 'other' => 'Lainnya']" />
    <div class="panel overflow-hidden">
        @if($documents->isEmpty())
            @if($filters)
                <x-empty-state title="Tidak ada hasil" copy="Tidak ada dokumen yang sesuai. Ubah kata kunci atau kategori." />
            @else
                <x-empty-state title="Belum ada dokumen" copy="Unggah dokumen pertama. File akan diperiksa sebelum unduhan tersedia." />
            @endif
        @else
            <div class="table-scroll hidden md:block"><table class="data-table"><thead><tr><th>Dokumen</th><th>Kategori</th><th>Organisasi</th><th>Pemeriksaan file</th><th><span class="sr-only">Tindakan</span></th></tr></thead><tbody>
                @foreach($documents as $item)<tr><td><strong>{{ $item->title }}</strong><div class="text-muted">{{ $item->document_number ?? $item->original_filename }}</div></td><td>{{ $item->category === 'training_proposal' ? 'Pengajuan kaderisasi' : str($item->category)->replace('_',' ')->title() }}</td><td>{{ $item->organization->name }}</td><td><x-status :value="$item->scan_status" /></td><td class="text-right">@if($item->scan_status==='clean')<a class="action-link" href="{{ route('documents.download',$item) }}">Unduh dokumen</a>@else<span class="text-muted">Belum siap diunduh</span>@endif @if(auth()->user()->isSuperadmin())<x-delete-resource :action="route('documents.destroy',$item)" :label="$item->title" compact />@endif</td></tr>@endforeach
            </tbody></table></div>
            <div class="md:hidden">@foreach($documents as $item)<article class="mobile-card"><div class="flex justify-between gap-3"><p class="font-semibold">{{ $item->title }}</p><x-status :value="$item->scan_status" /></div><p class="mt-2 text-sm text-muted">{{ $item->organization->name }} · {{ $item->category === 'training_proposal' ? 'Pengajuan kaderisasi' : str($item->category)->replace('_',' ')->title() }}</p>@if($item->scan_status==='clean')<a class="action-link mt-3" href="{{ route('documents.download',$item) }}">Unduh dokumen</a>@endif @if(auth()->user()->isSuperadmin())<x-delete-resource :action="route('documents.destroy',$item)" :label="$item->title" compact />@endif</article>@endforeach</div>
        @endif
    </div>
    <div class="mt-5">{{ $documents->links() }}</div>
</x-layouts.app>
