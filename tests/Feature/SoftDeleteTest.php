<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Letter;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\OrganizationPeriod;
use App\Models\Person;
use App\Models\TrainingEvent;
use App\Models\TrainingType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SoftDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_superadmin_can_soft_delete_six_resources_with_confirmation_and_audit(): void
    {
        $organization = Organization::create(['body' => 'IPNU', 'level' => 'PAC', 'name' => 'PAC Audit', 'status' => 'active']);
        $superadmin = $this->account('SUPERADMIN', $organization);
        $admin = $this->account('ORG_ADMIN', $organization);
        $bph = $this->account('PC_BPH', $organization);
        $member = $this->account('MEMBER', $organization);
        $person = Person::create(['full_name' => 'Anggota Audit']);
        $membership = Membership::create(['person_id' => $person->id, 'organization_id' => $organization->id, 'body' => 'IPNU', 'member_number' => 'AUDIT-001', 'status' => 'active']);
        $period = OrganizationPeriod::create(['organization_id' => $organization->id, 'name' => 'Periode Audit', 'starts_at' => '2026-01-01', 'ends_at' => '2028-01-01']);
        $type = TrainingType::create(['body' => 'IPNU', 'code' => 'AUDIT', 'name' => 'Pelatihan Audit', 'minimum_organizer_level' => 'PAC', 'is_active' => true]);
        $training = TrainingEvent::create(['organization_id' => $organization->id, 'training_type_id' => $type->id, 'name' => 'Kaderisasi Audit', 'starts_at' => '2026-02-01', 'ends_at' => '2026-02-02', 'location' => 'Malang']);
        $letter = Letter::create(['organization_id' => $organization->id, 'body' => 'IPNU', 'direction' => 'incoming', 'letter_type' => 'Undangan', 'letter_number' => 'AUDIT/001', 'subject' => 'Surat Audit', 'letter_date' => '2026-01-01', 'sender_name' => 'A', 'recipient_name' => 'B', 'status' => 'draft']);
        $document = Document::create(['organization_id' => $organization->id, 'uploaded_by' => $admin->id, 'category' => 'other', 'title' => 'Dokumen Audit', 'access_level' => 'organization', 'original_filename' => 'audit.pdf', 'storage_path' => 'audit.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 4, 'sha256' => hash('sha256', 'test'), 'scan_status' => 'clean']);

        $cases = [
            ['documents', $document, 'Dokumen Audit', 'documents.index', null],
            ['letters', $letter, 'AUDIT/001', 'letters.index', 'letters.edit'],
            ['trainings', $training, 'Kaderisasi Audit', 'trainings.index', 'trainings.edit'],
            ['periods', $period, 'Periode Audit', 'periods.index', 'periods.edit'],
            ['members', $membership, 'Anggota Audit', 'members.index', 'members.edit'],
            ['organizations', $organization, 'PAC Audit', 'organizations.index', 'organizations.edit'],
        ];

        foreach ($cases as [$resource, $model, $label, $index, $edit]) {
            $destroy = route($resource.'.destroy', $model);

            foreach ([$admin, $bph, $member] as $other) {
                $this->actingAs($other)->withSession(['auth.password_confirmed_at' => now()->timestamp])
                    ->delete($destroy, ['confirmation' => $label])->assertForbidden();
            }

            if ($edit) {
                $this->actingAs($superadmin)->get(route($edit, $model))->assertOk()->assertSee('Hapus data');
                $this->actingAs($admin)->get(route($edit, $model))->assertOk()->assertDontSee('Hapus data');
                $this->actingAs($bph)->get(route($edit, $model))->assertOk()->assertDontSee('Hapus data');
            } else {
                $this->actingAs($superadmin)->get(route($index))->assertOk()->assertSee('Hapus data');
                $this->actingAs($admin)->get(route($index))->assertOk()->assertDontSee('Hapus data');
            }

            $this->actingAs($superadmin)->withSession(['auth.password_confirmed_at' => 0])->delete($destroy, ['confirmation' => $label])
                ->assertRedirect(route('password.confirm'));
            $this->actingAs($superadmin)->withSession(['auth.password_confirmed_at' => now()->timestamp])
                ->delete($destroy, ['confirmation' => 'Salah'])->assertSessionHasErrors('confirmation');
            $this->assertNull($model->fresh()->deleted_at);

            $this->actingAs($superadmin)->withSession(['auth.password_confirmed_at' => now()->timestamp])
                ->delete($destroy, ['confirmation' => $label])->assertRedirect(route($index));
            $this->assertNull($model::find($model->id));
            $this->assertNotNull($model::withTrashed()->findOrFail($model->id)->deleted_at);
            $this->actingAs($superadmin)->get(route($index))->assertOk()->assertDontSee($label);
            $this->assertDatabaseHas('audit_logs', [
                'user_id' => $superadmin->id,
                'action' => 'deleted',
                'entity_type' => $model::class,
                'entity_id' => $model->id,
            ]);
        }
    }

    private function account(string $role, Organization $organization): User
    {
        $user = User::factory()->create(['status' => 'active']);
        if (in_array($role, ['SUPERADMIN', 'PC_BPH'], true)) {
            $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        }
        $user->organizationAccess()->create(['organization_id' => $organization->id, 'role' => $role, 'is_active' => true]);

        return $user;
    }
}
