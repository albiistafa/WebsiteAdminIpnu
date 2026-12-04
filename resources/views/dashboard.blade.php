<x-layouts.app title="Ringkasan kerja">
    <div class="page-head">
        <div>
            <h1 class="page-title">Yang perlu ditindaklanjuti</h1>
            <p class="page-copy">Pilih pekerjaan yang menjadi tanggung jawab Anda. Daftar ini menampilkan pengajuan dan tugas terbaru.</p>
        </div>
    </div>

    <section class="mb-7" aria-labelledby="organization-counts-title">
        <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
            <div><h2 id="organization-counts-title" class="text-base font-bold">Jumlah organisasi</h2><p class="mt-1 text-sm text-muted">Sesuai akses Anda saat ini.</p></div>
            <a class="text-link text-sm" href="{{ route('organizations.index') }}">Lihat kelembagaan</a>
        </div>
        <div class="grid gap-3 sm:grid-cols-3">
            @foreach(['PAC', 'PR', 'PK'] as $level)
                <a class="panel block min-w-0 p-4 transition-colors hover:border-green hover:bg-green-soft focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-green" href="{{ route('organizations.index', ['level' => $level]) }}" aria-label="Lihat {{ $organizationCounts[$level] ?? 0 }} organisasi {{ $level }}">
                    <span class="block text-sm font-semibold text-muted">{{ $level }}</span>
                    <strong class="mt-2 block text-3xl leading-none text-ink">{{ $organizationCounts[$level] ?? 0 }}</strong>
                    <span class="mt-3 block text-sm font-semibold text-green">Lihat {{ $level }}</span>
                </a>
            @endforeach
        </div>
    </section>

    <div class="dashboard-work grid gap-5 {{ auth()->user()->isSuperadmin() || auth()->user()->hasRole('PC_BPH') ? 'xl:grid-cols-2' : 'max-w-3xl' }}">
        @if(auth()->user()->isSuperadmin() || auth()->user()->hasRole('PC_BPH'))
            <section class="panel overflow-hidden" aria-labelledby="pending-accounts-title">
                <div class="dashboard-card-head"><h2 id="pending-accounts-title" class="text-base font-bold">Persetujuan akun</h2></div>
                <div class="work-list">
                    @forelse($pendingUsers as $item)
                        <div class="work-item"><div><p class="font-semibold break-words">{{ $item->person?->full_name }}</p><p class="mt-1 text-sm text-muted break-all">{{ $item->email }}</p></div><span class="text-sm text-muted">Menunggu persetujuan</span></div>
                    @empty
                        <x-empty-state title="Tidak ada akun menunggu" copy="Pendaftaran baru akan muncul di sini untuk diperiksa." />
                    @endforelse
                </div>
            </section>

            <section class="panel overflow-hidden" aria-labelledby="pending-periods-title">
                <div class="dashboard-card-head"><h2 id="pending-periods-title" class="text-base font-bold">Pengesahan periode</h2></div>
                <div class="work-list">
                    @forelse($pendingPeriods as $item)
                        <div class="work-item"><div><p class="font-semibold break-words">{{ $item->name }}</p><p class="mt-1 text-sm text-muted">{{ $item->organization->name }}</p></div><a class="action-link" href="{{ route('periods.edit', $item) }}">Periksa periode</a></div>
                    @empty
                        <x-empty-state title="Tidak ada periode menunggu" copy="Periode yang diajukan untuk pengesahan akan muncul di sini." />
                    @endforelse
                </div>
            </section>

            <section class="panel overflow-hidden" aria-labelledby="pending-trainings-title">
                <div class="dashboard-card-head"><h2 id="pending-trainings-title" class="text-base font-bold">Pengesahan kaderisasi</h2></div>
                <div class="work-list">
                    @forelse($pendingTrainings as $item)
                        <div class="work-item"><div><p class="font-semibold break-words">{{ $item->name }}</p><p class="mt-1 text-sm text-muted">{{ $item->type->body }} · {{ $item->type->name }} · {{ $item->organization->name }}</p></div><a class="action-link" href="{{ route('trainings.edit', $item) }}">Periksa kegiatan</a></div>
                    @empty
                        <x-empty-state title="Tidak ada kegiatan menunggu" copy="Kaderisasi yang diajukan untuk pengesahan akan muncul di sini." />
                    @endforelse
                </div>
            </section>
        @endif

        <section class="panel overflow-hidden" aria-labelledby="dispositions-title">
            <div class="dashboard-card-head"><h2 id="dispositions-title" class="text-base font-bold">Disposisi saya</h2></div>
            <div class="work-list">
                @forelse($openDispositions as $item)
                    <div class="work-item"><div><p class="font-semibold break-words">{{ $item->instruction }}</p><p class="mt-1 text-sm text-muted">Batas waktu: {{ $item->due_date?->translatedFormat('d F Y') ?? 'tidak ditentukan' }}</p></div><a class="action-link" href="{{ route('letters.dispositions.edit', $item) }}">Perbarui status</a></div>
                @empty
                    <x-empty-state title="Tidak ada disposisi terbuka" copy="Disposisi baru yang ditujukan kepada Anda akan muncul di sini." />
                @endforelse
            </div>
        </section>
    </div>
</x-layouts.app>
