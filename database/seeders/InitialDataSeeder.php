<?php

namespace Database\Seeders;

use App\Models\Period;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InitialDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            Period::updateOrCreate(
                ['year' => 2020],
                [
                    'start_date' => '2020-01-01',
                    'end_date' => '2020-12-31',
                    'status' => 'reference',
                ]
            );

            Period::updateOrCreate(
                ['year' => 2026],
                [
                    'start_date' => '2026-01-01',
                    'end_date' => '2026-12-31',
                    'status' => 'active',
                ]
            );

            User::updateOrCreate(
                ['email' => 'admin@pln-updk-bakaru.local'],
                [
                    'name' => 'Admin EC-ASSET',
                    'password' => env('SEED_ADMIN_PASSWORD', 'ChangeMeAdmin!2026'),
                    'role' => 'admin',
                    'is_active' => true,
                ]
            );

            User::updateOrCreate(
                ['email' => 'petugas@pln-updk-bakaru.local'],
                [
                    'name' => 'Petugas Aset EC-ASSET',
                    'password' => env('SEED_PETUGAS_PASSWORD', 'ChangeMePetugas!2026'),
                    'role' => 'petugas',
                    'is_active' => true,
                ]
            );
        });
    }
}
