<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\AdminUser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class WalletSystemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create admin user
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@wallet.local',
            'mobile' => '9999999999',
            'password' => Hash::make('admin123'),
        ]);

        AdminUser::create([
            'user_id' => $admin->id,
            'role' => 'admin',
            'is_active' => true,
        ]);

        $admin->wallet()->create([
            'main_balance' => 100000,
            'reward_balance' => 5000,
        ]);

        // Create test users with initial balances
        $testUsers = [
            [
                'name' => 'John Doe',
                'email' => 'john@example.com',
                'mobile' => '9876543210',
                'main_balance' => 50000,
                'reward_balance' => 1000,
            ],
            [
                'name' => 'Jane Smith',
                'email' => 'jane@example.com',
                'mobile' => '9876543211',
                'main_balance' => 35000,
                'reward_balance' => 750,
            ],
            [
                'name' => 'Bob Wilson',
                'email' => 'bob@example.com',
                'mobile' => '9876543212',
                'main_balance' => 75000,
                'reward_balance' => 2000,
            ],
            [
                'name' => 'Alice Johnson',
                'email' => 'alice@example.com',
                'mobile' => '9876543213',
                'main_balance' => 100000,
                'reward_balance' => 5000,
            ],
            [
                'name' => 'Charlie Brown',
                'email' => 'charlie@example.com',
                'mobile' => '9876543214',
                'main_balance' => 25000,
                'reward_balance' => 500,
            ],
        ];

        foreach ($testUsers as $userData) {
            $mainBalance = $userData['main_balance'];
            $rewardBalance = $userData['reward_balance'];
            unset($userData['main_balance'], $userData['reward_balance']);

            $user = User::create(array_merge($userData, [
                'password' => Hash::make('password123'),
            ]));

            $user->wallet()->create([
                'main_balance' => $mainBalance,
                'reward_balance' => $rewardBalance,
            ]);
        }

        $this->command->info('Wallet system seeded successfully!');
        $this->command->info('Admin credentials: admin@wallet.local / admin123');
        $this->command->info('Test user credentials: john@example.com / password123');
    }
}
