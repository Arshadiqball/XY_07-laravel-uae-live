<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VehicleBrandsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('vehicle_brands')->truncate();
        $vehicleBrands = [
            ['name' => 'Acura', 'image' => 'make_logo/Acura.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Alfa Romeo', 'image' => 'make_logo/Alfa_Romeo.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Aston Martin', 'image' => 'make_logo/Aston-Martiin.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Audi', 'image' => 'make_logo/Audi.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Bentley', 'image' => 'make_logo/benlty.jpg', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'BMW', 'image' => 'make_logo/bmw.jfif', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Bugatti', 'image' => 'make_logo/Bugatti-Logo.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Buick', 'image' => 'make_logo/Buick.jfif', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Cadillac', 'image' => 'make_logo/cadlaac.jfif', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Chevrolet', 'image' => 'make_logo/Chevrolet-logo.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Chrysler', 'image' => 'make_logo/chrysler.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Citroën','image' => 'make_logo/Citroen.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Dodge','image' => 'make_logo/Dodge.png','created_at' => now(), 'updated_at' => now()],
            ['name' => 'Ferrari', 'image' => 'make_logo/ferrari.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Fiat', 'image' => 'make_logo/Fiat.jpg', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Ford', 'image' => 'make_logo/Ford.png','created_at' => now(), 'updated_at' => now()],
            ['name' => 'Genesis', 'image' => 'make_logo/Genesis.jpeg', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'GMC', 'image' => 'make_logo/gmc.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Honda', 'image' => 'make_logo/honda.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Hyundai', 'image' => 'make_logo/Hyundai-Logo.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Jaguar', 'image' => 'make_logo/jaguar.webp', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Jeep', 'image' => 'make_logo/Jeep-logo.jpg', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Kia', 'image' => 'make_logo/kia.png','created_at' => now(), 'updated_at' => now()],
            ['name' => 'Lamborghini', 'image' => 'make_logo/Lamborghini.jpg','created_at' => now(), 'updated_at' => now()],
            ['name' => 'Land Rover', 'image' => 'make_logo/LandRover.svg.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Lexus', 'image' => 'make_logo/lexus.webp', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Lincoln', 'image' => 'make_logo/lincoln.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Maserati', 'image' => 'make_logo/maserati.jpg', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Mazda', 'image' => 'make_logo/Mazda.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'McLaren', 'image' => 'make_logo/Mclaren.webp', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Mercedes-Benz', 'image' => 'make_logo/mercedes-benz.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Mini', 'image' => 'make_logo/mini.jpg', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Mitsubishi', 'image' => 'make_logo/Mitsubishi.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Nissan', 'image' => 'make_logo/Nissan.jfif', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Pagani', 'image' => 'make_logo/Pagani.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Peugeot', 'image' => 'make_logo/Peugeot.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Porsche', 'image' => 'make_logo/Porsche-Logo.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Ram', 'image' => 'make_logo/Ram.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Renault', 'image' => 'make_logo/Renault.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Rolls-Royce', 'image' => 'make_logo/Rolls-Royce.jpg', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Subaru', 'image' => 'make_logo/subaru.png', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Suzuki', 'image' => 'make_logo/suzuki.jpg', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Tesla', 'image' => 'make_logo/tesla.jpg', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Toyota', 'image' => 'make_logo/toyota-new.png','created_at' => now(), 'updated_at' => now()],
            ['name' => 'Volkswagen', 'image' => 'make_logo/volkswagen.jpg', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Volvo', 'image' => 'make_logo/325_volvo.jpg', 'created_at' => now(), 'updated_at' => now()],
        ];

        DB::table('vehicle_brands')->insert($vehicleBrands);
    }
}
