<?php

namespace Tests\Feature;

use App\Models\JoinRequest;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnboardingJoinRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_suggested_organizations_includes_require_approval_and_status()
    {
        $user = User::factory()->create(['email' => 'employee@acme.com']);

        // Seed matching org users to make them "suggested"
        $org1 = Organization::factory()->create(['name' => 'Acme Auto', 'require_join_approval' => false]);
        $org2 = Organization::factory()->create(['name' => 'Acme Approval', 'require_join_approval' => true]);

        $emp1 = User::factory()->create(['email' => 'admin1@acme.com']);
        $emp2 = User::factory()->create(['email' => 'admin2@acme.com']);

        $org1->users()->attach($emp1->id, ['role' => 'owner']);
        $org2->users()->attach($emp2->id, ['role' => 'owner']);

        // Retrieve suggested
        $response = $this->actingAs($user, 'sanctum')->getJson('/api/organizations/suggested');

        $response->assertStatus(200)
            ->assertJsonCount(2)
            ->assertJsonFragment(['name' => 'Acme Auto', 'require_join_approval' => false, 'join_request_status' => null])
            ->assertJsonFragment(['name' => 'Acme Approval', 'require_join_approval' => true, 'join_request_status' => null]);
    }

    public function test_user_can_join_auto_org_directly()
    {
        $user = User::factory()->create(['email' => 'employee@acme.com']);
        $org = Organization::factory()->create(['require_join_approval' => false]);
        $admin = User::factory()->create(['email' => 'admin@acme.com']);
        $org->users()->attach($admin->id, ['role' => 'owner']);

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/organizations/{$org->id}/join");

        $response->assertStatus(200);
        $this->assertDatabaseHas('memberships', [
            'user_id' => $user->id,
            'organization_id' => $org->id,
            'role' => 'member',
        ]);
    }

    public function test_user_requesting_join_requires_approval()
    {
        $user = User::factory()->create(['email' => 'employee@acme.com']);
        $org = Organization::factory()->create(['require_join_approval' => true]);
        $admin = User::factory()->create(['email' => 'admin@acme.com']);
        $org->users()->attach($admin->id, ['role' => 'owner']);

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/organizations/{$org->id}/join");

        $response->assertStatus(201)
            ->assertJsonPath('status', 'pending');

        $this->assertDatabaseHas('join_requests', [
            'user_id' => $user->id,
            'organization_id' => $org->id,
            'status' => 'pending',
        ]);
    }

    public function test_admin_can_approve_join_request()
    {
        $admin = User::factory()->create();
        $org = Organization::factory()->create();
        $org->users()->attach($admin->id, ['role' => 'admin']);

        $user = User::factory()->create();
        $request = JoinRequest::create([
            'user_id' => $user->id,
            'organization_id' => $org->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin, 'sanctum')->postJson("/api/join-requests/{$request->id}/approve");

        $response->assertStatus(200);
        $this->assertEquals('approved', $request->fresh()->status);
        $this->assertDatabaseHas('memberships', [
            'user_id' => $user->id,
            'organization_id' => $org->id,
        ]);
    }
}
