<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Service;
use App\Models\Event;
use App\Models\EventUserService;
use App\Models\Setting;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin Demo',
                'role' => 'admin',
                'password' => Hash::make('password'),
            ]
        );

        $petugas = User::updateOrCreate(
            ['email' => 'petugas@example.com'],
            [
                'name' => 'Petugas Demo',
                'role' => 'petugas',
                'password' => Hash::make('password'),
            ]
        );

        $services = collect([
            ['name' => 'KTP', 'prefix' => 'A', 'padding' => 3],
            ['name' => 'KK', 'prefix' => 'B', 'padding' => 3],
            ['name' => 'Akta', 'prefix' => 'C', 'padding' => 3],
        ])->map(fn ($svc) => Service::updateOrCreate(
            ['name' => $svc['name']],
            [
                'prefix' => $svc['prefix'],
                'padding' => $svc['padding'],
                'is_active' => true,
            ]
        ));

        $setting = Setting::firstOrCreate(
            ['name' => 'Instansi Demo'],
            [
                'address' => 'Jl. Contoh No. 123',
                'phone' => '0800000000',
            ]
        );

        $start = Carbon::now()->startOfDay()->addHours(7);
        $end = (clone $start)->addHours(8);

        $event = Event::updateOrCreate(
            ['name' => 'Pelayanan Sukorejo'],
            [
                'location' => 'Aula Utama',
                'description' => 'Demo pelayanan kelurahan',
                'starts_at' => $start,
                'ends_at' => $end,
                'is_active' => true,
                'assigned_user_id' => $petugas->id,
            ]
        );

        foreach ($services as $service) {
            EventUserService::updateOrCreate(
                [
                    'event_id' => $event->id,
                    'user_id' => $petugas->id,
                    'service_id' => $service->id,
                ],
                [
                    'started_at' => Carbon::now()->subMinutes(10),
                    'ended_at' => null,
                ]
            );
        }
    }
}
