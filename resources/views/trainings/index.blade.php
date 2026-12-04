<x-layouts.app title="Kaderisasi">
    <div class="page-head">
        <div>
            <h1 class="page-title">Kaderisasi</h1>
            <p class="page-copy">Catat kegiatan, peserta, kehadiran, kelulusan, dan nomor sertifikat dalam satu alur.</p>
        </div>
        @if(auth()->user()->manageableOrganizations()->exists())
            <a class="btn btn-primary" href="{{ route('trainings.create') }}">Tambah kegiatan</a>
        @endif
    </div>
    <x-list-filter route="trainings.index" :filters="$filters" search-label="Cari kegiatan" placeholder="Nama kegiatan atau organisasi" category-label="Jenis kaderisasi" category-name="type" :categories="$types->mapWithKeys(fn ($type) => [$type->id => $type->body.' · '.$type->code.' · '.$type->name])->all()" />
    <div class="panel overflow-hidden">
        @if($trainings->isEmpty())
            @if($filters)<x-empty-state title="Tidak ada hasil" copy="Tidak ada kegiatan yang sesuai. Ubah kata kunci atau jenis kaderisasi." />@else<x-empty-state title="Belum ada kegiatan" copy="Buat kegiatan kaderisasi pertama untuk organisasi Anda." />@endif
        @else
            <div class="table-scroll hidden md:block">
                <table class="data-table">
                    <thead><tr><th>Kegiatan</th><th>Jenis</th><th>Organisasi</th><th>Tanggal</th><th>Status</th><th><span class="sr-only">Tindakan</span></th></tr></thead>
                    <tbody>
                    @foreach($trainings as $item)
                        <tr>
                            <td><strong>{{ $item->name }}</strong><div class="text-muted">{{ $item->location }}</div></td>
                            <td>{{ $item->type->body }} · {{ $item->type->code }}</td>
                            <td>{{ $item->organization->name }}</td>
                            <td>{{ $item->starts_at->format('d/m/Y') }}</td>
                            <td><x-status :value="$item->approval_status" /></td>
                            <td class="text-right">@if(auth()->user()->canManageOrganization($item->organization))<a class="action-link" href="{{ route('trainings.edit',$item) }}">Kelola kegiatan</a>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="md:hidden">
                @foreach($trainings as $item)
                    <article class="mobile-card">
                        <div class="flex justify-between gap-3"><p class="font-semibold">{{ $item->name }}</p><x-status :value="$item->approval_status" /></div>
                        <p class="mt-2 text-sm text-muted">{{ $item->type->body }} · {{ $item->type->code }} · {{ $item->organization->name }} · {{ $item->starts_at->format('d/m/Y') }}</p>
                        @if(auth()->user()->canManageOrganization($item->organization))<a class="action-link mt-3" href="{{ route('trainings.edit',$item) }}">Kelola kegiatan</a>@endif
                    </article>
                @endforeach
            </div>
        @endif
    </div>
    <div class="mt-5">{{ $trainings->links() }}</div>
</x-layouts.app>
