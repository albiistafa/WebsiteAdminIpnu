<x-layouts.app title="Keamanan akun">
    <div class="page-head"><div><h1 class="page-title">Keamanan akun</h1><p class="page-copy">Gunakan kata sandi yang unik dan aktifkan verifikasi dua langkah.</p></div>@if($user->status==='active')<a class="btn btn-secondary" href="{{ route('profile.edit') }}">Kembali ke profil</a>@endif</div>
    <div class="grid max-w-4xl gap-5 lg:grid-cols-2">
        <section class="panel p-5 sm:p-7">
            <h2 class="text-lg font-bold">Ubah kata sandi</h2>
            <form class="mt-5 space-y-4" method="POST" action="{{ route('user-password.update') }}">@csrf @method('PUT')
                <x-form-field name="current_password" label="Kata sandi saat ini"><input aria-describedby="current_password-feedback" aria-invalid="{{ $errors->has('current_password') ? 'true' : 'false' }}" class="field" id="current_password" name="current_password" type="password" autocomplete="current-password" required></x-form-field>
                <x-form-field name="password" label="Kata sandi baru" hint="Gunakan 12 sampai 128 karakter."><input aria-describedby="password-feedback" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" class="field" id="password" name="password" type="password" minlength="12" maxlength="128" autocomplete="new-password" required></x-form-field>
                <x-form-field name="password_confirmation" label="Ulangi kata sandi"><input aria-describedby="password_confirmation-feedback" aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}" class="field" id="password_confirmation" name="password_confirmation" type="password" minlength="12" maxlength="128" autocomplete="new-password" required></x-form-field>
                <button class="btn btn-primary">Simpan kata sandi baru</button>
            </form>
        </section>
        <section class="panel p-5 sm:p-7">
            <h2 class="text-lg font-bold">Verifikasi dua langkah</h2>
            @if(!$user->two_factor_secret)
                <p class="mt-2 text-sm leading-6 text-muted">Gunakan kode dari aplikasi autentikator untuk melindungi akun saat kata sandi diketahui orang lain.</p>
                <form class="mt-5" method="POST" action="{{ route('two-factor.enable') }}">@csrf<button class="btn btn-primary">Aktifkan verifikasi dua langkah</button></form>
            @elseif(!$user->two_factor_confirmed_at)
                <p class="mt-2 text-sm leading-6 text-muted">Pindai kode QR, lalu masukkan kode enam digit dari aplikasi autentikator.</p>
                <div class="my-5 max-w-52 overflow-hidden rounded border bg-white p-3">{{-- SVG dihasilkan Fortify dari rahasia akun, bukan input pengguna. --}}{!! $user->twoFactorQrCodeSvg() !!}</div>
                <form method="POST" action="{{ route('two-factor.confirm') }}" class="space-y-4">@csrf<x-form-field name="code" label="Kode autentikator"><input aria-describedby="code-feedback" aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}" class="field" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" required></x-form-field><button class="btn btn-primary">Selesaikan aktivasi</button></form>
            @else
                <p class="mt-2 text-sm leading-6 text-muted">Verifikasi dua langkah aktif. Simpan kode pemulihan di tempat yang aman.</p>
                @if(in_array(session('status'), ['two-factor-authentication-confirmed','recovery-codes-generated'], true))<div class="mt-5 rounded-xl bg-[#f4f4f0] p-4 font-mono text-sm" role="status">@foreach(json_decode(decrypt($user->two_factor_recovery_codes), true) as $code)<p>{{ $code }}</p>@endforeach</div>@endif
                <div class="mt-5 flex flex-wrap gap-3"><form method="POST" action="{{ route('two-factor.recovery-codes') }}">@csrf<button class="btn btn-secondary">Buat kode pemulihan baru</button></form><form method="POST" action="{{ route('two-factor.disable') }}">@csrf @method('DELETE')<button class="btn btn-danger">Nonaktifkan verifikasi dua langkah</button></form></div>
            @endif
        </section>
        <section class="panel p-5 sm:p-7 lg:col-span-2">
            <h2 class="text-lg font-bold">Sesi perangkat</h2><p class="mt-2 text-sm text-muted">Cabut sesi yang tidak Anda kenali. Gunakan tombol Keluar untuk menutup sesi pada perangkat ini.</p>
            <div class="mt-4 divide-y">@forelse($sessions as $session)<div class="flex flex-col gap-3 py-3 sm:flex-row sm:items-center sm:justify-between"><div><p class="text-sm font-semibold">{{ $session->id === $currentSessionId ? 'Perangkat ini' : ($session->ip_address ?? 'Alamat tidak tersedia') }}</p><p class="mt-1 max-w-2xl break-words text-xs text-muted">{{ $session->user_agent ?? 'Peramban tidak diketahui' }} · {{ \Carbon\Carbon::createFromTimestamp($session->last_activity)->diffForHumans() }}</p></div>@if($session->id !== $currentSessionId)<form method="POST" action="{{ route('profile.sessions.destroy',$session->id) }}">@csrf @method('DELETE')<button class="btn btn-danger">Cabut sesi ini</button></form>@endif</div>@empty<p class="py-4 text-sm text-muted">Belum ada sesi perangkat lain yang tercatat.</p>@endforelse</div>
        </section>
    </div>
</x-layouts.app>
