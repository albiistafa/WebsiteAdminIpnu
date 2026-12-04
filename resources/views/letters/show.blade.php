<x-layouts.app title="Baca surat">
    <div class="page-head"><div><h1 class="page-title">{{ $letter->subject }}</h1><p class="page-copy">{{ $letter->letter_number }} · {{ $letter->letter_date->format('d/m/Y') }}</p></div><a class="btn btn-secondary" href="{{ route('letters.index') }}">Kembali</a></div>
    <article class="panel max-w-3xl p-5 sm:p-7">
        <dl class="grid gap-4 border-b pb-5 sm:grid-cols-2">
            <div><dt class="text-sm text-muted">Dari organisasi</dt><dd class="font-semibold">{{ $letter->organization->name }}</dd></div>
            <div><dt class="text-sm text-muted">Ke organisasi</dt><dd class="font-semibold">{{ $letter->recipientOrganization?->name ?? 'Di luar sistem' }}</dd></div>
            <div><dt class="text-sm text-muted">Pengirim</dt><dd>{{ $letter->sender_name }}</dd></div>
            <div><dt class="text-sm text-muted">Penerima / perhatian</dt><dd>{{ $letter->recipient_name }}</dd></div>
            <div><dt class="text-sm text-muted">Status</dt><dd>{{ $letter->sent_at ? 'Terkirim pada '.$letter->sent_at->format('d/m/Y H:i') : match($letter->status) {'draft' => 'Draf', 'final' => 'Final', default => 'Dibatalkan'} }}</dd></div>
        </dl>
        <h2 class="mt-6 font-semibold">File surat</h2>
        @if($letter->finalDocument)
            <p class="mt-2 break-words">{{ $letter->finalDocument->original_filename }}</p>
            <p class="mt-1 text-sm text-muted">{{ match($letter->finalDocument->scan_status) {'clean' => 'File sudah diperiksa dan siap diunduh.', 'quarantined', 'scanning' => 'File sedang diperiksa. Tunggu sampai selesai sebelum mengirim.', 'rejected' => 'File ditolak karena tidak aman. Unggah file PDF lain.', default => 'Pemeriksaan file gagal. Unggah ulang file atau hubungi superadmin.'} }}</p>
            @if($letter->finalDocument->scan_status === 'clean')<a class="action-link mt-3" href="{{ route('letters.file', $letter) }}">Unduh file surat</a>@endif
        @else
            <p class="mt-2 text-sm text-muted">Belum ada file surat. Edit surat untuk mengunggah PDF.</p>
        @endif
        @if(auth()->user()->canManageOrganization($letter->organization) && !$letter->sent_at)
            <div class="mt-7 flex flex-wrap gap-3 border-t pt-5">
                <a class="btn btn-secondary" href="{{ route('letters.edit', $letter) }}">Edit surat</a>
                @if($letter->status === 'final' && $letter->direction === 'outgoing' && $letter->recipient_organization_id && $letter->finalDocument?->scan_status === 'clean')
                    <form method="POST" action="{{ route('letters.send', $letter) }}">@csrf<button class="btn btn-primary" type="submit">Kirim ke {{ $letter->recipientOrganization->name }}</button></form>
                @endif
            </div>
            @if($letter->recipient_organization_id && ($letter->status !== 'final' || $letter->finalDocument?->scan_status !== 'clean'))<p class="hint mt-3">Untuk mengirim, ubah status menjadi Final dan tunggu sampai file PDF selesai diperiksa.</p>@endif
        @endif
    </article>
</x-layouts.app>
