<x-layouts.app title="Anggota dan kader">
    <div class="page-head">
        <div><h1 class="page-title">Anggota dan kader</h1><p class="page-copy">Data keanggotaan menggunakan NIA/NIPP atau nomor internal, bukan NIK.</p></div>
        @if(auth()->user()->manageableMemberOrganizations()->exists())<a class="btn btn-primary" href="{{ route('members.create') }}">Tambah anggota</a>@endif
    </div>
    <x-list-filter route="members.index" :filters="$filters" search-label="Cari anggota" placeholder="Nama atau nomor anggota" category-label="Status" category-name="status" :categories="['active' => 'Aktif', 'inactive' => 'Tidak aktif', 'alumni' => 'Alumni']" />
    <div class="panel overflow-hidden">
        @if($memberships->isEmpty())
            @if($filters)
                <x-empty-state title="Tidak ada hasil" copy="Tidak ada anggota yang sesuai. Ubah kata kunci atau status." />
            @else
                <x-empty-state title="Belum ada anggota" copy="Tambahkan anggota pertama untuk organisasi Anda." />
            @endif
        @else
            <div class="table-scroll hidden md:block"><table class="data-table"><thead><tr><th>Nama</th><th>Nomor anggota</th><th>Organisasi</th><th>Status</th><th><span class="sr-only">Tindakan</span></th></tr></thead><tbody>
                @foreach($memberships as $item)<tr><td><strong>{{ $item->person->full_name }}</strong><div class="text-muted">{{ $item->body }}</div></td><td>{{ $item->member_number }}</td><td>{{ $item->organization->name }}</td><td><x-status :value="$item->status" /></td><td class="text-right">@if(auth()->user()->canManageMemberOrganization($item->organization))<a class="action-link" href="{{ route('members.edit',$item) }}">Edit anggota</a>@endif</td></tr>@endforeach
            </tbody></table></div>
            <div class="md:hidden">@foreach($memberships as $item)<article class="mobile-card"><div class="flex justify-between gap-3"><p class="font-semibold">{{ $item->person->full_name }}</p><x-status :value="$item->status" /></div><p class="mt-2 text-sm text-muted">{{ $item->member_number }} · {{ $item->organization->name }}</p>@if(auth()->user()->canManageMemberOrganization($item->organization))<a class="action-link mt-3" href="{{ route('members.edit',$item) }}">Edit anggota</a>@endif</article>@endforeach</div>
        @endif
    </div>
    <div class="mt-5">{{ $memberships->links() }}</div>
</x-layouts.app>
