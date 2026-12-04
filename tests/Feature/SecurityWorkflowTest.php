<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\OrganizationPeriod;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToWriteFile;
use Tests\TestCase;

class SecurityWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_added_and_root_redirects(): void
    {
        $this->get('/')->assertRedirect('/login')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy');
    }

    public function test_organization_admin_cannot_access_another_organization(): void
    {
        [$user, $own] = $this->userWithAccess('ORG_ADMIN', 'IPNU');
        $other = Organization::create(['body' => 'IPNU', 'level' => 'PAC', 'name' => 'PAC Lain', 'status' => 'active']);

        $this->actingAs($user)->get(route('organizations.edit', $own))->assertOk();
        $this->actingAs($user)->get(route('organizations.edit', $other))->assertForbidden()->assertHeader('Content-Security-Policy');
        $this->assertDatabaseHas('security_events', ['user_id' => $user->id, 'event_type' => 'authorization_denied']);
    }

    public function test_bph_cannot_approve_an_account_from_another_body(): void
    {
        [$reviewer] = $this->userWithAccess('PC_BPH', 'IPNU');
        $reviewer->forceFill(['two_factor_confirmed_at' => now()])->save();
        [$applicant] = $this->userWithAccess('MEMBER', 'IPPNU', false);

        $this->actingAs($reviewer)->withSession(['auth.password_confirmed_at' => now()->timestamp])->patch(route('approvals.accounts.update', $applicant), [
            'decision' => 'active', 'role' => 'MEMBER',
        ])->assertForbidden();
    }

    public function test_expired_idle_session_is_invalidated(): void
    {
        [$user] = $this->userWithAccess('MEMBER', 'IPNU');

        $this->actingAs($user)->withSession([
            'auth_started_at' => now()->subHours(2)->timestamp,
            'last_seen_at' => now()->subMinutes(61)->timestamp,
        ])->get(route('dashboard'))->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_audit_data_redacts_authentication_secrets(): void
    {
        [$user] = $this->userWithAccess('MEMBER', 'IPNU');
        $user->update(['password' => 'a-new-secure-passphrase']);
        $log = AuditLog::where('entity_type', User::class)->latest('created_at')->firstOrFail();

        $this->assertArrayNotHasKey('password', $log->after_data ?? []);
        $this->assertArrayNotHasKey('remember_token', $log->after_data ?? []);
    }

    public function test_member_search_does_not_leak_results_from_another_organization(): void
    {
        [$user, $own] = $this->userWithAccess('ORG_ADMIN', 'IPNU');
        $other = Organization::create(['body' => 'IPNU', 'level' => 'PAC', 'name' => 'PAC Rahasia', 'status' => 'active']);
        $person = Person::create(['full_name' => 'Nama Tidak Boleh Bocor']);
        Membership::create(['person_id' => $person->id, 'organization_id' => $other->id, 'body' => 'IPNU', 'member_number' => 'RAHASIA-1', 'status' => 'active']);

        $this->actingAs($user)->get(route('members.index', ['search' => 'RAHASIA-1']))
            ->assertOk()->assertDontSee('Nama Tidak Boleh Bocor');
    }

    public function test_member_role_cannot_open_mutating_forms(): void
    {
        [$user] = $this->userWithAccess('MEMBER', 'IPNU');

        $this->actingAs($user)->get(route('members.create'))->assertForbidden();
        $this->actingAs($user)->get(route('documents.create'))->assertForbidden();
    }

    public function test_quarantined_document_cannot_be_downloaded(): void
    {
        [$user, $organization] = $this->userWithAccess('ORG_ADMIN', 'IPNU');
        $document = Document::create([
            'organization_id' => $organization->id, 'uploaded_by' => $user->id, 'category' => 'other',
            'title' => 'Dokumen uji', 'access_level' => 'organization', 'original_filename' => 'uji.pdf',
            'storage_path' => 'uji.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 10,
            'sha256' => str_repeat('a', 64), 'scan_status' => 'quarantined',
        ]);

        $this->actingAs($user)->get(route('documents.download', $document))->assertStatus(423);
    }

    public function test_email_change_requires_current_password(): void
    {
        [$user] = $this->userWithAccess('MEMBER', 'IPNU');

        $this->actingAs($user)->put(route('user-profile-information.update'), [
            'full_name' => $user->person->full_name, 'email' => 'baru@example.test',
        ])->assertSessionHasErrors('current_password');
        $this->assertSame($user->email, $user->fresh()->email);
    }

    public function test_management_assignment_rejects_person_from_another_organization(): void
    {
        [$user, $organization] = $this->userWithAccess('ORG_ADMIN', 'IPNU');
        $period = OrganizationPeriod::create(['organization_id' => $organization->id, 'name' => '2026–2028', 'starts_at' => '2026-01-01', 'ends_at' => '2028-12-31']);
        $outsider = Person::create(['full_name' => 'Orang Organisasi Lain']);

        $this->actingAs($user)->post(route('periods.management.store', $period), [
            'person_id' => $outsider->id, 'position' => 'Ketua', 'status' => 'active',
        ])->assertSessionHasErrors(['person_id' => 'Pilih anggota dari organisasi ini atau turunannya.']);
        $this->assertDatabaseCount('management_assignments', 0);
    }

    public function test_document_upload_rejects_double_extension_and_quarantines_valid_pdf(): void
    {
        Storage::fake('quarantine');
        Queue::fake();
        [$user, $organization] = $this->userWithAccess('ORG_ADMIN', 'IPNU');
        $fields = ['organization_id' => $organization->id, 'category' => 'other', 'title' => 'Dokumen uji', 'access_level' => 'organization'];
        $pdf = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n";

        $this->actingAs($user)->post(route('documents.store'), [...$fields, 'file' => UploadedFile::fake()->createWithContent('arsip.php.pdf', $pdf)])
            ->assertSessionHasErrors('file');
        $this->actingAs($user)->post(route('documents.store'), [...$fields, 'file' => UploadedFile::fake()->createWithContent('arsip.pdf', $pdf)])
            ->assertRedirect(route('documents.index'));

        $this->assertDatabaseHas('documents', ['title' => 'Dokumen uji', 'scan_status' => 'quarantined']);
        Storage::disk('quarantine')->assertExists(Document::firstOrFail()->storage_path);
    }

    public function test_document_upload_storage_failure_returns_a_readable_error(): void
    {
        [$user, $organization] = $this->userWithAccess('ORG_ADMIN', 'IPNU');
        Storage::partialMock()->shouldReceive('disk')->with('quarantine')->andThrow(UnableToWriteFile::atLocation('uji.pdf'));

        $response = $this->actingAs($user)->from(route('documents.create'))->post(route('documents.store'), [
            'organization_id' => $organization->id,
            'category' => 'other',
            'title' => 'Dokumen gagal',
            'access_level' => 'organization',
            'file' => UploadedFile::fake()->createWithContent('arsip.pdf', "%PDF-1.4\n%%EOF\n"),
        ]);

        $response->assertRedirect(route('documents.create'))->assertSessionHasErrors('file');
        $this->assertDatabaseMissing('documents', ['title' => 'Dokumen gagal']);
    }

    public function test_user_can_revoke_only_their_own_other_session(): void
    {
        [$user] = $this->userWithAccess('MEMBER', 'IPNU');
        [$other] = $this->userWithAccess('MEMBER', 'IPPNU');
        foreach ([['own-other-session', $user->id], ['someone-elses-session', $other->id]] as [$id, $userId]) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $userId, 'ip_address' => '127.0.0.1', 'user_agent' => 'Test', 'payload' => '', 'last_activity' => now()->timestamp]);
        }

        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->delete(route('profile.sessions.destroy', 'own-other-session'))->assertRedirect();
        $this->assertDatabaseMissing('sessions', ['id' => 'own-other-session']);

        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->delete(route('profile.sessions.destroy', 'someone-elses-session'))->assertRedirect();
        $this->assertDatabaseHas('sessions', ['id' => 'someone-elses-session', 'user_id' => $other->id]);
    }

    private function userWithAccess(string $role, string $body, bool $active = true): array
    {
        $organization = Organization::create([
            'body' => $body, 'level' => 'PC', 'name' => "PC {$body} Kota Malang ".fake()->unique()->word(), 'status' => 'active',
        ]);
        $user = User::factory()->create(['status' => $active ? 'active' : 'pending']);
        $user->organizationAccess()->create([
            'organization_id' => $organization->id, 'role' => $role, 'is_active' => $active,
        ]);

        return [$user, $organization];
    }
}
