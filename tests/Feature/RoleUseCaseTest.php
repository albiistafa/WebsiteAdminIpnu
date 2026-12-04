<?php

namespace Tests\Feature;

use App\Models\Disposition;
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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoleUseCaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_role_gets_the_expected_pages_and_actions(): void
    {
        $ipnu = $this->organization('IPNU', 'PAC', 'PAC IPNU Klojen');
        $ippnu = $this->organization('IPPNU', 'PAC', 'PAC IPPNU Klojen');
        $superadmin = $this->userWithAccess('SUPERADMIN', $ipnu);
        $bph = $this->userWithAccess('PC_BPH', $ipnu);
        $admin = $this->userWithAccess('ORG_ADMIN', $ipnu);
        $member = $this->userWithAccess('MEMBER', $ipnu);

        foreach ([$superadmin, $bph, $admin, $member] as $user) {
            foreach (['dashboard', 'organizations.index', 'members.index', 'periods.index', 'trainings.index', 'letters.index', 'documents.index', 'profile.edit', 'profile.security'] as $route) {
                $response = $this->actingAs($user)->get(route($route))->assertOk();
                if (str_ends_with($route, '.index')) {
                    $response->assertSee('class="table-page"', false);
                }
            }
        }

        $this->actingAs($superadmin)->get(route('organizations.create'))->assertOk();
        $this->actingAs($superadmin)->get(route('organizations.edit', $ippnu))->assertOk();

        $this->actingAs($bph)->get(route('organizations.create'))->assertForbidden();
        $this->actingAs($bph)->get(route('organizations.edit', $ipnu))->assertOk();
        $this->actingAs($bph)->get(route('organizations.edit', $ippnu))->assertForbidden();
        $this->actingAs($bph)->get(route('approvals.accounts'))->assertOk();

        $this->actingAs($admin)->get(route('organizations.create'))->assertForbidden();
        $this->actingAs($admin)->get(route('organizations.edit', $ipnu))->assertOk();
        $this->actingAs($admin)->get(route('organizations.edit', $ippnu))->assertForbidden();
        foreach (['members.create', 'periods.create', 'trainings.create', 'letters.create', 'documents.create'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }

        $this->actingAs($member)->get(route('approvals.accounts'))->assertForbidden();
        foreach (['organizations.create', 'members.create', 'periods.create', 'trainings.create', 'letters.create', 'documents.create'] as $route) {
            $this->actingAs($member)->get(route($route))->assertForbidden();
        }
        $this->actingAs($member)->get(route('periods.index'))->assertDontSee('Tambah periode');
        $this->actingAs($member)->get(route('trainings.index'))->assertDontSee('Tambah kegiatan');
        $this->actingAs($member)->get(route('letters.index'))->assertDontSee(route('letters.create'));
        $this->actingAs($member)->get(route('documents.index'))->assertDontSee(route('documents.create'));
    }

    public function test_dashboard_counts_only_organizations_the_user_can_access(): void
    {
        $pac = $this->organization('IPNU', 'PAC', 'PAC IPNU Klojen');
        $this->organization('IPPNU', 'PAC', 'PAC IPPNU Klojen');
        $this->organization('IPNU', 'PR', 'PR IPNU Klojen');
        $member = $this->userWithAccess('MEMBER', $pac);
        $superadmin = $this->userWithAccess('SUPERADMIN', $pac);

        $this->actingAs($member)->get(route('dashboard'))->assertOk()
            ->assertSee('Lihat 1 organisasi PAC')
            ->assertSee('Lihat 0 organisasi PR')
            ->assertSee('Lihat 0 organisasi PK');
        $this->actingAs($superadmin)->get(route('dashboard'))->assertOk()
            ->assertSee('Lihat 2 organisasi PAC')
            ->assertSee('Lihat 1 organisasi PR')
            ->assertSee('Lihat 0 organisasi PK');
    }

    public function test_training_submission_requires_scanned_proposal_pdf(): void
    {
        Storage::fake('quarantine');
        Storage::fake('private');
        Queue::fake();
        $organization = $this->organization('IPNU', 'PAC', 'PAC IPNU Uji');
        $admin = $this->userWithAccess('ORG_ADMIN', $organization);
        $reviewer = $this->userWithAccess('PC_BPH', $organization);
        $type = TrainingType::create(['body' => 'IPNU', 'code' => 'LAKMUD', 'name' => 'Latihan Kader Muda', 'minimum_organizer_level' => 'PAC', 'is_active' => true]);
        $training = TrainingEvent::create(['organization_id' => $organization->id, 'training_type_id' => $type->id, 'name' => 'Kegiatan PDF', 'starts_at' => '2026-10-01', 'ends_at' => '2026-10-01', 'location' => 'Uji']);

        $this->actingAs($admin)->post(route('trainings.submit', $training))->assertSessionHasErrors('file');
        $this->assertSame('draft', $training->fresh()->approval_status);
        $this->actingAs($admin)->post(route('trainings.submit', $training), [
            'file' => UploadedFile::fake()->createWithContent('pengajuan.pdf', "%PDF-1.4\n%%EOF\n"),
        ])->assertRedirect();
        $this->assertSame('submitted', $training->fresh()->approval_status);
        $document = $training->proposalDocuments()->firstOrFail();
        $this->assertSame('quarantined', $document->scan_status);
        $this->actingAs($reviewer)->get(route('trainings.edit', $training))->assertOk()->assertSee('PDF pengajuan terakhir');
        $this->actingAs($reviewer)->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->post(route('trainings.review', $training), ['decision' => 'approved'])->assertSessionHasErrors('file');
        $document->update(['scan_status' => 'clean']);
        $this->actingAs($reviewer)->get(route('trainings.edit', $training))->assertSee('Unduh PDF pengajuan');
    }

    public function test_organization_name_does_not_repeat_its_level_in_lists_and_selects(): void
    {
        $organization = $this->organization('IPNU', 'PC', 'PC IPNU Kota Malang');
        $admin = $this->userWithAccess('ORG_ADMIN', $organization);

        foreach (['organizations.index', 'members.create', 'documents.create', 'periods.create', 'letters.create'] as $route) {
            $this->actingAs($admin)->get(route($route))
                ->assertOk()
                ->assertDontSee('PC · PC IPNU Kota Malang');
        }
    }

    public function test_organization_admin_can_complete_the_main_administration_workflows(): void
    {
        $organization = $this->organization('IPNU', 'PAC', 'PAC IPNU Lowokwaru');
        $admin = $this->userWithAccess('ORG_ADMIN', $organization);
        $type = TrainingType::create(['body' => 'IPNU', 'code' => 'LAKMUD', 'name' => 'Latihan Kader Muda', 'minimum_organizer_level' => 'PAC', 'is_active' => true]);

        $this->actingAs($admin)->post(route('members.store'), [
            'full_name' => 'Anggota Uji', 'organization_id' => $organization->id, 'body' => 'IPNU',
            'member_number' => 'IPNU-UJI-001', 'status' => 'active',
        ])->assertRedirect(route('members.index'));
        $membership = Membership::firstOrFail();

        $this->actingAs($admin)->post(route('periods.store'), [
            'organization_id' => $organization->id, 'name' => 'Masa Khidmat 2026 sampai 2028',
            'starts_at' => '2026-01-01', 'ends_at' => '2028-12-31',
        ])->assertRedirect(route('periods.index'));
        $period = OrganizationPeriod::firstOrFail();
        $this->actingAs($admin)->post(route('periods.management.store', $period), [
            'person_id' => $membership->person_id, 'position' => 'Ketua', 'status' => 'active',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('trainings.store'), [
            'organization_id' => $organization->id, 'training_type_id' => $type->id, 'name' => 'Lakmud Uji',
            'starts_at' => '2026-10-01', 'ends_at' => '2026-10-03', 'location' => 'Kota Malang',
        ])->assertRedirect(route('trainings.index'));
        $training = TrainingEvent::firstOrFail();
        $this->actingAs($admin)->post(route('trainings.participants.store', $training), [
            'person_id' => $membership->person_id, 'participant_role' => 'participant',
            'attendance_status' => 'registered', 'graduation_status' => 'pending',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('letters.store'), [
            'organization_id' => $organization->id, 'period_id' => $period->id, 'body' => 'IPNU',
            'direction' => 'outgoing', 'letter_type' => 'Undangan', 'letter_number' => '001/PC/UJI/2026',
            'subject' => 'Rapat pengurus', 'letter_date' => '2026-10-01', 'sender_name' => 'Ketua',
            'recipient_name' => 'Pengurus', 'status' => 'draft',
        ])->assertRedirect(route('letters.index'));
        $letter = Letter::firstOrFail();
        $this->actingAs($admin)->post(route('letters.signers.store', $letter), [
            'person_id' => $membership->person_id, 'position' => 'Ketua', 'signing_order' => 1,
        ])->assertRedirect();
        $this->actingAs($admin)->post(route('letters.dispositions.store', $letter), [
            'assigned_to' => $admin->id, 'instruction' => 'Siapkan daftar hadir', 'status' => 'open',
        ])->assertRedirect();

        $this->assertDatabaseCount('management_assignments', 1);
        $this->assertDatabaseCount('training_participants', 1);
        $this->assertDatabaseCount('letter_signers', 1);
        $this->assertDatabaseCount('dispositions', 1);
    }

    public function test_parent_period_can_use_members_from_descendant_organizations(): void
    {
        $pc = $this->organization('IPNU', 'PC', 'PC IPNU Kota Malang');
        $pac = Organization::create(['parent_id' => $pc->id, 'body' => 'IPNU', 'level' => 'PAC', 'name' => 'PAC IPNU Klojen', 'status' => 'active']);
        $pr = Organization::create(['parent_id' => $pac->id, 'body' => 'IPNU', 'level' => 'PR', 'name' => 'PR IPNU Klojen', 'status' => 'active']);
        $other = $this->organization('IPPNU', 'PR', 'PR IPPNU Klojen');
        $admin = $this->userWithAccess('SUPERADMIN', $pc);
        $period = OrganizationPeriod::create(['organization_id' => $pc->id, 'name' => 'Periode PC', 'starts_at' => '2026-01-01', 'ends_at' => '2028-01-01']);
        $member = Person::create(['full_name' => 'Anggota Turunan']);
        $outsider = Person::create(['full_name' => 'Anggota Badan Lain']);
        Membership::create(['person_id' => $member->id, 'organization_id' => $pr->id, 'body' => 'IPNU', 'member_number' => 'IPNU-TURUNAN', 'status' => 'active']);
        Membership::create(['person_id' => $outsider->id, 'organization_id' => $other->id, 'body' => 'IPPNU', 'member_number' => 'IPPNU-LAIN', 'status' => 'active']);

        $this->actingAs($admin)->get(route('periods.management', $period))
            ->assertOk()->assertSee('Anggota Turunan')->assertDontSee('Anggota Badan Lain');
        $this->actingAs($admin)->post(route('periods.management.store', $period), [
            'person_id' => $member->id, 'position' => 'Ketua', 'status' => 'active',
        ])->assertRedirect();
        $this->actingAs($admin)->post(route('periods.management.store', $period), [
            'person_id' => $outsider->id, 'position' => 'Sekretaris', 'status' => 'active',
        ])->assertSessionHasErrors(['person_id' => 'Pilih anggota dari organisasi ini atau turunannya.']);
    }

    public function test_pac_admin_can_list_and_manage_members_from_descendant_organizations(): void
    {
        $pc = $this->organization('IPNU', 'PC', 'PC IPNU Kota Malang');
        $pac = Organization::create(['parent_id' => $pc->id, 'body' => 'IPNU', 'level' => 'PAC', 'name' => 'PAC IPNU Lowokwaru', 'status' => 'active']);
        $pr = Organization::create(['parent_id' => $pac->id, 'body' => 'IPNU', 'level' => 'PR', 'name' => 'PR IPNU Tlogomas', 'status' => 'active']);
        $admin = $this->userWithAccess('ORG_ADMIN', $pac);
        $person = Person::create(['full_name' => 'Anggota Ranting Tlogomas']);
        $membership = Membership::create(['person_id' => $person->id, 'organization_id' => $pr->id, 'body' => 'IPNU', 'member_number' => 'IPNU-TLOGOMAS-001', 'status' => 'active']);

        $this->actingAs($admin)->get(route('members.index'))
            ->assertOk()->assertSee('Anggota Ranting Tlogomas');
        $this->actingAs($admin)->get(route('members.create'))
            ->assertOk()->assertSee('PR IPNU Tlogomas');
        $this->actingAs($admin)->get(route('members.edit', $membership))
            ->assertOk();
        $this->actingAs($admin)->get(route('organizations.edit', $pr))
            ->assertForbidden();
    }

    public function test_searches_are_case_insensitive_and_show_filtered_empty_copy(): void
    {
        Storage::fake('private');
        $organization = $this->organization('IPNU', 'PAC', 'PAC IPNU Lowokwaru');
        $admin = $this->userWithAccess('ORG_ADMIN', $organization);
        $person = Person::create(['full_name' => 'Ahmad Lowokwaru']);
        Membership::create(['person_id' => $person->id, 'organization_id' => $organization->id, 'body' => 'IPNU', 'member_number' => 'IPNU-LOWO-001', 'status' => 'active']);
        Letter::create(['organization_id' => $organization->id, 'body' => 'IPNU', 'direction' => 'incoming', 'letter_type' => 'Undangan', 'letter_number' => 'LOWO/001', 'subject' => 'Rapat Lowokwaru', 'letter_date' => '2026-09-24', 'sender_name' => 'A', 'recipient_name' => 'B', 'status' => 'final']);
        $this->document($organization, $admin, 'organization', 'lowokwaru.pdf')->update(['title' => 'Arsip Lowokwaru']);

        foreach ([
            ['organizations.index', 'PAC IPNU Lowokwaru'],
            ['members.index', 'Ahmad Lowokwaru'],
            ['letters.index', 'Rapat Lowokwaru'],
            ['documents.index', 'Arsip Lowokwaru'],
        ] as [$route, $expected]) {
            $this->actingAs($admin)->get(route($route, ['search' => 'lowokwaru']))
                ->assertOk()->assertSee($expected);
            $this->actingAs($admin)->get(route($route, ['search' => 'TIDAK-DITEMUKAN']))
                ->assertOk()->assertSee('Tidak ada hasil')->assertSee('TIDAK-DITEMUKAN');
        }
    }

    public function test_organization_search_and_category_filters_combine_without_expanding_access(): void
    {
        $ipnuPac = $this->organization('IPNU', 'PAC', 'PAC IPNU Lowokwaru');
        $ippnuPac = $this->organization('IPPNU', 'PAC', 'PAC IPPNU Lowokwaru');
        $ipnuPr = $this->organization('IPNU', 'PR', 'PR IPNU Lowokwaru');
        $superadmin = $this->userWithAccess('SUPERADMIN', $ipnuPac);
        $admin = $this->userWithAccess('ORG_ADMIN', $ipnuPac);

        $this->actingAs($superadmin)->get(route('organizations.index', [
            'search' => 'LOWOKWARU', 'level' => 'PAC', 'body' => 'IPNU',
        ]))->assertOk()->assertSee($ipnuPac->name)->assertDontSee($ippnuPac->name)->assertDontSee($ipnuPr->name)
            ->assertSee('Hapus filter');

        $this->actingAs($admin)->get(route('organizations.index', ['body' => 'IPPNU']))
            ->assertOk()->assertSee('Tidak ada hasil')->assertDontSee($ippnuPac->name);
    }

    public function test_each_list_combines_search_with_its_category_and_keeps_scope(): void
    {
        Storage::fake('private');
        $own = $this->organization('IPNU', 'PAC', 'PAC IPNU Lowokwaru');
        $other = $this->organization('IPPNU', 'PAC', 'PAC IPPNU Klojen');
        $admin = $this->userWithAccess('ORG_ADMIN', $own);
        $bph = $this->userWithAccess('PC_BPH', $own);
        $person = Person::create(['full_name' => 'Kader Filter']);
        Membership::create(['person_id' => $person->id, 'organization_id' => $own->id, 'body' => 'IPNU', 'member_number' => 'FILTER-01', 'status' => 'alumni']);
        OrganizationPeriod::create(['organization_id' => $own->id, 'name' => 'Periode Filter', 'starts_at' => '2026-01-01', 'ends_at' => '2028-01-01', 'approval_status' => 'approved']);
        $type = TrainingType::create(['body' => 'IPNU', 'code' => 'LAKMUD', 'name' => 'Latihan Kader Muda', 'minimum_organizer_level' => 'PAC', 'is_active' => true]);
        $otherType = TrainingType::create(['body' => 'IPNU', 'code' => 'LAKUT', 'name' => 'Latihan Kader Utama', 'minimum_organizer_level' => 'PAC', 'is_active' => true]);
        TrainingEvent::create(['organization_id' => $own->id, 'training_type_id' => $type->id, 'name' => 'Kegiatan Filter', 'starts_at' => '2026-06-01', 'ends_at' => '2026-06-02', 'location' => 'Malang']);
        Letter::create(['organization_id' => $own->id, 'body' => 'IPNU', 'direction' => 'incoming', 'letter_type' => 'Undangan', 'letter_number' => 'FILTER/01', 'subject' => 'Surat Filter', 'letter_date' => '2026-09-24', 'sender_name' => 'A', 'recipient_name' => 'B', 'status' => 'final']);
        $this->document($own, $admin, 'organization', 'filter.pdf')->update(['title' => 'Dokumen Filter', 'category' => 'SK']);
        $applicant = User::factory()->create(['status' => 'pending', 'email' => 'filter-applicant@example.test']);
        $applicant->organizationAccess()->create(['organization_id' => $own->id, 'role' => 'MEMBER', 'is_active' => false]);

        foreach ([
            ['members.index', ['search' => 'kader filter', 'status' => 'alumni'], 'Kader Filter'],
            ['periods.index', ['search' => 'periode filter', 'status' => 'approved'], 'Periode Filter'],
            ['trainings.index', ['search' => 'kegiatan filter', 'type' => $type->id], 'Kegiatan Filter'],
            ['letters.index', ['search' => 'surat filter', 'direction' => 'incoming'], 'Surat Filter'],
            ['documents.index', ['search' => 'dokumen filter', 'category' => 'SK'], 'Dokumen Filter'],
        ] as [$route, $query, $name]) {
            $this->actingAs($admin)->get(route($route, $query))->assertOk()->assertSee($name)->assertSee('Hapus filter')
                ->assertSee('data-filter-auto', false)->assertSee('filter-menu-active', false);
            $wrongCategory = [...$query, array_key_last($query) => match ($route) {
                'members.index' => 'inactive', 'periods.index' => 'draft', 'trainings.index' => $otherType->id,
                'letters.index' => 'outgoing', 'documents.index' => 'SP',
            }];
            $this->actingAs($admin)->get(route($route, $wrongCategory))->assertOk()->assertSee('Tidak ada hasil')->assertDontSee($name);
        }
        $this->actingAs($bph)->get(route('approvals.accounts', ['search' => 'FILTER-APPLICANT', 'body' => 'IPNU']))->assertOk()->assertSee($applicant->email);
        $this->actingAs($bph)->get(route('approvals.accounts', ['search' => 'FILTER-APPLICANT', 'body' => 'IPPNU']))->assertOk()->assertSee('Tidak ada hasil')->assertDontSee($applicant->email);
        $this->actingAs($admin)->get(route('approvals.accounts'))->assertForbidden();
        $this->actingAs($admin)->get(route('organizations.index', ['body' => 'IPPNU']))->assertDontSee($other->name);
    }

    public function test_bph_can_review_same_body_but_not_own_or_other_body_submissions(): void
    {
        $ipnu = $this->organization('IPNU', 'PAC', 'PAC IPNU Blimbing');
        $ippnu = $this->organization('IPPNU', 'PAC', 'PAC IPPNU Blimbing');
        $admin = $this->userWithAccess('ORG_ADMIN', $ipnu);
        $bph = $this->userWithAccess('PC_BPH', $ipnu);
        $period = OrganizationPeriod::create(['organization_id' => $ipnu->id, 'name' => 'Periode Uji', 'starts_at' => '2026-01-01', 'ends_at' => '2028-01-01', 'approval_status' => 'submitted', 'submitted_by' => $admin->id]);
        $other = OrganizationPeriod::create(['organization_id' => $ippnu->id, 'name' => 'Periode Lain', 'starts_at' => '2026-01-01', 'ends_at' => '2028-01-01', 'approval_status' => 'submitted', 'submitted_by' => $admin->id]);

        $this->actingAs($bph)->withSession(['auth.password_confirmed_at' => now()->timestamp])->post(route('periods.review', $period), ['decision' => 'approved'])->assertRedirect();
        $this->assertSame('approved', $period->fresh()->approval_status);
        $this->actingAs($bph)->withSession(['auth.password_confirmed_at' => now()->timestamp])->post(route('periods.review', $other), ['decision' => 'approved'])->assertForbidden();

        $type = TrainingType::create(['body' => 'IPNU', 'code' => 'LAKMUD', 'name' => 'Latihan Kader Muda', 'minimum_organizer_level' => 'PAC', 'is_active' => true]);
        $training = TrainingEvent::create(['organization_id' => $ipnu->id, 'training_type_id' => $type->id, 'name' => 'Lakmud Diajukan', 'starts_at' => '2026-06-01', 'ends_at' => '2026-06-02', 'location' => 'Malang', 'approval_status' => 'submitted', 'submitted_by' => $admin->id]);
        $this->actingAs($bph)->withSession(['auth.password_confirmed_at' => now()->timestamp])->post(route('trainings.review', $training), ['decision' => 'approved'])->assertRedirect();
        $this->assertSame('approved', $training->fresh()->approval_status);

        $applicant = User::factory()->create(['status' => 'pending']);
        $applicant->organizationAccess()->create(['organization_id' => $ipnu->id, 'role' => 'MEMBER', 'is_active' => false]);
        $this->actingAs($bph)->withSession(['auth.password_confirmed_at' => now()->timestamp])->patch(route('approvals.accounts.update', $applicant), ['decision' => 'active', 'role' => 'ORG_ADMIN'])->assertRedirect();
        $this->assertSame('active', $applicant->fresh()->status);
        $this->assertDatabaseHas('user_organization_access', ['user_id' => $applicant->id, 'role' => 'ORG_ADMIN', 'is_active' => true]);

        $own = OrganizationPeriod::create(['organization_id' => $ipnu->id, 'name' => 'Periode BPH', 'starts_at' => '2029-01-01', 'ends_at' => '2031-01-01', 'approval_status' => 'submitted', 'submitted_by' => $bph->id]);
        $this->actingAs($bph)->get(route('periods.edit', $own))
            ->assertOk()->assertSee('Menunggu pemeriksaan BPH atau superadmin lain.')->assertDontSee('Setujui');
        $this->actingAs($bph)->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->post(route('periods.review', $own), ['decision' => 'approved'])
            ->assertRedirect()->assertSessionHasErrors('approval');

        $ownTraining = TrainingEvent::create(['organization_id' => $ipnu->id, 'training_type_id' => $type->id, 'name' => 'Lakmud BPH', 'starts_at' => '2029-06-01', 'ends_at' => '2029-06-02', 'location' => 'Malang', 'approval_status' => 'submitted', 'submitted_by' => $bph->id]);
        $this->actingAs($bph)->get(route('trainings.edit', $ownTraining))
            ->assertOk()->assertSee('Menunggu pemeriksaan BPH atau superadmin lain.')->assertDontSee('Setujui kegiatan');
        $this->actingAs($bph)->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->post(route('trainings.review', $ownTraining), ['decision' => 'approved'])
            ->assertRedirect()->assertSessionHasErrors('approval');
    }

    public function test_updates_cannot_move_records_to_an_unmanaged_organization(): void
    {
        $own = $this->organization('IPNU', 'PAC', 'PAC IPNU Kedungkandang');
        $other = $this->organization('IPNU', 'PAC', 'PAC IPNU Sukun');
        $admin = $this->userWithAccess('ORG_ADMIN', $own);
        $person = Person::create(['full_name' => 'Anggota Tetap']);
        $membership = Membership::create(['person_id' => $person->id, 'organization_id' => $own->id, 'body' => 'IPNU', 'member_number' => 'IPNU-001', 'status' => 'active']);
        $period = OrganizationPeriod::create(['organization_id' => $own->id, 'name' => 'Periode Lama', 'starts_at' => '2026-01-01', 'ends_at' => '2028-01-01']);
        $type = TrainingType::create(['body' => 'IPNU', 'code' => 'LAKMUD', 'name' => 'Latihan Kader Muda', 'minimum_organizer_level' => 'PAC', 'is_active' => true]);
        $training = TrainingEvent::create(['organization_id' => $own->id, 'training_type_id' => $type->id, 'name' => 'Kegiatan Lama', 'starts_at' => '2026-02-01', 'ends_at' => '2026-02-02', 'location' => 'Malang']);
        $letter = Letter::create(['organization_id' => $own->id, 'body' => 'IPNU', 'direction' => 'outgoing', 'letter_type' => 'Undangan', 'letter_number' => '001/UJI', 'subject' => 'Uji', 'letter_date' => '2026-01-01', 'sender_name' => 'A', 'recipient_name' => 'B', 'status' => 'draft']);

        $this->actingAs($admin)->put(route('members.update', $membership), ['full_name' => 'Dipindah', 'organization_id' => $other->id, 'body' => 'IPNU', 'member_number' => 'IPNU-001', 'status' => 'active'])->assertForbidden();
        $this->actingAs($admin)->put(route('periods.update', $period), ['organization_id' => $other->id, 'name' => 'Dipindah', 'starts_at' => '2026-01-01', 'ends_at' => '2028-01-01'])->assertForbidden();
        $this->actingAs($admin)->put(route('trainings.update', $training), ['organization_id' => $other->id, 'training_type_id' => $type->id, 'name' => 'Dipindah', 'starts_at' => '2026-02-01', 'ends_at' => '2026-02-02', 'location' => 'Malang'])->assertForbidden();
        $this->actingAs($admin)->put(route('letters.update', $letter), ['organization_id' => $other->id, 'body' => 'IPNU', 'direction' => 'outgoing', 'letter_type' => 'Undangan', 'letter_number' => '001/UJI', 'subject' => 'Dipindah', 'letter_date' => '2026-01-01', 'sender_name' => 'A', 'recipient_name' => 'B', 'status' => 'draft'])->assertForbidden();

        $this->assertSame($own->id, $membership->fresh()->organization_id);
        $this->assertSame($own->id, $period->fresh()->organization_id);
        $this->assertSame($own->id, $training->fresh()->organization_id);
        $this->assertSame($own->id, $letter->fresh()->organization_id);
    }

    public function test_body_and_training_level_rules_are_enforced(): void
    {
        $ipnuPr = $this->organization('IPNU', 'PR', 'PR IPNU Uji');
        $admin = $this->userWithAccess('ORG_ADMIN', $ipnuPr);
        $ippnuType = TrainingType::create(['body' => 'IPPNU', 'code' => 'MAKESTA', 'name' => 'Makesta', 'minimum_organizer_level' => 'PR', 'is_active' => true]);
        $ipnuLakmud = TrainingType::create(['body' => 'IPNU', 'code' => 'LAKMUD', 'name' => 'Lakmud', 'minimum_organizer_level' => 'PAC', 'is_active' => true]);
        $base = ['organization_id' => $ipnuPr->id, 'name' => 'Kegiatan Uji', 'starts_at' => '2026-10-01', 'ends_at' => '2026-10-02', 'location' => 'Malang'];

        $this->actingAs($admin)->post(route('members.store'), ['full_name' => 'Salah Badan', 'organization_id' => $ipnuPr->id, 'body' => 'IPPNU', 'member_number' => 'SALAH-1', 'status' => 'active'])->assertSessionHasErrors('organization_id');
        $this->actingAs($admin)->post(route('trainings.store'), [...$base, 'training_type_id' => $ippnuType->id])->assertSessionHasErrors('training_type_id');
        $this->actingAs($admin)->post(route('trainings.store'), [...$base, 'training_type_id' => $ipnuLakmud->id])->assertSessionHasErrors('training_type_id');
        $this->assertDatabaseCount('training_events', 0);
    }

    public function test_member_can_only_read_documents_for_their_access_level(): void
    {
        Storage::fake('private');
        $organization = $this->organization('IPNU', 'PAC', 'PAC IPNU Dokumen');
        $admin = $this->userWithAccess('ORG_ADMIN', $organization);
        $member = $this->userWithAccess('MEMBER', $organization);
        $organizationDocument = $this->document($organization, $admin, 'organization', 'organisasi.pdf');
        $pcDocument = $this->document($organization, $admin, 'pc', 'pc.pdf');
        $privateDocument = $this->document($organization, $admin, 'private', 'terbatas.pdf');

        $this->actingAs($member)->get(route('documents.index'))->assertSee('Dokumen organisasi')->assertDontSee('Dokumen PC')->assertDontSee('Dokumen terbatas');
        $this->actingAs($member)->get(route('documents.download', $organizationDocument))->assertOk();
        $this->actingAs($member)->get(route('documents.download', $pcDocument))->assertForbidden();
        $this->actingAs($member)->get(route('documents.download', $privateDocument))->assertForbidden();
    }

    public function test_assignee_can_finish_disposition_without_changing_its_instruction(): void
    {
        $organization = $this->organization('IPNU', 'PAC', 'PAC IPNU Disposisi');
        $admin = $this->userWithAccess('ORG_ADMIN', $organization);
        $member = $this->userWithAccess('MEMBER', $organization);
        $letter = Letter::create(['organization_id' => $organization->id, 'body' => 'IPNU', 'direction' => 'incoming', 'letter_type' => 'Undangan', 'letter_number' => '002/UJI', 'subject' => 'Uji disposisi', 'letter_date' => '2026-01-01', 'sender_name' => 'A', 'recipient_name' => 'B', 'status' => 'final']);
        $disposition = Disposition::create(['letter_id' => $letter->id, 'assigned_to' => $member->id, 'instruction' => 'Instruksi asli', 'status' => 'open']);

        $this->actingAs($member)->get(route('letters.dispositions.edit', $disposition))->assertOk()->assertSee('Instruksi asli');
        $this->actingAs($member)->patch(route('letters.dispositions.update', $disposition), [
            'assigned_to' => $admin->id, 'instruction' => 'Instruksi diubah', 'status' => 'completed',
        ])->assertRedirect();

        $disposition->refresh();
        $this->assertSame($member->id, $disposition->assigned_to);
        $this->assertSame('Instruksi asli', $disposition->instruction);
        $this->assertSame('completed', $disposition->status);
        $this->assertNotNull($disposition->completed_at);
    }

    public function test_letter_period_must_match_sender_and_error_is_readable(): void
    {
        $sender = $this->organization('IPNU', 'PC', 'PC IPNU Uji');
        $other = $this->organization('IPNU', 'PAC', 'PAC IPNU Uji');
        $period = OrganizationPeriod::create(['organization_id' => $other->id, 'name' => 'Periode PAC', 'starts_at' => '2026-01-01', 'ends_at' => '2028-01-01']);
        $admin = $this->userWithAccess('SUPERADMIN', $sender);

        $this->actingAs($admin)->post(route('letters.store'), [
            'organization_id' => $sender->id, 'period_id' => $period->id, 'body' => 'IPNU',
            'direction' => 'outgoing', 'letter_type' => 'Undangan', 'letter_number' => 'UJI/001',
            'subject' => 'Uji periode', 'letter_date' => '2026-09-24', 'sender_name' => 'PC',
            'recipient_name' => 'PAC', 'status' => 'draft',
        ])->assertSessionHasErrors(['period_id' => 'Periode kepengurusan harus milik organisasi pengirim. Pilih periode lain atau kosongkan.']);
    }

    public function test_letter_pdf_validation_uses_plain_language(): void
    {
        Storage::fake('quarantine');
        $sender = $this->organization('IPNU', 'PC', 'PC IPNU Uji');
        $admin = $this->userWithAccess('ORG_ADMIN', $sender);
        $data = [
            'organization_id' => $sender->id, 'body' => 'IPNU', 'direction' => 'outgoing',
            'letter_type' => 'Undangan', 'letter_number' => 'UJI/FILE', 'subject' => 'Rapat',
            'letter_date' => '2026-09-24', 'sender_name' => 'Ketua', 'recipient_name' => 'Pengurus', 'status' => 'draft',
        ];

        $this->actingAs($admin)->post(route('letters.store'), [...$data, 'organization_id' => 'tidak-ada'])
            ->assertSessionHasErrors(['organization_id' => 'Organisasi yang dipilih tidak tersedia. Pilih lagi dari daftar.']);
        $this->actingAs($admin)->post(route('letters.store'), [...$data, 'file' => UploadedFile::fake()->createWithContent('surat.php.pdf', "%PDF-1.4\n%%EOF\n")])
            ->assertSessionHasErrors(['file' => 'Nama file PDF tidak valid atau memakai ekstensi ganda.']);
        $this->assertDatabaseCount('letters', 0);
    }

    public function test_internal_letter_is_visible_only_to_recipient_after_send(): void
    {
        Storage::fake('quarantine');
        Storage::fake('private');
        Queue::fake();
        $sender = $this->organization('IPNU', 'PC', 'PC IPNU Uji');
        $recipient = $this->organization('IPNU', 'PAC', 'PAC IPNU Uji');
        $outsider = $this->organization('IPPNU', 'PAC', 'PAC IPPNU Uji');
        $senderAdmin = $this->userWithAccess('ORG_ADMIN', $sender);
        $recipientAdmin = $this->userWithAccess('ORG_ADMIN', $recipient);
        $outsiderAdmin = $this->userWithAccess('ORG_ADMIN', $outsider);
        $superadmin = $this->userWithAccess('SUPERADMIN', $sender);
        $data = [
            'organization_id' => $sender->id, 'recipient_organization_id' => $recipient->id,
            'body' => 'IPNU', 'direction' => 'outgoing', 'letter_type' => 'Undangan',
            'letter_number' => 'UJI/002', 'subject' => 'Rapat bersama', 'letter_date' => '2026-09-24',
            'sender_name' => 'Ketua PC', 'recipient_name' => 'Ketua PAC',
            'status' => 'final',
            'file' => UploadedFile::fake()->createWithContent('undangan.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n"),
        ];

        $response = $this->actingAs($senderAdmin)->post(route('letters.store'), $data);
        $letter = Letter::firstOrFail();
        $response->assertRedirect(route('letters.show', $letter));
        $document = $letter->finalDocument;
        $this->assertNotNull($document);
        $this->assertSame('quarantined', $document->scan_status);
        config(['app.debug' => false]);
        $this->actingAs($senderAdmin)->get(route('letters.file', $letter))->assertStatus(423)->assertSee('File belum siap diunduh')->assertDontSee('HttpException');
        $this->actingAs($recipientAdmin)->get(route('letters.index'))->assertDontSee('Rapat bersama');
        $this->actingAs($recipientAdmin)->get(route('letters.show', $letter))->assertForbidden();
        $this->actingAs($recipientAdmin)->get(route('letters.file', $letter))->assertForbidden();
        $this->actingAs($recipientAdmin)->post(route('letters.send', $letter))->assertForbidden();
        $letter->update(['status' => 'draft']);
        $this->actingAs($senderAdmin)->post(route('letters.send', $letter))->assertSessionHasErrors('file');
        $this->assertNull($letter->fresh()->sent_at);
        $letter->update(['status' => 'final']);
        $this->actingAs($senderAdmin)->post(route('letters.send', $letter))->assertSessionHasErrors('file');
        $document->update(['scan_status' => 'rejected']);
        $this->actingAs($senderAdmin)->get(route('letters.show', $letter))->assertOk()->assertSee('File ditolak karena tidak aman. Unggah file PDF lain.');
        $this->actingAs($senderAdmin)->post(route('letters.send', $letter))->assertSessionHasErrors('file');
        $path = 'documents/'.$document->storage_path;
        Storage::disk('private')->put($path, Storage::disk('quarantine')->get($document->storage_path));
        $document->update(['storage_path' => $path, 'scan_status' => 'clean']);
        $this->actingAs($senderAdmin)->post(route('letters.send', $letter))->assertRedirect(route('letters.show', $letter));
        $this->assertNotNull($letter->fresh()->sent_at);
        $this->actingAs($recipientAdmin)->get(route('letters.index'))->assertSee('Rapat bersama');
        $this->actingAs($recipientAdmin)->get(route('letters.show', $letter))->assertOk()->assertSee('Unduh file surat');
        $this->actingAs($recipientAdmin)->get(route('letters.file', $letter))->assertOk();
        $this->actingAs($recipientAdmin)->get(route('documents.download', $document))->assertForbidden();
        $this->actingAs($superadmin)->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->delete(route('documents.destroy', $document), ['confirmation' => $document->title])->assertSessionHasErrors('file');
        $this->assertNull($document->fresh()->deleted_at);
        $this->actingAs($recipientAdmin)->get(route('letters.edit', $letter))->assertForbidden();
        $this->actingAs($senderAdmin)->get(route('letters.edit', $letter))->assertForbidden();
        $this->actingAs($outsiderAdmin)->get(route('letters.index'))->assertDontSee('Rapat bersama');
        $this->actingAs($outsiderAdmin)->get(route('letters.show', $letter))->assertForbidden();
        $this->actingAs($outsiderAdmin)->get(route('letters.file', $letter))->assertForbidden();
        $this->actingAs($senderAdmin)->post(route('letters.send', $letter))->assertSessionHasErrors('file');
        $this->actingAs($senderAdmin)->post(route('letters.store'), [...$data, 'letter_number' => 'UJI/003', 'direction' => 'incoming'])
            ->assertSessionHasErrors(['recipient_organization_id' => 'Pilih Surat keluar untuk mengirim ke organisasi lain.']);
    }

    private function organization(string $body, string $level, string $name): Organization
    {
        return Organization::create(['body' => $body, 'level' => $level, 'name' => $name, 'status' => 'active']);
    }

    private function userWithAccess(string $role, Organization $organization): User
    {
        $user = User::factory()->create(['status' => 'active']);
        if (in_array($role, ['SUPERADMIN', 'PC_BPH'], true)) {
            $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        }
        $user->organizationAccess()->create(['organization_id' => $organization->id, 'role' => $role, 'is_active' => true]);

        return $user;
    }

    private function document(Organization $organization, User $uploader, string $access, string $path): Document
    {
        Storage::disk('private')->put($path, 'test');

        $label = ['organization' => 'organisasi', 'pc' => 'PC', 'private' => 'terbatas'][$access];

        return Document::create([
            'organization_id' => $organization->id, 'uploaded_by' => $uploader->id, 'category' => 'other',
            'title' => 'Dokumen '.$label, 'access_level' => $access, 'original_filename' => $path,
            'storage_path' => $path, 'mime_type' => 'application/pdf', 'size_bytes' => 4,
            'sha256' => hash('sha256', 'test'), 'scan_status' => 'clean',
        ]);
    }
}
