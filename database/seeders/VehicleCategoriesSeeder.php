<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VehicleCategoriesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $vehicleCategories = [
            ['name' => 'Sedan', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'SUV', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Hatchback', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Coupe', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Convertible', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Pickup Truck', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Minivan', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Van', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Crossover', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Station Wagon', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Sports Car', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Luxury Car', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Electric Vehicle (EV)', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Hybrid', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Off-Road', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Commercial Vehicle', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Motorbike', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Scooter', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Trike', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Bus', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Truck', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Trailer', 'created_at' => now(), 'updated_at' => now()],
        ];

        DB::table('vehicle_categories')->insert($vehicleCategories);
    }
}
