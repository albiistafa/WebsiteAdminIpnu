<x-layouts.app title="Kelembagaan">
    <div class="page-head">
        <div><h1 class="page-title">Kelembagaan</h1><p class="page-copy">Struktur PC, PAC, PR, dan PK yang dapat Anda akses.</p></div>
        @if(auth()->user()->isSuperadmin())<a class="btn btn-primary" href="{{ route('organizations.create') }}">Tambah organisasi</a>@endif
    </div>
    <x-list-filter route="organizations.index" :filters="$filters" search-label="Cari organisasi" placeholder="Cari nama organisasi" category-label="Tingkat" category-name="level" :categories="['PC' => 'PC', 'PAC' => 'PAC', 'PR' => 'PR', 'PK' => 'PK']" secondary-label="Badan" secondary-name="body" :secondary-categories="['IPNU' => 'IPNU', 'IPPNU' => 'IPPNU', 'BERSAMA' => 'Bersama']" />
    <div class="panel overflow-hidden">
        @if($organizations->isEmpty())
            @if($filters)
                <x-empty-state title="Tidak ada hasil" copy="Tidak ada organisasi yang sesuai. Ubah kata kunci atau pilihan filter." />
            @else
                <x-empty-state title="Belum ada organisasi" copy="Organisasi yang dapat Anda akses akan muncul di sini." />
            @endif
        @else
            <div class="table-scroll hidden md:block"><table class="data-table"><thead><tr><th>Organisasi</th><th>Badan</th><th>Induk</th><th>Status</th><th><span class="sr-only">Tindakan</span></th></tr></thead><tbody>
                @foreach($organizations as $item)<tr><td><strong>{{ $item->name }}</strong></td><td>{{ $item->body }}</td><td>{{ $item->parent?->name ?? 'Tidak ada' }}</td><td><x-status :value="$item->status" /></td><td class="text-right">@if(auth()->user()->canManageOrganization($item))<a class="action-link" href="{{ route('organizations.edit', $item) }}">Edit organisasi</a>@endif</td></tr>@endforeach
            </tbody></table></div>
            <div class="md:hidden">@foreach($organizations as $item)<article class="mobile-card"><div class="flex justify-between gap-3"><p class="font-semibold">{{ $item->name }}</p><x-status :value="$item->status" /></div><p class="mt-2 text-sm text-muted">{{ $item->body }} · Induk: {{ $item->parent?->name ?? 'Tidak ada' }}</p>@if(auth()->user()->canManageOrganization($item))<a class="action-link mt-3" href="{{ route('organizations.edit', $item) }}">Edit organisasi</a>@endif</article>@endforeach</div>
        @endif
    </div>
    <div class="mt-5">{{ $organizations->links() }}</div>
</x-layouts.app>
