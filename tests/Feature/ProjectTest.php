<?php

namespace Tests\Feature;

use App\Enums\MemberRole;
use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    private function createAuthenticatedUser(): array
    {
        $user = User::factory()->create();
        $organization = Organization::factory()->create();
        $organization->users()->attach($user->id, ['role' => MemberRole::Owner]);
        $user->switchOrganization($organization->id);

        return [$user, $organization];
    }

    public function test_user_can_list_projects_in_current_organization(): void
    {
        [$user, $organization] = $this->createAuthenticatedUser();

        Project::factory()->count(3)->create(['organization_id' => $organization->id]);

        // Project in another org — should not appear
        Project::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/projects');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_user_can_create_project(): void
    {
        [$user, $organization] = $this->createAuthenticatedUser();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/projects', [
                'name' => 'Test Project',
                'description' => 'A test project',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Test Project')
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('projects', [
            'organization_id' => $organization->id,
            'name' => 'Test Project',
        ]);
    }

    public function test_user_can_update_project(): void
    {
        [$user, $organization] = $this->createAuthenticatedUser();
        $project = Project::factory()->create(['organization_id' => $organization->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/projects/{$project->id}", [
                'name' => 'Updated Project',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Updated Project');
    }

    public function test_user_can_delete_project(): void
    {
        [$user, $organization] = $this->createAuthenticatedUser();
        $project = Project::factory()->create(['organization_id' => $organization->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/projects/{$project->id}");

        $response->assertStatus(204);
        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_user_cannot_access_project_from_another_organization(): void
    {
        [$user, $organization] = $this->createAuthenticatedUser();
        $otherProject = Project::factory()->create(); // different org

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/projects/{$otherProject->id}");

        $response->assertStatus(403);
    }

    public function test_user_without_organization_cannot_list_projects(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/projects');

        $response->assertStatus(403);
    }

    public function test_projects_can_be_filtered_by_status(): void
    {
        [$user, $organization] = $this->createAuthenticatedUser();

        Project::factory()->create(['organization_id' => $organization->id, 'status' => 'active']);
        Project::factory()->create(['organization_id' => $organization->id, 'status' => 'on-hold']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/projects?status=active');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_projects_can_be_searched(): void
    {
        [$user, $organization] = $this->createAuthenticatedUser();

        Project::factory()->create([
            'organization_id' => $organization->id,
            'name' => 'Asset Tracking System',
        ]);
        Project::factory()->create([
            'organization_id' => $organization->id,
            'name' => 'Vehicle Fleet',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/projects?search=Asset');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_user_can_list_projects_by_passing_active_organization_header(): void
    {
        $user = User::factory()->create();
        $organization = Organization::factory()->create();
        $organization->users()->attach($user->id, ['role' => MemberRole::Owner]);

        // Ensure user has NO active organization in database initially
        $user->forceFill(['current_organization_id' => null])->save();

        Project::factory()->count(2)->create(['organization_id' => $organization->id]);

        // Request without header should fail with 403
        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/projects');
        $response->assertStatus(403);

        // Request with X-Active-Organization header should succeed and switch context
        $responseWithHeader = $this->actingAs($user, 'sanctum')
            ->getJson('/api/projects', [
                'X-Active-Organization' => (string) $organization->id,
            ]);

        $responseWithHeader->assertStatus(200)
            ->assertJsonCount(2, 'data');

        $this->assertEquals($organization->id, $user->fresh()->current_organization_id);
    }
}
