<x-layouts.app title="Persuratan">
    <div class="page-head">
        <div><h1 class="page-title">Persuratan</h1><p class="page-copy">Catat surat, kirim ke organisasi lain, dan baca surat yang masuk. Pengiriman internal tidak memerlukan persetujuan PC.</p></div>
        @if(auth()->user()->manageableOrganizations()->exists())<a class="btn btn-primary" href="{{ route('letters.create') }}">Catat surat</a>@endif
    </div>
    <x-list-filter route="letters.index" :filters="$filters" search-label="Cari surat" placeholder="Nomor atau perihal" category-label="Jenis surat" category-name="direction" :categories="['incoming' => 'Masuk dari luar', 'outgoing' => 'Keluar', 'internal' => 'Antar-organisasi']" />
    <div class="panel overflow-hidden">
        @if($letters->isEmpty())
            @if($filters)
                <x-empty-state title="Tidak ada hasil" copy="Tidak ada surat yang sesuai. Ubah kata kunci atau jenis surat." />
            @else
                <x-empty-state title="Belum ada surat" copy="Catat surat masuk atau keluar untuk memulai arsip persuratan." />
            @endif
        @else
            <div class="table-scroll hidden md:block"><table class="data-table"><thead><tr><th>Nomor</th><th>Perihal</th><th>Arah</th><th>Tanggal</th><th>Status</th><th><span class="sr-only">Tindakan</span></th></tr></thead><tbody>
                @foreach($letters as $item)<tr><td><strong>{{ $item->letter_number }}</strong><div class="text-muted">{{ $item->organization->name }}</div></td><td>{{ $item->subject }}</td><td>{{ $item->sent_at ? 'Antar-organisasi' : ($item->direction === 'incoming' ? 'Masuk dari luar' : 'Keluar') }}@if($item->sent_at && $item->recipientOrganization)<div class="text-muted">Ke {{ $item->recipientOrganization->name }}</div>@endif</td><td>{{ $item->letter_date->format('d/m/Y') }}</td><td><x-status :value="$item->sent_at ? 'sent' : $item->status" /></td><td class="text-right"><a class="action-link" href="{{ route('letters.show',$item) }}">Baca surat</a></td></tr>@endforeach
            </tbody></table></div>
            <div class="md:hidden">@foreach($letters as $item)<article class="mobile-card"><div class="flex justify-between gap-3"><p class="font-semibold">{{ $item->letter_number }}</p><x-status :value="$item->sent_at ? 'sent' : $item->status" /></div><p class="mt-2">{{ $item->subject }}</p><p class="mt-1 text-sm text-muted">{{ $item->organization->name }} · {{ $item->letter_date->format('d/m/Y') }}</p>@if($item->sent_at && $item->recipientOrganization)<p class="mt-1 text-sm text-muted">Ke {{ $item->recipientOrganization->name }}</p>@endif<a class="action-link mt-3" href="{{ route('letters.show',$item) }}">Baca surat</a></article>@endforeach</div>
        @endif
    </div>
    <div class="mt-5">{{ $letters->links() }}</div>
</x-layouts.app>
