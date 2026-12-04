<?php

namespace Database\Seeders;

use App\Models\Letter;
use App\Models\ManagementAssignment;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\OrganizationPeriod;
use App\Models\Person;
use App\Models\TrainingEvent;
use App\Models\TrainingType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MalangDemoSeeder extends Seeder
{
    private const AREAS = [
        'Blimbing' => ['Balearjosari', 'Arjosari', 'Polowijen', 'Purwodadi', 'Blimbing', 'Pandanwangi', 'Purwantoro', 'Bunulrejo', 'Kesatrian', 'Polehan', 'Jodipan'],
        'Kedungkandang' => ['Kotalama', 'Mergosono', 'Bumiayu', 'Wonokoyo', 'Buring', 'Kedungkandang', 'Lesanpuro', 'Sawojajar', 'Madyopuro', 'Cemorokandang', 'Arjowinangun', 'Tlogowaru'],
        'Klojen' => ['Klojen', 'Rampal Celaket', 'Samaan', 'Kiduldalem', 'Sukoharjo', 'Kasin', 'Oro-Oro Dowo', 'Kauman', 'Bareng', 'Gadingkasri', 'Penanggungan'],
        'Lowokwaru' => ['Tasikmadu', 'Tunggulwulung', 'Merjosari', 'Tlogomas', 'Dinoyo', 'Sumbersari', 'Ketawanggede', 'Jatimulyo', 'Tunjungsekar', 'Mojolangu', 'Tulusrejo', 'Lowokwaru'],
        'Sukun' => ['Ciptomulyo', 'Gadang', 'Bandungrejosari', 'Sukun', 'Tanjungrejo', 'Pisangcandi', 'Bandulan', 'Karangbesuki', 'Mulyorejo', 'Bakalan Krajan', 'Kebonsari'],
    ];

    private const FIRST_NAMES = [
        'IPNU' => ['Ahmad', 'Muhammad', 'Fikri', 'Rizky', 'Fauzan', 'Ilham', 'Farhan', 'Dimas', 'Bagas', 'Rafi', 'Naufal', 'Reza', 'Arif', 'Wildan', 'Iqbal', 'Galang', 'Hafiz', 'Yusuf', 'Akbar'],
        'IPPNU' => ['Aisyah', 'Nabila', 'Siti', 'Putri', 'Rahma', 'Nadia', 'Zahra', 'Aulia', 'Farah', 'Rizka', 'Anisa', 'Fitri', 'Dinda', 'Salma', 'Nisa', 'Ayu', 'Laila', 'Intan', 'Kirana'],
    ];

    private const LAST_NAMES = [
        'Pratama', 'Ramadhan', 'Maulana', 'Hidayat', 'Firmansyah', 'Kurniawan', 'Saputra', 'Hakim', 'Fauzi', 'Setiawan', 'Permana', 'Nugraha', 'Wibowo', 'Santoso', 'Anwar', 'Rohman', 'Syafii', 'Mahendra', 'Aditya',
    ];

    public function run(): void
    {
        DB::transaction(function () {
            foreach (['IPNU', 'IPPNU'] as $body) {
                $this->seedBody($body);
            }
            $this->seedWorkflows();
        });
    }

    private function seedWorkflows(): void
    {
        foreach (range(1, 18) as $number) {
            $body = $number % 2 ? 'IPNU' : 'IPPNU';
            $pac = Organization::where('body', $body)->where('level', 'PAC')->orderBy('name')->firstOrFail();
            $email = sprintf('demo.pemohon.%02d@example.test', $number);
            $person = Person::firstOrCreate(['personal_email' => $email], ['full_name' => sprintf('[DEMO] Pemohon %02d', $number)]);
            $user = User::firstOrCreate(['email' => $email], [
                'person_id' => $person->id,
                'password' => Str::random(40),
                'status' => 'pending',
            ]);
            $user->organizationAccess()->firstOrCreate(
                ['organization_id' => $pac->id],
                ['role' => 'MEMBER', 'is_active' => false]
            );

            $type = TrainingType::firstOrCreate(
                ['body' => $body, 'code' => 'LAKMUD'],
                ['name' => 'Latihan Kader Muda', 'minimum_organizer_level' => 'PAC', 'is_active' => true]
            );
            TrainingEvent::firstOrCreate(['name' => sprintf('[DEMO] Kegiatan kaderisasi %02d', $number)], [
                'organization_id' => $pac->id,
                'training_type_id' => $type->id,
                'starts_at' => sprintf('2026-10-%02d', $number),
                'ends_at' => sprintf('2026-10-%02d', $number),
                'location' => '[DEMO] Kota Malang',
                'approval_status' => $number <= 5 ? 'submitted' : 'draft',
            ]);
            Letter::firstOrCreate(['organization_id' => $pac->id, 'letter_number' => sprintf('DEMO/%s/%03d/2026', $body, $number)], [
                'body' => $body,
                'direction' => $number % 2 ? 'outgoing' : 'incoming',
                'letter_type' => 'Contoh',
                'subject' => sprintf('[DEMO] Surat kegiatan %02d', $number),
                'letter_date' => sprintf('2026-09-%02d', $number),
                'sender_name' => '[DEMO] Pengirim',
                'recipient_name' => '[DEMO] Penerima',
                'status' => 'draft',
            ]);
        }
    }

    private function seedBody(string $body): void
    {
        $pc = Organization::firstOrCreate(
            ['body' => $body, 'level' => 'PC', 'name' => "PC {$body} Kota Malang"],
            ['status' => 'active']
        );

        $this->seedPeriod($pc);
        $sequence = 0;

        foreach (self::AREAS as $district => $villages) {
            $pac = Organization::updateOrCreate(
                ['body' => $body, 'level' => 'PAC', 'name' => "[DEMO] PAC {$body} Kecamatan {$district}"],
                ['parent_id' => $pc->id, 'address' => "Kecamatan {$district}, Kota Malang", 'status' => 'active']
            );
            $this->seedPeriod($pac);

            foreach ($villages as $village) {
                $pr = Organization::updateOrCreate(
                    ['body' => $body, 'level' => 'PR', 'name' => "[DEMO] PR {$body} Kelurahan {$village}"],
                    ['parent_id' => $pac->id, 'address' => "Kelurahan {$village}, Kecamatan {$district}, Kota Malang", 'status' => 'active']
                );
                $period = $this->seedPeriod($pr);
                $people = [];

                for ($member = 0; $member < 6; $member++) {
                    $sequence++;
                    $people[] = $this->seedMember($body, $pr, $district, $village, $sequence);
                }

                foreach (['Ketua', 'Sekretaris', 'Bendahara'] as $index => $position) {
                    ManagementAssignment::updateOrCreate(
                        ['period_id' => $period->id, 'person_id' => $people[$index]->id, 'position' => $position],
                        ['starts_at' => '2025-01-01', 'ends_at' => '2027-12-31', 'status' => 'active']
                    );
                }
            }
        }
    }

    private function seedPeriod(Organization $organization): OrganizationPeriod
    {
        return OrganizationPeriod::updateOrCreate(
            ['organization_id' => $organization->id, 'name' => '[DEMO] Masa Khidmat 2025–2027'],
            ['starts_at' => '2025-01-01', 'ends_at' => '2027-12-31', 'approval_status' => 'approved', 'review_note' => 'Data sintetis untuk demonstrasi aplikasi.']
        );
    }

    private function seedMember(string $body, Organization $organization, string $district, string $village, int $sequence): Person
    {
        $firstNames = self::FIRST_NAMES[$body];
        $firstName = $firstNames[($sequence - 1) % count($firstNames)];
        $lastName = self::LAST_NAMES[intdiv($sequence - 1, count($firstNames)) % count(self::LAST_NAMES)];
        $email = sprintf('demo.%s.%04d@example.test', strtolower($body), $sequence);

        $person = Person::updateOrCreate(
            ['personal_email' => $email],
            [
                'full_name' => "{$firstName} {$lastName}",
                'gender' => $body === 'IPNU' ? 'male' : 'female',
                'birth_date' => sprintf('%d-%02d-%02d', 1999 + ($sequence % 7), 1 + ($sequence % 12), 1 + ($sequence % 28)),
                'address' => "[DEMO] Kelurahan {$village}, Kecamatan {$district}, Kota Malang",
                'education' => ['SMA/MA', 'Diploma', 'S1'][$sequence % 3],
            ]
        );

        Membership::updateOrCreate(
            ['body' => $body, 'member_number' => sprintf('DEMO-%s-MLG-%04d', $body, $sequence)],
            ['person_id' => $person->id, 'organization_id' => $organization->id, 'joined_at' => sprintf('2025-%02d-%02d', 1 + ($sequence % 12), 1 + ($sequence % 28)), 'status' => 'active']
        );

        return $person;
    }
}
