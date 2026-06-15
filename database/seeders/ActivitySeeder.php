<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ActivitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();
        if ($users->isEmpty()) {
            return;
        }

        $projects = Project::with(['categories', 'assets', 'organization.users'])->get();

        foreach ($projects as $project) {
            $orgUsers = $project->organization->users;
            if ($orgUsers->isEmpty()) {
                $orgUsers = $users;
            }

            // 1. Log Project Creation (roughly 20 days before its first asset creation)
            $firstAsset = $project->assets->sortBy('created_at')->first();
            $baseDate = $firstAsset ? $firstAsset->created_at : Carbon::now();
            $projectCreatedAt = $baseDate->copy()->subDays(rand(10, 20));

            Activity::create([
                'project_id' => $project->id,
                'user_id' => $orgUsers->random()->id,
                'entity_type' => 'project',
                'entity_id' => (string) $project->id,
                'entity_name' => $project->name,
                'action' => 'created',
                'created_at' => $projectCreatedAt,
                'updated_at' => $projectCreatedAt,
            ]);

            // 2. Log Category Creations
            foreach ($project->categories as $category) {
                $catCreatedAt = $projectCreatedAt->copy()->addHours(rand(2, 48));
                Activity::create([
                    'project_id' => $project->id,
                    'user_id' => $orgUsers->random()->id,
                    'entity_type' => 'category',
                    'entity_id' => (string) $category->id,
                    'entity_name' => $category->name,
                    'action' => 'created',
                    'created_at' => $catCreatedAt,
                    'updated_at' => $catCreatedAt,
                ]);
            }

            // 3. Log Asset Creations & Status Updates
            foreach ($project->assets as $asset) {
                // Log Asset Creation
                Activity::create([
                    'project_id' => $project->id,
                    'user_id' => $orgUsers->random()->id,
                    'entity_type' => 'asset',
                    'entity_id' => (string) $asset->id,
                    'entity_name' => $asset->barcode,
                    'action' => 'created',
                    'created_at' => $asset->created_at,
                    'updated_at' => $asset->created_at,
                ]);

                // Update activity (simulate status transitions for ~50% of the assets)
                if (rand(1, 100) <= 50) {
                    $currentStatus = $asset->values['status'] ?? 'In Stock';
                    $diffInDays = $asset->created_at->diffInDays(Carbon::now());

                    if ($diffInDays > 2) {
                        $steps = [];

                        if ($currentStatus === 'Deployed') {
                            $steps[] = ['before' => 'In Stock', 'after' => 'Deployed', 'offset' => 0.5];
                        } elseif ($currentStatus === 'Under Maintenance') {
                            $steps[] = ['before' => 'In Stock', 'after' => 'Deployed', 'offset' => 0.3];
                            $steps[] = ['before' => 'Deployed', 'after' => 'Under Maintenance', 'offset' => 0.7];
                        } elseif ($currentStatus === 'Retired') {
                            $steps[] = ['before' => 'In Stock', 'after' => 'Deployed', 'offset' => 0.2];
                            $steps[] = ['before' => 'Deployed', 'after' => 'Under Maintenance', 'offset' => 0.5];
                            $steps[] = ['before' => 'Under Maintenance', 'after' => 'Retired', 'offset' => 0.8];
                        } else {
                            $steps[] = ['before' => 'Deployed', 'after' => 'In Stock', 'offset' => 0.5];
                        }

                        foreach ($steps as $step) {
                            $stepDays = (int) ($diffInDays * $step['offset']);
                            if ($stepDays < 1) {
                                $stepDays = 1;
                            }
                            $updateDate = $asset->created_at->copy()->addDays($stepDays);

                            Activity::create([
                                'project_id' => $project->id,
                                'user_id' => $orgUsers->random()->id,
                                'entity_type' => 'asset',
                                'entity_id' => (string) $asset->id,
                                'entity_name' => $asset->barcode,
                                'action' => 'updated',
                                'changes' => [
                                    'before' => ['status' => $step['before']],
                                    'after' => ['status' => $step['after']],
                                ],
                                'created_at' => $updateDate,
                                'updated_at' => $updateDate,
                            ]);
                        }
                    }
                }
            }

            // 4. Seed Audit Trail for Deleted Assets
            // Generates audit logs for assets that were decommissioned and removed
            $deletedCount = rand(2, 6);
            for ($d = 0; $d < $deletedCount; $d++) {
                $delUser = $orgUsers->random();
                $delCategory = $project->categories->random();
                
                // Prefix depending on category name
                $prefix = 'ASSET-';
                if (str_contains(strtolower($delCategory->name), 'laptop')) {
                    $prefix = 'LPT-';
                } elseif (str_contains(strtolower($delCategory->name), 'server')) {
                    $prefix = 'SRV-';
                } elseif (str_contains(strtolower($delCategory->name), 'vehicle')) {
                    $prefix = 'VEH-';
                }
                
                $barcode = $prefix.fake()->unique()->numberBetween(100000, 999999);
                $assetUuid = fake()->uuid();
                
                $creationDate = Carbon::now()->subDays(rand(15, 60));
                $deletionDate = $creationDate->copy()->addDays(rand(5, 12));

                // Log Created Event
                Activity::create([
                    'project_id' => $project->id,
                    'user_id' => $delUser->id,
                    'entity_type' => 'asset',
                    'entity_id' => $assetUuid,
                    'entity_name' => $barcode,
                    'action' => 'created',
                    'created_at' => $creationDate,
                    'updated_at' => $creationDate,
                ]);

                // Log Deleted Event
                Activity::create([
                    'project_id' => $project->id,
                    'user_id' => $delUser->id,
                    'entity_type' => 'asset',
                    'entity_id' => $assetUuid,
                    'entity_name' => $barcode,
                    'action' => 'deleted',
                    'created_at' => $deletionDate,
                    'updated_at' => $deletionDate,
                ]);
            }
        }
    }
}
