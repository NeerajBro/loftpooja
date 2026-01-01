<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use App\Models\Restaurant;
use App\Models\Outlet;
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
        // Create or get Roles
        $adminRole = Role::firstOrCreate(
            ['name' => 'admin'],
            ['description' => 'Administrator with full access']
        );

        $ownerRole = Role::firstOrCreate(
            ['name' => 'owner'],
            ['description' => 'Restaurant owner']
        );

        $managerRole = Role::firstOrCreate(
            ['name' => 'manager'],
            ['description' => 'Restaurant manager']
        );

        $cashierRole = Role::firstOrCreate(
            ['name' => 'cashier'],
            ['description' => 'Cashier/Staff']
        );

        // Create or get Restaurant
        $restaurant = Restaurant::firstOrCreate(
            ['email' => 'demo@restaurant.com'],
            [
                'name' => 'Demo Restaurant',
                'phone' => '1234567890',
                'address' => '123 Main Street',
                'is_active' => true,
            ]
        );

        // Create or get Outlet
        $outlet = Outlet::firstOrCreate(
            ['restaurant_id' => $restaurant->id, 'name' => 'Main Outlet'],
            [
                'email' => 'outlet@restaurant.com',
                'phone' => '1234567890',
                'address' => '123 Main Street',
                'tax_rate' => 5.00,
                'service_charge_rate' => 10.00,
                'is_active' => true,
            ]
        );

        // Create or update Admin User
        User::updateOrCreate(
            ['email' => 'admin@loftpooja.com'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password'),
                'role_id' => $adminRole->id,
                'outlet_id' => $outlet->id,
            ]
        );

        // Create or update Cashier User
        User::updateOrCreate(
            ['email' => 'cashier@loftpooja.com'],
            [
                'name' => 'Cashier User',
                'password' => Hash::make('password'),
                'role_id' => $cashierRole->id,
                'outlet_id' => $outlet->id,
            ]
        );
    }
}
