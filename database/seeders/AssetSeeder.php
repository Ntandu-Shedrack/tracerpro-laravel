<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class AssetSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = Category::with('project.organization.users')->get();

        if ($categories->isEmpty()) {
            return;
        }

        $totalDesiredAssets = 1000;
        $categoriesCount = $categories->count();
        // Base count per category, slightly randomized
        $baseCount = (int) ($totalDesiredAssets / $categoriesCount);

        foreach ($categories as $category) {
            $orgUsers = $category->project->organization->users;
            $userNames = $orgUsers->pluck('name')->toArray();

            // Randomize the number of assets to create per category
            $assetsToCreate = rand($baseCount - 3, $baseCount + 5);
            if ($assetsToCreate < 1) {
                $assetsToCreate = 1;
            }

            for ($i = 0; $i < $assetsToCreate; $i++) {
                $barcodePrefix = 'ASSET-';
                $values = [];

                $condition = fake()->randomElement(['new', 'good', 'fair', 'poor']);
                $status = fake()->randomElement(['Deployed', 'Deployed', 'In Stock', 'In Stock', 'Under Maintenance', 'Retired']);

                // Build specific barcode prefix and JSON values based on category name
                $catName = strtolower($category->name);
                if (str_contains($catName, 'laptop') || str_contains($catName, 'workstation')) {
                    $barcodePrefix = 'LPT-';
                    $values = [
                        'serial_number' => strtoupper(Str::random(12)),
                        'model' => fake()->randomElement([
                            'MacBook Pro 16" (M3 Max)', 'MacBook Air 13" (M2)',
                            'Dell XPS 15 9530', 'Lenovo ThinkPad X1 Carbon Gen 11',
                            'HP EliteBook 840 G10', 'Dell Precision 5580 Workstation'
                        ]),
                        'processor' => fake()->randomElement(['Apple M3 Max', 'Apple M2', 'Intel Core i7-13700H', 'Intel Core i9-13900H', 'AMD Ryzen 7 7840U']),
                        'ram' => fake()->randomElement(['16 GB', '32 GB', '64 GB', '8 GB']),
                        'storage' => fake()->randomElement(['512 GB SSD', '1 TB NVMe SSD', '2 TB NVMe SSD', '256 GB SSD']),
                        'purchase_date' => Carbon::now()->subDays(rand(10, 730))->format('Y-m-d'),
                        'condition' => $condition,
                        'status' => $status,
                    ];
                } elseif (str_contains($catName, 'server') || str_contains($catName, 'rack')) {
                    $barcodePrefix = 'SRV-';
                    $values = [
                        'serial_number' => strtoupper(Str::random(16)),
                        'rack_number' => 'RACK-' . sprintf('%02d', rand(1, 12)),
                        'unit_position' => rand(1, 42) . 'U',
                        'ip_address' => '10.' . rand(0, 5) . '.' . rand(1, 254) . '.' . rand(1, 254),
                        'mac_address' => implode(':', str_split(strtoupper(md5(rand())), 2)),
                        'installation_date' => Carbon::now()->subDays(rand(30, 1000))->format('Y-m-d'),
                        'status' => $status,
                    ];
                } elseif (str_contains($catName, 'vehicle') || str_contains($catName, 'fleet')) {
                    $barcodePrefix = 'VEH-';
                    $values = [
                        'vin' => strtoupper(Str::random(17)),
                        'license_plate' => strtoupper(fake()->bothify('??-####-??')),
                        'make' => fake()->randomElement(['Toyota', 'Ford', 'Chevrolet', 'Mercedes-Benz', 'Nissan', 'Honda']),
                        'model' => fake()->randomElement(['Transit Cargo Van', 'F-150 Lightning', 'RAV4 Hybrid', 'Sprinter 2500', 'Prius', 'Civic']),
                        'year' => rand(2018, 2026),
                        'mileage' => rand(5000, 160000),
                        'last_service_date' => Carbon::now()->subDays(rand(5, 180))->format('Y-m-d'),
                        'status' => $status,
                    ];
                } elseif (str_contains($catName, 'furniture')) {
                    $barcodePrefix = 'FUR-';
                    $values = [
                        'manufacturer' => fake()->randomElement(['Herman Miller', 'Steelcase', 'Haworth', 'Knoll', 'IKEA']),
                        'material' => fake()->randomElement(['Mesh/Plastic', 'Fabric/Metal', 'Oak Wood', 'Leather/Aluminum', 'MDF/Veneer']),
                        'color' => fake()->randomElement(['Graphite Black', 'Mineral Grey', 'Alpine White', 'Walnut Brown', 'Navy Blue']),
                        'floor' => rand(1, 5) . 'nd Floor',
                        'room' => 'Room ' . rand(101, 508),
                        'condition' => $condition,
                        'status' => $status,
                    ];
                } elseif (str_contains($catName, 'network')) {
                    $barcodePrefix = 'NET-';
                    $values = [
                        'brand' => fake()->randomElement(['Cisco', 'Ubiquiti UniFi', 'Juniper Networks', 'Arista', 'Fortinet']),
                        'model' => fake()->randomElement(['Catalyst 9300', 'Dream Machine Pro', 'MX240 Router', 'FortiGate 100F', 'EdgeSwitch 24']),
                        'firmware_version' => 'v' . rand(1, 15) . '.' . rand(0, 9) . '.' . rand(0, 9),
                        'ports_count' => fake()->randomElement([8, 16, 24, 48]),
                        'ip_address' => '192.168.' . rand(1, 10) . '.' . rand(1, 254),
                        'status' => $status,
                    ];
                } elseif (str_contains($catName, 'lab') || str_contains($catName, 'instrument')) {
                    $barcodePrefix = 'LAB-';
                    $values = [
                        'serial_number' => strtoupper(Str::random(12)),
                        'model' => fake()->randomElement(['Keysight InfiniiVision 3000T', 'Tektronix MSO Series 4', 'Fluke 87V DMM', 'Rohde & Schwarz SMC100A']),
                        'calibration_due_date' => Carbon::now()->addDays(rand(30, 365))->format('Y-m-d'),
                        'bench_number' => 'Bench-' . chr(rand(65, 70)) . rand(1, 8),
                        'voltage_limit' => fake()->randomElement(['300V', '600V', '1000V', '30V']),
                        'status' => $status,
                    ];
                } elseif (str_contains($catName, 'machinery')) {
                    $barcodePrefix = 'MCH-';
                    $values = [
                        'serial_number' => strtoupper(Str::random(14)),
                        'make' => fake()->randomElement(['Caterpillar', 'Hyster', 'Toyota Material Handling', 'Crown Equipment']),
                        'power_type' => fake()->randomElement(['Electric', 'Propane (LPG)', 'Diesel']),
                        'load_capacity' => fake()->randomElement(['3,000 lbs', '5,000 lbs', '8,000 lbs', '12,000 lbs']),
                        'next_inspection_date' => Carbon::now()->addDays(rand(10, 180))->format('Y-m-d'),
                        'status' => $status,
                    ];
                } else {
                    $values = [
                        'serial_number' => strtoupper(Str::random(12)),
                        'condition' => $condition,
                        'status' => $status,
                    ];
                }

                // If Deployed, optionally assign to a user belonging to this organization
                if ($status === 'Deployed' && !empty($userNames)) {
                    $values['assigned_to'] = fake()->randomElement($userNames);
                }

                $createdAt = Carbon::now()->subDays(rand(15, 365));

                Asset::create([
                    'project_id' => $category->project_id,
                    'category_id' => $category->id,
                    'barcode' => $barcodePrefix . fake()->unique()->numberBetween(100000, 999999),
                    'values' => $values,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }
        }
    }
}
