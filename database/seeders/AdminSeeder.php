<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = User::updateOrCreate(
            ['email' => 'superadmin@cvtheque.ma'],
            [
                'name' => 'Super Administrateur',
                'first_name' => 'Super',
                'last_name' => 'Admin',
                'email' => 'superadmin@cvtheque.ma',
                'password' => Hash::make('SuperAdmin@12345'),
                'role' => 'super_admin',
                'status' => 'active',
                'email_verified_at' => now(),
                'gdpr_consent' => true,
                'gdpr_consent_at' => now(),
            ]
        );
        $superAdmin->assignRole('super_admin');

        $admin = User::updateOrCreate(
            ['email' => 'admin@cvtheque.ma'],
            [
                'name' => 'Administrateur',
                'first_name' => 'Admin',
                'last_name' => 'CVthèque',
                'email' => 'admin@cvtheque.ma',
                'password' => Hash::make('Admin@12345'),
                'role' => 'admin',
                'status' => 'active',
                'email_verified_at' => now(),
                'gdpr_consent' => true,
                'gdpr_consent_at' => now(),
            ]
        );
        $admin->assignRole('admin');

        $this->command->info('✓ Comptes administrateurs créés');
        $this->command->info('  Super Admin: superadmin@cvtheque.ma / SuperAdmin@12345');
        $this->command->info('  Admin: admin@cvtheque.ma / Admin@12345');
    }
}
