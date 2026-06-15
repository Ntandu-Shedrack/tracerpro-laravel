<?php

namespace Tests\Feature;

use App\Enums\MemberRole;
use App\Models\Category;
use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    private function createSetup(): array
    {
        $user = User::factory()->create();
        $organization = Organization::factory()->create();
        $organization->users()->attach($user->id, ['role' => MemberRole::Owner]);
        $user->switchOrganization($organization->id);
        $project = Project::factory()->create(['organization_id' => $organization->id]);

        return [$user, $organization, $project];
    }

    public function test_user_can_list_categories_for_project(): void
    {
        [$user, $organization, $project] = $this->createSetup();

        Category::factory()->count(3)->create(['project_id' => $project->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/projects/{$project->id}/categories");

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_user_can_create_category(): void
    {
        [$user, $organization, $project] = $this->createSetup();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/categories", [
                'name' => 'Electronics',
                'description' => 'Electronic devices',
                'attributes' => ['brand', 'model'],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Electronics');

        $this->assertDatabaseHas('categories', [
            'project_id' => $project->id,
            'name' => 'Electronics',
        ]);
    }

    public function test_user_can_update_category(): void
    {
        [$user, $organization, $project] = $this->createSetup();
        $category = Category::factory()->create(['project_id' => $project->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/projects/{$project->id}/categories/{$category->id}", [
                'name' => 'Updated Category',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Updated Category');
    }

    public function test_user_can_delete_category(): void
    {
        [$user, $organization, $project] = $this->createSetup();
        $category = Category::factory()->create(['project_id' => $project->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/projects/{$project->id}/categories/{$category->id}");

        $response->assertStatus(204);
    }

    public function test_user_cannot_access_categories_of_another_organizations_project(): void
    {
        [$user, $organization, $project] = $this->createSetup();

        // Create a project in a different org
        $otherProject = Project::factory()->create();
        Category::factory()->create(['project_id' => $otherProject->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/projects/{$otherProject->id}/categories");

        $response->assertStatus(403);
    }

    public function test_categories_can_be_searched(): void
    {
        [$user, $organization, $project] = $this->createSetup();

        Category::factory()->create(['project_id' => $project->id, 'name' => 'Laptops']);
        Category::factory()->create(['project_id' => $project->id, 'name' => 'Monitors']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/projects/{$project->id}/categories?search=Laptop");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }
}
