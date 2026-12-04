<?php

namespace Tests\Feature;

use Database\Seeders\MalangDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MalangDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seed_is_complete_and_idempotent(): void
    {
        $this->seed(MalangDemoSeeder::class);
        $this->seed(MalangDemoSeeder::class);

        $this->assertDatabaseCount('organizations', 126);
        $this->assertDatabaseCount('people', 702);
        $this->assertDatabaseCount('users', 18);
        $this->assertDatabaseCount('user_organization_access', 18);
        $this->assertDatabaseCount('letters', 18);
        $this->assertDatabaseCount('training_events', 18);
        $this->assertDatabaseHas('training_events', ['name' => '[DEMO] Kegiatan kaderisasi 01', 'approval_status' => 'submitted']);
        $this->assertDatabaseCount('memberships', 684);
        $this->assertDatabaseCount('organization_periods', 126);
        $this->assertDatabaseCount('management_assignments', 342);
    }
}
