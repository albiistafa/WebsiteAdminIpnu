<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\TrainingType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach (['IPNU', 'IPPNU'] as $body) {
            Organization::firstOrCreate(
                ['body' => $body, 'level' => 'PC', 'name' => "PC {$body} Kota Malang"],
                ['status' => 'active']
            );
        }

        foreach ([
            ['IPNU', 'MAKESTA', 'Masa Kesetiaan Anggota', 'PR'],
            ['IPNU', 'LAKMUD', 'Latihan Kader Muda', 'PAC'],
            ['IPNU', 'LAKUT', 'Latihan Kader Utama', 'PC'],
            ['IPPNU', 'MAKESTA', 'Masa Kesetiaan Anggota', 'PR'],
            ['IPPNU', 'LAKMUD', 'Latihan Kader Muda', 'PAC'],
            ['IPPNU', 'LAKUT', 'Latihan Kader Utama', 'PC'],
        ] as [$body, $code, $name, $level]) {
            TrainingType::firstOrCreate(['body' => $body, 'code' => $code], ['name' => $name, 'minimum_organizer_level' => $level, 'is_active' => true]);
        }

        if (app()->environment(['local', 'testing'])) {
            $this->call(MalangDemoSeeder::class);
        }
    }
}
