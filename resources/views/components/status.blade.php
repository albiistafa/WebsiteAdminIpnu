@props(['value'])
@php
    $class = match($value) {
        'active', 'approved', 'clean', 'final', 'sent', 'completed', 'passed', 'present' => 'badge-green',
        'pending', 'submitted', 'scanning', 'quarantined', 'draft', 'registered', 'open', 'new' => 'badge-amber',
        'rejected', 'returned', 'scan_error', 'cancelled', 'failed', 'absent', 'inactive' => 'badge-red',
        default => 'badge-blue',
    };
    $label = match($value) {
        'active' => 'Aktif', 'inactive' => 'Tidak aktif', 'alumni' => 'Alumni',
        'approved' => 'Disetujui', 'pending' => 'Menunggu', 'submitted' => 'Diajukan',
        'returned' => 'Dikembalikan', 'rejected' => 'Ditolak', 'draft' => 'Draf',
        'final' => 'Final', 'sent' => 'Terkirim', 'cancelled' => 'Dibatalkan', 'clean' => 'Aman',
        'quarantined' => 'Menunggu pemeriksaan', 'scanning' => 'Sedang diperiksa', 'scan_error' => 'Pemeriksaan gagal',
        'registered' => 'Terdaftar', 'present' => 'Hadir', 'absent' => 'Tidak hadir',
        'passed' => 'Lulus', 'failed' => 'Tidak lulus', 'open' => 'Terbuka',
        'new' => 'Baru', 'archived' => 'Diarsipkan',
        'in_progress' => 'Dikerjakan', 'completed' => 'Selesai',
        default => str($value)->replace('_', ' ')->title(),
    };
@endphp
<span class="badge {{ $class }}">{{ $label }}</span>
