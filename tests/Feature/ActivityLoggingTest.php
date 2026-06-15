<?php

namespace Tests\Feature;

use App\Enums\MemberRole;
use App\Models\Activity;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLoggingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create default user, organization, project, and category setup.
     *
     * @return array{User, Organization, Project, Category}
     */
    private function createSetup(): array
    {
        $user = User::factory()->create();
        $organization = Organization::factory()->create();
        $organization->users()->attach($user->id, ['role' => MemberRole::Owner]);
        $user->switchOrganization($organization->id);
        $project = Project::factory()->create(['organization_id' => $organization->id]);
        $category = Category::factory()->create(['project_id' => $project->id]);

        return [$user, $organization, $project, $category];
    }

    public function test_creating_project_automatically_creates_activity_log(): void
    {
        [$user, $organization] = $this->createSetup();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/projects', [
                'name' => 'New Awesome Project',
                'description' => 'Test description',
            ]);

        $response->assertStatus(201);
        $projectId = $response->json('data.id');

        $this->assertDatabaseHas('activities', [
            'project_id' => $projectId,
            'user_id' => $user->id,
            'entity_type' => 'project',
            'entity_id' => (string) $projectId,
            'entity_name' => 'New Awesome Project',
            'action' => 'created',
        ]);
    }

    public function test_updating_project_automatically_creates_activity_log_with_diff(): void
    {
        [$user, $organization, $project] = $this->createSetup();

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/projects/{$project->id}", [
                'name' => 'Updated Project Name',
                'description' => 'Updated description',
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('activities', [
            'project_id' => $project->id,
            'user_id' => $user->id,
            'entity_type' => 'project',
            'entity_id' => (string) $project->id,
            'action' => 'updated',
        ]);

        $activity = Activity::where('project_id', $project->id)
            ->where('action', 'updated')
            ->first();

        $this->assertNotNull($activity);
        $this->assertEquals($project->name, $activity->changes['before']['name']);
        $this->assertEquals('Updated Project Name', $activity->changes['after']['name']);
    }

    public function test_deleting_project_cascade_deletes_activities(): void
    {
        [$user, $organization, $project] = $this->createSetup();

        // Project was created, category was created, both generate activity logs.
        $this->assertGreaterThan(0, $project->activities()->count());

        // Now delete project
        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/projects/{$project->id}");

        $response->assertStatus(204);

        // All activities for this project should be deleted via cascade
        $this->assertDatabaseMissing('activities', ['project_id' => $project->id]);
    }

    public function test_creating_category_automatically_creates_activity_log(): void
    {
        [$user, $organization, $project] = $this->createSetup();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/categories", [
                'name' => 'IT Hardware',
                'description' => 'Category for IT components',
                'attributes' => [['name' => 'serial', 'label' => 'Serial No', 'type' => 'string', 'required' => true]],
            ]);

        $response->assertStatus(201);
        $categoryId = $response->json('data.id');

        $this->assertDatabaseHas('activities', [
            'project_id' => $project->id,
            'user_id' => $user->id,
            'entity_type' => 'category',
            'entity_id' => $categoryId,
            'entity_name' => 'IT Hardware',
            'action' => 'created',
        ]);
    }

    public function test_updating_category_records_diff(): void
    {
        [$user, $organization, $project, $category] = $this->createSetup();

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/projects/{$project->id}/categories/{$category->id}", [
                'name' => 'Updated Category Name',
                'attributes' => [['name' => 'ram', 'label' => 'RAM Capacity', 'type' => 'string', 'required' => false]],
            ]);

        $response->assertStatus(200);

        $activity = Activity::where('project_id', $project->id)
            ->where('entity_type', 'category')
            ->where('action', 'updated')
            ->first();

        $this->assertNotNull($activity);
        $this->assertEquals($category->name, $activity->changes['before']['name']);
        $this->assertEquals('Updated Category Name', $activity->changes['after']['name']);

        // Assert JSON structures in array attributes
        $this->assertStringContainsString('ram', $activity->changes['after']['attributes']);
    }

    public function test_deleting_category_records_deleted_activity(): void
    {
        [$user, $organization, $project, $category] = $this->createSetup();

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/projects/{$project->id}/categories/{$category->id}");

        $response->assertStatus(204);

        $this->assertDatabaseHas('activities', [
            'project_id' => $project->id,
            'user_id' => $user->id,
            'entity_type' => 'category',
            'entity_id' => $category->id,
            'entity_name' => $category->name,
            'action' => 'deleted',
        ]);
    }

    public function test_creating_asset_creates_activity_log(): void
    {
        [$user, $organization, $project, $category] = $this->createSetup();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/assets", [
                'barcode' => 'Office-Asset-Barcode',
                'category_id' => $category->id,
                'values' => ['brand' => 'Dell'],
            ]);

        $response->assertStatus(201);
        $assetId = $response->json('data.id');

        $this->assertDatabaseHas('activities', [
            'project_id' => $project->id,
            'user_id' => $user->id,
            'entity_type' => 'asset',
            'entity_id' => $assetId,
            'entity_name' => 'Office-Asset-Barcode',
            'action' => 'created',
        ]);
    }

    public function test_updating_asset_records_diff(): void
    {
        [$user, $organization, $project, $category] = $this->createSetup();
        $asset = Asset::factory()->create([
            'project_id' => $project->id,
            'category_id' => $category->id,
            'barcode' => 'HP-Asset-Barcode',
            'values' => ['brand' => 'HP'],
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/projects/{$project->id}/assets/{$asset->id}", [
                'barcode' => 'HP-Updated-Barcode',
                'category_id' => $category->id,
                'values' => ['brand' => 'HP M2'],
            ]);

        $response->assertStatus(200);

        $activity = Activity::where('project_id', $project->id)
            ->where('entity_type', 'asset')
            ->where('action', 'updated')
            ->first();

        $this->assertNotNull($activity);
        $this->assertEquals($asset->barcode, $activity->changes['before']['barcode']);
        $this->assertEquals('HP-Updated-Barcode', $activity->changes['after']['barcode']);
        $this->assertStringContainsString('HP M2', $activity->changes['after']['values']);
    }

    public function test_deleting_asset_records_deleted_activity(): void
    {
        [$user, $organization, $project, $category] = $this->createSetup();
        $asset = Asset::factory()->create([
            'project_id' => $project->id,
            'category_id' => $category->id,
            'barcode' => 'Delete-Me-Barcode',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/projects/{$project->id}/assets/{$asset->id}");

        $response->assertStatus(204);

        $this->assertDatabaseHas('activities', [
            'project_id' => $project->id,
            'user_id' => $user->id,
            'entity_type' => 'asset',
            'entity_id' => $asset->id,
            'entity_name' => $asset->barcode,
            'action' => 'deleted',
        ]);
    }

    public function test_activities_endpoint_returns_user_name(): void
    {
        [$user, $organization, $project] = $this->createSetup();

        // Trigger an activity
        $responseCreate = $this->actingAs($user, 'sanctum')
            ->postJson('/api/projects', [
                'name' => 'Second Project',
            ]);
        $newProjectId = $responseCreate->json('data.id');

        // Fetch activities
        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/projects/{$newProjectId}/activities");

        $response->assertStatus(200)
            ->assertJsonPath('data.0.user_name', $user->name);
    }
}
