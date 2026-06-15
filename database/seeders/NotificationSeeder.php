<?php

namespace Database\Seeders;

use App\Models\Notification;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class NotificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::first();
        $org = Organization::first();

        if (!$user || !$org) {
            return;
        }

        $now = now();

        $items = [
            [
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'organization_id' => $org->id,
                'title' => 'Critical Security Alert',
                'description' => 'An unidentified mobile client attempted a restricted barcode scan from IP 192.168.1.105.',
                'type' => 'security',
                'priority' => 'critical',
                'read' => false,
                'link' => null,
                'changes' => null,
                'created_at' => $now->copy()->subMinutes(15),
                'updated_at' => $now->copy()->subMinutes(15),
            ],
            [
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'organization_id' => $org->id,
                'title' => 'New Batch Upload Completed',
                'description' => '240 new devices successfully uploaded and verified in the NYC-01 Server Cluster.',
                'type' => 'system',
                'priority' => 'info',
                'read' => false,
                'link' => '/dashboard/operations',
                'changes' => null,
                'created_at' => $now->copy()->subHours(3),
                'updated_at' => $now->copy()->subHours(3),
            ],
            [
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'organization_id' => $org->id,
                'title' => 'Project Audit Warning',
                'description' => 'EMEA Quarterly Audit has 12 items flagged as \'missing\' or \'needs verification\'.',
                'type' => 'asset',
                'priority' => 'warning',
                'read' => false,
                'link' => null,
                'changes' => null,
                'created_at' => $now->copy()->subHours(5),
                'updated_at' => $now->copy()->subHours(5),
            ],
            [
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'organization_id' => $org->id,
                'title' => 'Organization Invitation Accepted',
                'description' => 'Sarah Jenkins (s.jenkins@tracerpro.com) has joined the organization as a Manager.',
                'type' => 'organization',
                'priority' => 'info',
                'read' => true,
                'link' => null,
                'changes' => null,
                'created_at' => $now->copy()->subDay(),
                'updated_at' => $now->copy()->subDay(),
            ],
            [
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'organization_id' => $org->id,
                'title' => 'Asset Status Updated',
                'description' => 'MacBook Pro M2 (TRC-8902) was changed from \'active\' to \'maintenance\'.',
                'type' => 'asset',
                'priority' => 'info',
                'read' => true,
                'link' => null,
                'changes' => [
                    'before' => ['status' => 'active', 'location' => 'HQ - Floor 3'],
                    'after' => ['status' => 'maintenance', 'location' => 'IT Lab'],
                ],
                'created_at' => $now->copy()->subHours(30),
                'updated_at' => $now->copy()->subHours(30),
            ],
        ];

        foreach ($items as $item) {
            $item['read'] = \Illuminate\Support\Facades\DB::raw($item['read'] ? 'true' : 'false');
            Notification::create($item);
        }
    }
}
