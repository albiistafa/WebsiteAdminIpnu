<x-layouts.guest title="Verifikasi dua langkah">
    <h1 class="text-3xl font-bold tracking-tight">Verifikasi dua langkah</h1>
    <p class="mt-2 text-sm leading-6 text-muted">Masukkan kode enam digit dari aplikasi autentikator. Jika perangkat tidak tersedia, gunakan satu kode pemulihan.</p>
    <form method="POST" action="{{ route('two-factor.login') }}" class="mt-7 space-y-5">@csrf
        <x-form-field name="code" label="Kode autentikator"><input aria-describedby="code-feedback" aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}" class="field" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" autofocus></x-form-field>
        <x-form-field name="recovery_code" label="Kode pemulihan"><input aria-describedby="recovery_code-feedback" aria-invalid="{{ $errors->has('recovery_code') ? 'true' : 'false' }}" class="field" id="recovery_code" name="recovery_code" autocomplete="one-time-code"></x-form-field>
        <button class="btn btn-primary w-full">Verifikasi akun</button>
    </form>
</x-layouts.guest>
