<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Team;
use App\Models\Target;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Создаём админа
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        // Создаём команду
        $team = Team::create(['name' => 'DevOps Team']);
        $team->users()->attach($admin->id, ['role' => 'admin']);

        // Создаём цели мониторинга
        Target::create([
            'team_id' => $team->id,
            'name' => 'Google API',
            'type' => 'api',
            'url' => 'https://www.googleapis.com/discovery/v1/apis',
            'method' => 'GET',
            'interval_seconds' => 60,
            'is_active' => true,
        ]);

        Target::create([
            'team_id' => $team->id,
            'name' => 'GitHub',
            'type' => 'uptime',
            'url' => 'https://github.com',
            'method' => 'GET',
            'interval_seconds' => 30,
            'is_active' => true,
        ]);

        $this->command->info('Demo data created successfully!');
    }
}
