<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\User;
use App\Models\Invitation;
use App\Models\JoinRequest;
use App\Enums\MemberRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class OrganizationSeeder extends Seeder
{
    /**
     * Real-world enterprise organizations across diverse industries.
     *
     * @var array<int, array<string, mixed>>
     */
    private array $organizations = [
        [
            'name' => 'TechNova Solutions',
            'timezone' => 'America/New_York',
            'require_join_approval' => false,
            'owner' => ['name' => 'Marcus Chen', 'email' => 'marcus.chen@technova.io'],
            'members' => [
                ['name' => 'Sarah Okonkwo', 'email' => 'sarah.okonkwo@technova.io', 'role' => 'admin'],
                ['name' => 'James Whitfield', 'email' => 'james.whitfield@technova.io', 'role' => 'member'],
                ['name' => 'Priya Sharma', 'email' => 'priya.sharma@technova.io', 'role' => 'member'],
                ['name' => 'Lena Hoffman', 'email' => 'lena.hoffman@technova.io', 'role' => 'member'],
                ['name' => 'David Nguyen', 'email' => 'david.nguyen@technova.io', 'role' => 'member'],
                ['name' => 'Ana Reyes', 'email' => 'ana.reyes@technova.io', 'role' => 'member'],
                ['name' => 'Tom Kramer', 'email' => 'tom.kramer@technova.io', 'role' => 'member'],
            ],
        ],
        [
            'name' => 'Meridian Healthcare Group',
            'timezone' => 'America/Chicago',
            'require_join_approval' => true,
            'owner' => ['name' => 'Dr. Rachel Ford', 'email' => 'r.ford@meridianhealth.org'],
            'members' => [
                ['name' => 'Dr. Samuel Park', 'email' => 's.park@meridianhealth.org', 'role' => 'admin'],
                ['name' => 'Nurse Emily Torres', 'email' => 'e.torres@meridianhealth.org', 'role' => 'member'],
                ['name' => 'Dr. Aisha Diallo', 'email' => 'a.diallo@meridianhealth.org', 'role' => 'member'],
                ['name' => 'Roberto Castillo', 'email' => 'r.castillo@meridianhealth.org', 'role' => 'member'],
                ['name' => 'Karen Watts', 'email' => 'k.watts@meridianhealth.org', 'role' => 'member'],
                ['name' => 'Nurse Daniel Kim', 'email' => 'd.kim@meridianhealth.org', 'role' => 'member'],
                ['name' => 'Lisa Muñoz', 'email' => 'l.munoz@meridianhealth.org', 'role' => 'member'],
                ['name' => 'Frank Osei', 'email' => 'f.osei@meridianhealth.org', 'role' => 'member'],
            ],
        ],
        [
            'name' => 'Apex Construction Ltd',
            'timezone' => 'America/Denver',
            'require_join_approval' => false,
            'owner' => ['name' => 'Brian O\'Sullivan', 'email' => 'brian@apexconstruct.com'],
            'members' => [
                ['name' => 'Jake Moreno', 'email' => 'jake.moreno@apexconstruct.com', 'role' => 'admin'],
                ['name' => 'Cindy Walsh', 'email' => 'cindy.walsh@apexconstruct.com', 'role' => 'member'],
                ['name' => 'Victor Petrov', 'email' => 'victor.petrov@apexconstruct.com', 'role' => 'member'],
                ['name' => 'Tanya Brooks', 'email' => 'tanya.brooks@apexconstruct.com', 'role' => 'member'],
                ['name' => 'Omar Hassan', 'email' => 'omar.hassan@apexconstruct.com', 'role' => 'member'],
                ['name' => 'Petra Kovač', 'email' => 'petra.kovac@apexconstruct.com', 'role' => 'member'],
            ],
        ],
        [
            'name' => 'BlueSky Airlines',
            'timezone' => 'America/Los_Angeles',
            'require_join_approval' => true,
            'owner' => ['name' => 'Captain Elaine Burke', 'email' => 'e.burke@blueskyair.com'],
            'members' => [
                ['name' => 'First Officer Leo Tanaka', 'email' => 'l.tanaka@blueskyair.com', 'role' => 'admin'],
                ['name' => 'Grace Adeyemi', 'email' => 'g.adeyemi@blueskyair.com', 'role' => 'member'],
                ['name' => 'Paul Zhang', 'email' => 'p.zhang@blueskyair.com', 'role' => 'member'],
                ['name' => 'Maria Santos', 'email' => 'm.santos@blueskyair.com', 'role' => 'member'],
                ['name' => 'Kevin Larsen', 'email' => 'k.larsen@blueskyair.com', 'role' => 'member'],
                ['name' => 'Nadia Volkov', 'email' => 'n.volkov@blueskyair.com', 'role' => 'member'],
                ['name' => 'Jerome Baptiste', 'email' => 'j.baptiste@blueskyair.com', 'role' => 'member'],
                ['name' => 'Sunita Patel', 'email' => 's.patel@blueskyair.com', 'role' => 'member'],
            ],
        ],
        [
            'name' => 'GreenLeaf Agri Holdings',
            'timezone' => 'America/Chicago',
            'require_join_approval' => false,
            'owner' => ['name' => 'Harold Quinn', 'email' => 'hquinn@greenleafagri.com'],
            'members' => [
                ['name' => 'Betty Oduya', 'email' => 'b.oduya@greenleafagri.com', 'role' => 'admin'],
                ['name' => 'Rick Svensson', 'email' => 'r.svensson@greenleafagri.com', 'role' => 'member'],
                ['name' => 'Amina Touré', 'email' => 'a.toure@greenleafagri.com', 'role' => 'member'],
                ['name' => 'George Kimani', 'email' => 'g.kimani@greenleafagri.com', 'role' => 'member'],
                ['name' => 'Fatima Al-Rashid', 'email' => 'f.alrashid@greenleafagri.com', 'role' => 'member'],
            ],
        ],
        [
            'name' => 'Ironclad Manufacturing',
            'timezone' => 'America/Detroit',
            'require_join_approval' => false,
            'owner' => ['name' => 'Robert Mackenzie', 'email' => 'r.mackenzie@ironcladmfg.com'],
            'members' => [
                ['name' => 'Donna Pierce', 'email' => 'd.pierce@ironcladmfg.com', 'role' => 'admin'],
                ['name' => 'Yusuf Abdi', 'email' => 'y.abdi@ironcladmfg.com', 'role' => 'member'],
                ['name' => 'Helena Johansson', 'email' => 'h.johansson@ironcladmfg.com', 'role' => 'member'],
                ['name' => 'Chris Delgado', 'email' => 'c.delgado@ironcladmfg.com', 'role' => 'member'],
                ['name' => 'Mei Lin', 'email' => 'm.lin@ironcladmfg.com', 'role' => 'member'],
                ['name' => 'Anthony Russo', 'email' => 'a.russo@ironcladmfg.com', 'role' => 'member'],
                ['name' => 'Zara Mensah', 'email' => 'z.mensah@ironcladmfg.com', 'role' => 'member'],
            ],
        ],
        [
            'name' => 'Pinnacle University',
            'timezone' => 'America/New_York',
            'require_join_approval' => true,
            'owner' => ['name' => 'Prof. Diana Obasi', 'email' => 'd.obasi@pinnacleuniv.edu'],
            'members' => [
                ['name' => 'Prof. Alan Cartwright', 'email' => 'a.cartwright@pinnacleuniv.edu', 'role' => 'admin'],
                ['name' => 'Stephanie Müller', 'email' => 's.muller@pinnacleuniv.edu', 'role' => 'member'],
                ['name' => 'Dr. Carlos Ibáñez', 'email' => 'c.ibanez@pinnacleuniv.edu', 'role' => 'member'],
                ['name' => 'Lily Chang', 'email' => 'l.chang@pinnacleuniv.edu', 'role' => 'member'],
                ['name' => 'Marcus Obi', 'email' => 'm.obi@pinnacleuniv.edu', 'role' => 'member'],
                ['name' => 'Rachel Goldstein', 'email' => 'r.goldstein@pinnacleuniv.edu', 'role' => 'member'],
            ],
        ],
        [
            'name' => 'Harbor Logistics Corp',
            'timezone' => 'America/Houston',
            'require_join_approval' => false,
            'owner' => ['name' => 'Steven Holt', 'email' => 'steven.holt@harborlog.com'],
            'members' => [
                ['name' => 'Wendy Okafor', 'email' => 'w.okafor@harborlog.com', 'role' => 'admin'],
                ['name' => 'Ivan Petrov', 'email' => 'i.petrov@harborlog.com', 'role' => 'member'],
                ['name' => 'Claudia Ferreira', 'email' => 'c.ferreira@harborlog.com', 'role' => 'member'],
                ['name' => 'Amir Hosseini', 'email' => 'a.hosseini@harborlog.com', 'role' => 'member'],
                ['name' => 'Tunde Adeleke', 'email' => 't.adeleke@harborlog.com', 'role' => 'member'],
                ['name' => 'Sandra Lim', 'email' => 's.lim@harborlog.com', 'role' => 'member'],
                ['name' => 'Derek Vasquez', 'email' => 'd.vasquez@harborlog.com', 'role' => 'member'],
            ],
        ],
        [
            'name' => 'Crestline Energy Partners',
            'timezone' => 'America/Houston',
            'require_join_approval' => true,
            'owner' => ['name' => 'Patricia Drummond', 'email' => 'p.drummond@crestlineenergy.com'],
            'members' => [
                ['name' => 'Nathan Cole', 'email' => 'n.cole@crestlineenergy.com', 'role' => 'admin'],
                ['name' => 'Olga Sorokina', 'email' => 'o.sorokina@crestlineenergy.com', 'role' => 'member'],
                ['name' => 'Kwame Asante', 'email' => 'k.asante@crestlineenergy.com', 'role' => 'member'],
                ['name' => 'Jackie Tran', 'email' => 'j.tran@crestlineenergy.com', 'role' => 'member'],
                ['name' => 'Miguel Álvarez', 'email' => 'm.alvarez@crestlineenergy.com', 'role' => 'member'],
                ['name' => 'Rania Ibrahim', 'email' => 'r.ibrahim@crestlineenergy.com', 'role' => 'member'],
            ],
        ],
        [
            'name' => 'Urban Realty Group',
            'timezone' => 'America/Phoenix',
            'require_join_approval' => false,
            'owner' => ['name' => 'Linda Park', 'email' => 'linda.park@urbanrealty.com'],
            'members' => [
                ['name' => 'Craig Summers', 'email' => 'c.summers@urbanrealty.com', 'role' => 'admin'],
                ['name' => 'Diane O\'Brien', 'email' => 'd.obrien@urbanrealty.com', 'role' => 'member'],
                ['name' => 'Moses Banda', 'email' => 'm.banda@urbanrealty.com', 'role' => 'member'],
                ['name' => 'Elena Popova', 'email' => 'e.popova@urbanrealty.com', 'role' => 'member'],
                ['name' => 'Jerome Williams', 'email' => 'j.williams@urbanrealty.com', 'role' => 'member'],
                ['name' => 'Sophia Greco', 'email' => 's.greco@urbanrealty.com', 'role' => 'member'],
            ],
        ],
    ];

    public function run(): void
    {
        $password = Hash::make('password');

        foreach ($this->organizations as $orgData) {
            $org = Organization::firstOrCreate([
                'slug' => Str::slug($orgData['name']),
            ], [
                'name' => $orgData['name'],
                'timezone' => $orgData['timezone'],
                'locale' => 'en',
                'require_join_approval' => \Illuminate\Support\Facades\DB::raw($orgData['require_join_approval'] ? 'true' : 'false'),
            ]);

            // Create owner
            $owner = User::firstOrCreate([
                'email' => $orgData['owner']['email'],
            ], [
                'name' => $orgData['owner']['name'],
                'email_verified_at' => now(),
                'password' => $password,
                'current_organization_id' => $org->id,
            ]);

            $org->memberships()->firstOrCreate([
                'user_id' => $owner->id,
            ], [
                'role' => 'owner',
            ]);

            // Create members
            foreach ($orgData['members'] as $memberData) {
                $user = User::firstOrCreate([
                    'email' => $memberData['email'],
                ], [
                    'name' => $memberData['name'],
                    'email_verified_at' => now(),
                    'password' => $password,
                    'current_organization_id' => $org->id,
                ]);

                $org->memberships()->firstOrCreate([
                    'user_id' => $user->id,
                ], [
                    'role' => $memberData['role'],
                ]);
            }

            if ($org->wasRecentlyCreated) {
                // Create 10 to 20 additional random members for high scale dataset
                $extraMembersCount = rand(10, 20);
                for ($i = 0; $i < $extraMembersCount; $i++) {
                    $user = User::factory()->create([
                        'current_organization_id' => $org->id,
                    ]);
                    $org->memberships()->create([
                        'user_id' => $user->id,
                        'role' => fake()->randomElement([MemberRole::Admin, MemberRole::Member, MemberRole::Member]),
                    ]);
                }

                // Create 3 to 8 invitations
                $invitationsCount = rand(3, 8);
                for ($i = 0; $i < $invitationsCount; $i++) {
                    Invitation::factory()->create([
                        'organization_id' => $org->id,
                    ]);
                }

                // Create 2 to 6 join requests
                $joinRequestsCount = rand(2, 6);
                for ($i = 0; $i < $joinRequestsCount; $i++) {
                    $randomUser = User::factory()->create();
                    JoinRequest::factory()->create([
                        'user_id' => $randomUser->id,
                        'organization_id' => $org->id,
                    ]);
                }
            }
        }

        // Create a known demo admin user
        $demoOrg = Organization::first();
        if ($demoOrg) {
            $demoUser = User::firstOrCreate([
                'email' => 'admin@tracepro.dev',
            ], [
                'name' => 'Admin Demo',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'current_organization_id' => $demoOrg->id,
            ]);
            $demoOrg->memberships()->firstOrCreate([
                'user_id' => $demoUser->id,
            ], [
                'role' => 'owner',
            ]);
        }
    }
}
