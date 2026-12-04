<x-layouts.app title="Permohonan publik">
    <div class="page-head">
        <div>
            <h1 class="page-title">Permohonan dari laman publik</h1>
            <p class="page-copy">Daftar permohonan layanan MAKESTA, SiRekan, CBP-KPP, dan administrasi yang dikirim melalui landing page PC IPNU IPPNU Kota Malang.</p>
        </div>
    </div>

    <x-list-filter
        route="inquiries.index"
        :filters="$filters"
        search-label="Cari permohonan"
        placeholder="Kode referensi, nama, sekolah/kampus, atau PAC"
        category-label="Status"
        category-name="status"
        :categories="['new' => 'Baru', 'in_progress' => 'Dikerjakan', 'completed' => 'Selesai', 'archived' => 'Diarsipkan']"
    />

    @php
        $serviceLabels = [
            'makesta' => 'MAKESTA / LAKMUD',
            'sirekan' => 'Pendataan SiRekan',
            'cbp' => 'DIKLATAMA CBP-KPP',
            'administrasi' => 'Administrasi & Surat',
        ];
    @endphp

    <div class="space-y-4">
        @forelse($inquiries as $item)
            <article class="panel p-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs font-semibold text-muted">{{ $item->reference_code }}</span>
                            <x-status :value="$item->status" />
                            <span class="badge badge-blue">{{ $item->body }} · {{ $serviceLabels[$item->service_type] ?? $item->service_type }}</span>
                        </div>
                        <h2 class="font-bold text-ink">{{ $item->full_name }}</h2>
                        <p class="text-sm text-muted">{{ $item->institution }} · {{ $item->organization?->name ?? $item->pac_name }}</p>
                        <p class="text-sm text-ink">WhatsApp: <span class="font-mono">{{ $item->whatsapp }}</span> · Dikirim {{ $item->created_at?->translatedFormat('d F Y H:i') }}</p>
                        @if($item->notes)
                            <p class="mt-2 rounded-lg border border-line bg-paper p-3 text-sm text-ink">{{ $item->notes }}</p>
                        @endif
                        @if($item->review_note)
                            <p class="text-xs text-muted">Catatan tindak lanjut ({{ $item->reviewer?->person?->full_name ?? $item->reviewer?->email }}): {{ $item->review_note }}</p>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('inquiries.update', $item) }}" class="grid gap-3 sm:grid-cols-[170px_220px_auto]">
                        @csrf
                        @method('PATCH')
                        <label>
                            <span class="sr-only">Status tindak lanjut</span>
                            <select class="field mt-0" name="status" required>
                                <option value="new" @selected($item->status === 'new')>Baru</option>
                                <option value="in_progress" @selected($item->status === 'in_progress')>Dikerjakan</option>
                                <option value="completed" @selected($item->status === 'completed')>Selesai</option>
                                <option value="archived" @selected($item->status === 'archived')>Diarsipkan</option>
                            </select>
                        </label>
                        <label>
                            <span class="sr-only">Catatan tindak lanjut</span>
                            <input class="field mt-0" type="text" name="review_note" maxlength="500" value="{{ $item->review_note }}" placeholder="Catatan tindak lanjut (opsional)">
                        </label>
                        <button class="btn btn-primary" type="submit">Simpan</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="panel">
                @if($filters)
                    <x-empty-state title="Tidak ada hasil" copy="Tidak ada permohonan publik yang sesuai filter. Ubah kata kunci atau status." />
                @else
                    <x-empty-state title="Belum ada permohonan publik" copy="Permohonan dari formulir layanan landing page akan tampil di sini untuk ditindaklanjuti." />
                @endif
            </div>
        @endforelse
    </div>

    <div class="mt-5">{{ $inquiries->links() }}</div>
</x-layouts.app>
