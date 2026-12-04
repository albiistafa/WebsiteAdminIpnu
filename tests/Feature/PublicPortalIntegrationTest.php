<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\Person;
use App\Models\PublicInquiry;
use App\Models\TrainingEvent;
use App\Models\TrainingType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPortalIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_overview_returns_only_approved_non_pii_data(): void
    {
        $pc = Organization::create(['body' => 'IPNU', 'level' => 'PC', 'name' => 'PC IPNU Kota Malang', 'status' => 'active']);
        $pac = Organization::create(['parent_id' => $pc->id, 'body' => 'IPNU', 'level' => 'PAC', 'name' => 'PAC IPNU Lowokwaru', 'address' => 'Kecamatan Lowokwaru, Kota Malang', 'status' => 'active']);
        Organization::create(['parent_id' => $pac->id, 'body' => 'IPNU', 'level' => 'PR', 'name' => 'PR IPNU Dinoyo', 'status' => 'active']);

        $type = TrainingType::create(['body' => 'IPNU', 'code' => 'MAKESTA', 'name' => 'Masa Kesetiaan Anggota', 'minimum_organizer_level' => 'PR', 'is_active' => true]);

        TrainingEvent::create([
            'organization_id' => $pac->id,
            'training_type_id' => $type->id,
            'name' => 'MAKESTA Resmi Lowokwaru',
            'starts_at' => '2026-12-20',
            'ends_at' => '2026-12-21',
            'location' => 'Lowokwaru, Kota Malang',
            'approval_status' => 'approved',
        ]);

        TrainingEvent::create([
            'organization_id' => $pac->id,
            'training_type_id' => $type->id,
            'name' => 'Kegiatan Draft Rahasia',
            'starts_at' => '2026-12-25',
            'ends_at' => '2026-12-26',
            'location' => 'Internal',
            'approval_status' => 'draft',
        ]);

        $response = $this->getJson('/api/public/overview');

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('summary.pc_count', 1)
            ->assertJsonPath('summary.pac_count', 1)
            ->assertJsonPath('summary.pr_count', 1)
            ->assertJsonPath('summary.approved_training_count', 1);

        $response->assertSee('MAKESTA Resmi Lowokwaru');
        $response->assertDontSee('Kegiatan Draft Rahasia');
    }

    public function test_public_inquiry_endpoint_validates_enforces_api_key_and_persists_with_audit_log(): void
    {
        $pc = Organization::create(['body' => 'IPNU', 'level' => 'PC', 'name' => 'PC IPNU Kota Malang', 'status' => 'active']);
        $pac = Organization::create(['parent_id' => $pc->id, 'body' => 'IPNU', 'level' => 'PAC', 'name' => 'PAC IPNU Lowokwaru', 'address' => 'Kecamatan Lowokwaru', 'status' => 'active']);

        config()->set('services.public_portal.api_key', 'secret-test-key');

        $payload = [
            'service_type' => 'makesta',
            'body' => 'IPNU',
            'full_name' => 'Budi Santoso',
            'institution' => 'MAN 2 Kota Malang',
            'pac_name' => 'PAC Lowokwaru',
            'whatsapp' => '081234567890',
            'notes' => 'Ingin mengikuti MAKESTA terdekat.',
        ];

        $this->postJson('/api/public/inquiries', $payload)->assertUnauthorized();

        $this->withHeader('X-Public-Api-Key', 'secret-test-key')
            ->postJson('/api/public/inquiries', array_merge($payload, ['whatsapp' => '1234']))
            ->assertUnprocessable();

        $created = $this->withHeader('X-Public-Api-Key', 'secret-test-key')
            ->postJson('/api/public/inquiries', $payload);

        $created->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status', 'new')
            ->assertJsonPath('organization_name', 'PAC IPNU Lowokwaru');

        $inquiry = PublicInquiry::firstOrFail();
        $this->assertSame($pac->id, $inquiry->organization_id);
        $this->assertSame($created->json('reference_code'), $inquiry->reference_code);

        $this->assertTrue(
            AuditLog::where('action', 'public_inquiry_created')
                ->where('entity_id', $inquiry->id)
                ->exists()
        );
    }

    public function test_admin_inquiries_inbox_respects_organization_scope(): void
    {
        $pcIpnu = Organization::create(['body' => 'IPNU', 'level' => 'PC', 'name' => 'PC IPNU Kota Malang', 'status' => 'active']);
        $pcIppnu = Organization::create(['body' => 'IPPNU', 'level' => 'PC', 'name' => 'PC IPPNU Kota Malang', 'status' => 'active']);
        $pacIpnu = Organization::create(['parent_id' => $pcIpnu->id, 'body' => 'IPNU', 'level' => 'PAC', 'name' => 'PAC IPNU Klojen', 'status' => 'active']);
        $pacIppnu = Organization::create(['parent_id' => $pcIppnu->id, 'body' => 'IPPNU', 'level' => 'PAC', 'name' => 'PAC IPPNU Klojen', 'status' => 'active']);

        $ipnuInquiry = PublicInquiry::create([
            'reference_code' => 'PUB-20261204-AAAAAA',
            'organization_id' => $pacIpnu->id,
            'service_type' => 'makesta',
            'body' => 'IPNU',
            'full_name' => 'Pemohon IPNU',
            'institution' => 'SMAN 1 Malang',
            'pac_name' => 'PAC Klojen',
            'whatsapp' => '081234567891',
            'status' => 'new',
        ]);

        $ippnuInquiry = PublicInquiry::create([
            'reference_code' => 'PUB-20261204-BBBBBB',
            'organization_id' => $pacIppnu->id,
            'service_type' => 'makesta',
            'body' => 'IPPNU',
            'full_name' => 'Pemohon IPPNU',
            'institution' => 'MAN 1 Malang',
            'pac_name' => 'PAC Klojen',
            'whatsapp' => '081234567892',
            'status' => 'new',
        ]);

        $person = Person::create(['full_name' => 'Admin PAC IPNU', 'personal_email' => 'admin.klojen@example.test']);
        $orgAdmin = User::create([
            'person_id' => $person->id,
            'email' => 'admin.klojen@example.test',
            'password' => 'SecretPassword!234',
            'status' => 'active',
        ]);
        $orgAdmin->forceFill(['email_verified_at' => now()])->save();
        $orgAdmin->organizationAccess()->create([
            'organization_id' => $pacIpnu->id,
            'role' => 'ORG_ADMIN',
            'is_active' => true,
        ]);

        $this->actingAs($orgAdmin)
            ->get(route('inquiries.index'))
            ->assertOk()
            ->assertSee('Pemohon IPNU')
            ->assertDontSee('Pemohon IPPNU');

        $this->actingAs($orgAdmin)
            ->patch(route('inquiries.update', $ipnuInquiry), ['status' => 'in_progress', 'review_note' => 'Sudah dihubungi via WA'])
            ->assertRedirect();

        $this->assertSame('in_progress', $ipnuInquiry->fresh()->status);

        $this->actingAs($orgAdmin)
            ->patch(route('inquiries.update', $ippnuInquiry), ['status' => 'completed'])
            ->assertForbidden();
    }
}
