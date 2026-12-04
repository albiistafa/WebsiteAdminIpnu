<?php

use App\Models\Organization;
use App\Models\Person;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

use function Laravel\Prompts\password;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:create-superadmin {email}', function (string $email) {
    $secret = password('Password minimal 12 karakter', required: true);
    if (mb_strlen($secret) < 12) {
        $this->error('Password minimal 12 karakter.');

        return 1;
    }

    DB::transaction(function () use ($email, $secret) {
        $person = Person::firstOrCreate(['personal_email' => $email], ['full_name' => 'Superadmin']);
        $user = User::updateOrCreate(['email' => $email], [
            'person_id' => $person->id, 'password' => Hash::make($secret), 'status' => 'active',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $organization = Organization::where('level', 'PC')->firstOrFail();
        $user->organizationAccess()->updateOrCreate(
            ['organization_id' => $organization->id, 'role' => 'SUPERADMIN', 'period_id' => null],
            ['is_active' => true, 'approved_at' => now()]
        );
        SecurityEvent::create(['user_id' => $user->id, 'event_type' => 'superadmin_access_changed', 'severity' => 'high', 'context' => [], 'created_at' => now()]);
    });
    $this->info('Superadmin berhasil dibuat. Aktifkan MFA saat login pertama.');
})->purpose('Membuat atau memperbarui akun superadmin');
