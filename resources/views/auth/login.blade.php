<x-layouts.guest title="Masuk"><h1 class="text-3xl font-bold tracking-tight">Masuk</h1><p class="mt-2 text-sm leading-6 text-muted">Gunakan akun yang telah diverifikasi dan disetujui pengurus.</p>
@if($errors->any())<div role="alert" class="mt-5 rounded-xl border border-danger bg-danger-soft p-3 text-sm text-danger">Email atau kata sandi tidak sesuai.</div>@endif
<form method="POST" action="{{ route('login') }}" class="mt-7 space-y-5">@csrf
<x-form-field name="email" label="Email"><input aria-describedby="email-feedback" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" class="field" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus></x-form-field>
<x-form-field name="password" label="Kata sandi"><input aria-describedby="password-feedback" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" class="field" id="password" name="password" type="password" autocomplete="current-password" required></x-form-field>
<label class="flex min-h-11 items-center gap-3 text-sm"><input type="checkbox" name="remember" class="size-5 rounded border-line"> Ingat perangkat ini</label>
<button class="btn btn-primary w-full" type="submit">Masuk</button></form>
<div class="mt-6 flex flex-wrap justify-between gap-3 text-sm"><a class="text-link" href="{{ route('password.request') }}">Lupa kata sandi?</a><a class="text-link" href="{{ route('register') }}">Daftar akun</a></div></x-layouts.guest>
