<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Organization;
use App\Models\Project;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $organizations = Organization::all();

        if ($organizations->isEmpty()) {
            return;
        }

        $projectTemplates = [
            [
                'name' => 'HQ Operations & Office',
                'description' => 'Management of office supplies, corporate furniture, standard issue laptops, and main office facilities.',
                'categories' => [
                    [
                        'name' => 'Laptops & Workstations',
                        'description' => 'Company-issued laptops, desktops, and monitors for administrative staff.',
                        'attributes' => ['serial_number', 'model', 'processor', 'ram', 'storage', 'purchase_date', 'condition', 'status'],
                    ],
                    [
                        'name' => 'Office Furniture',
                        'description' => 'Ergonomic desks, chairs, conference tables, and lounge seating.',
                        'attributes' => ['manufacturer', 'material', 'color', 'floor', 'room', 'condition', 'status'],
                    ],
                    [
                        'name' => 'AV & Conference Gear',
                        'description' => 'Projectors, display screens, microphones, and camera systems for meeting rooms.',
                        'attributes' => ['brand', 'model', 'connection_type', 'room', 'last_tested_date', 'status'],
                    ],
                ],
            ],
            [
                'name' => 'Engineering & Infrastructure',
                'description' => 'Data center equipment, development servers, network routers, and cloud infrastructure monitoring assets.',
                'categories' => [
                    [
                        'name' => 'Servers & Rack Hardware',
                        'description' => 'Physical blade servers, rack enclosures, and power distribution units.',
                        'attributes' => ['serial_number', 'rack_number', 'unit_position', 'ip_address', 'mac_address', 'installation_date', 'status'],
                    ],
                    [
                        'name' => 'Network Equipment',
                        'description' => 'Switches, routers, firewalls, and wireless access points.',
                        'attributes' => ['brand', 'model', 'firmware_version', 'ports_count', 'ip_address', 'status'],
                    ],
                ],
            ],
            [
                'name' => 'Logistics & Fleet Management',
                'description' => 'Delivery vans, company cars, forklift machinery, and warehouse tracking hardware.',
                'categories' => [
                    [
                        'name' => 'Company Vehicles',
                        'description' => 'Fleet cars, trucks, and vans used for logistics, sales, or support.',
                        'attributes' => ['vin', 'license_plate', 'make', 'model', 'year', 'mileage', 'last_service_date', 'status'],
                    ],
                    [
                        'name' => 'Warehouse Machinery',
                        'description' => 'Forklifts, pallet jacks, conveyor controls, and packaging machines.',
                        'attributes' => ['serial_number', 'make', 'power_type', 'load_capacity', 'next_inspection_date', 'status'],
                    ],
                    [
                        'name' => 'Handheld Scanners & GPS',
                        'description' => 'Rugged mobile scanners, barcode readers, and vehicle tracking GPS units.',
                        'attributes' => ['serial_number', 'os_version', 'assigned_driver', 'battery_health', 'status'],
                    ],
                ],
            ],
            [
                'name' => 'R&D Laboratory',
                'description' => 'High-precision testing equipment, prototype boards, laboratory computers, and measuring tools.',
                'categories' => [
                    [
                        'name' => 'Lab Instruments',
                        'description' => 'Oscilloscopes, spectrum analyzers, signal generators, and digital multimeters.',
                        'attributes' => ['serial_number', 'model', 'calibration_due_date', 'bench_number', 'voltage_limit', 'status'],
                    ],
                    [
                        'name' => 'High-Performance Computing',
                        'description' => 'GPU rendering servers and specialized machine learning development boxes.',
                        'attributes' => ['model', 'gpus_installed', 'ram', 'cooling_system', 'assigned_project', 'status'],
                    ],
                ],
            ],
        ];

        foreach ($organizations as $org) {
            // Pick 2 to 4 random project templates for each organization
            $selectedTemplates = fake()->randomElements($projectTemplates, rand(2, 4));

            foreach ($selectedTemplates as $template) {
                $project = Project::create([
                    'organization_id' => $org->id,
                    'name' => $template['name'],
                    'description' => $template['description'],
                    'status' => fake()->randomElement(['active', 'active', 'active', 'on-hold']),
                ]);

                foreach ($template['categories'] as $catData) {
                    Category::create([
                        'project_id' => $project->id,
                        'name' => $catData['name'],
                        'description' => $catData['description'],
                        'attributes' => $catData['attributes'],
                    ]);
                }
            }
        }
    }
}
