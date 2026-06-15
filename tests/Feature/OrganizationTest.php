<?php

namespace Tests\Feature;

use App\Enums\MemberRole;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithOrganization(MemberRole $role = MemberRole::Owner): array
    {
        $user = User::factory()->create();
        $organization = Organization::factory()->create();
        $organization->users()->attach($user->id, ['role' => $role]);
        $user->switchOrganization($organization->id);

        return [$user, $organization];
    }

    public function test_user_can_list_their_organizations(): void
    {
        [$user, $organization] = $this->createUserWithOrganization();

        // Create another org the user does NOT belong to
        Organization::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/organizations');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_user_can_create_organization(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/organizations', [
                'name' => 'New Organization',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'New Organization')
            ->assertJsonPath('data.slug', 'new-organization');

        $this->assertDatabaseHas('memberships', [
            'user_id' => $user->id,
            'role' => 'owner',
        ]);
    }

    public function test_organization_name_must_be_unique(): void
    {
        $user = User::factory()->create();
        Organization::factory()->create(['name' => 'Existing Org']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/organizations', [
                'name' => 'Existing Org',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    public function test_owner_can_update_organization(): void
    {
        [$user, $organization] = $this->createUserWithOrganization(MemberRole::Owner);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/organizations/{$organization->id}", [
                'name' => 'Updated Name',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Updated Name');
    }

    public function test_member_cannot_update_organization(): void
    {
        [$user, $organization] = $this->createUserWithOrganization(MemberRole::Member);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/organizations/{$organization->id}", [
                'name' => 'Updated Name',
            ]);

        $response->assertStatus(403);
    }

    public function test_owner_can_delete_organization(): void
    {
        [$user, $organization] = $this->createUserWithOrganization(MemberRole::Owner);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/organizations/{$organization->id}");

        $response->assertStatus(204);
        $this->assertDatabaseMissing('organizations', ['id' => $organization->id]);
    }

    public function test_admin_cannot_delete_organization(): void
    {
        [$user, $organization] = $this->createUserWithOrganization(MemberRole::Admin);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/organizations/{$organization->id}");

        $response->assertStatus(403);
    }

    public function test_non_member_cannot_view_organization(): void
    {
        $user = User::factory()->create();
        $organization = Organization::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/organizations/{$organization->id}");

        $response->assertStatus(403);
    }

    public function test_user_can_switch_organization(): void
    {
        [$user, $org1] = $this->createUserWithOrganization();
        $org2 = Organization::factory()->create();
        $org2->users()->attach($user->id, ['role' => 'member']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/organizations/{$org2->id}/switch");

        $response->assertStatus(200);
        $this->assertEquals($org2->id, $user->fresh()->current_organization_id);
    }

    public function test_user_cannot_switch_to_unrelated_organization(): void
    {
        [$user, $organization] = $this->createUserWithOrganization();
        $otherOrg = Organization::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/organizations/{$otherOrg->id}/switch");

        $response->assertStatus(403);
    }
}
