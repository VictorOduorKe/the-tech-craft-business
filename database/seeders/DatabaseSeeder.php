<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Default Super Administrator
        User::firstOrCreate(
            ['email' => 'admin@thetechcraft.co.ke'],
            [
                'name' => 'TheTechCraft Super Administrator',
                'phone' => '+254700000000',
                'password' => Hash::make('AdminPassword2026!'),
                'role' => UserRole::SUPER_ADMIN,
                'status' => UserStatus::ACTIVE,
                'email_verified_at' => now(),
            ]
        );

        // Standard Administrator
        User::firstOrCreate(
            ['email' => 'operations@thetechcraft.co.ke'],
            [
                'name' => 'TheTechCraft Operations Lead',
                'phone' => '+254700000001',
                'password' => Hash::make('Operations2026!'),
                'role' => UserRole::ADMIN,
                'status' => UserStatus::ACTIVE,
                'email_verified_at' => now(),
            ]
        );

        // Technical Collaborator
        User::firstOrCreate(
            ['email' => 'collaborator@thetechcraft.co.ke'],
            [
                'name' => 'Alex Mwangi',
                'phone' => '+254711000002',
                'password' => Hash::make('Collaborator2026!'),
                'role' => UserRole::COLLABORATOR,
                'status' => UserStatus::ACTIVE,
                'email_verified_at' => now(),
            ]
        );

        // Business Partner
        User::firstOrCreate(
            ['email' => 'partner@thetechcraft.co.ke'],
            [
                'name' => 'Nairobi Tech Ventures',
                'phone' => '+254722000003',
                'password' => Hash::make('Partner2026!'),
                'role' => UserRole::PARTNER,
                'status' => UserStatus::ACTIVE,
                'email_verified_at' => now(),
            ]
        );

        // Dynamic Founders & Leadership Profiles
        $this->call(FounderSeeder::class);
    }
}
