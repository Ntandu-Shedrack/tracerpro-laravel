<?php

namespace Tests\Feature;

use App\Enums\MemberRole;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AssetTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_user_can_list_assets_for_project(): void
    {
        [$user, $organization, $project, $category] = $this->createSetup();

        Asset::factory()->count(3)->create([
            'project_id' => $project->id,
            'category_id' => $category->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/projects/{$project->id}/assets");

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_user_can_create_asset(): void
    {
        [$user, $organization, $project, $category] = $this->createSetup();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/assets", [
                'barcode' => 'BARCODE123',
                'category_id' => $category->id,
                'values' => ['serial' => 'ABC123'],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.barcode', 'BARCODE123');

        $this->assertDatabaseHas('assets', [
            'project_id' => $project->id,
            'barcode' => 'BARCODE123',
        ]);
    }

    public function test_user_can_update_asset(): void
    {
        [$user, $organization, $project, $category] = $this->createSetup();
        $asset = Asset::factory()->create([
            'project_id' => $project->id,
            'category_id' => $category->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/projects/{$project->id}/assets/{$asset->id}", [
                'barcode' => 'BARCODE-UPDATED',
                'category_id' => $category->id,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.barcode', 'BARCODE-UPDATED');
    }

    public function test_user_can_delete_asset(): void
    {
        [$user, $organization, $project, $category] = $this->createSetup();
        $asset = Asset::factory()->create([
            'project_id' => $project->id,
            'category_id' => $category->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/projects/{$project->id}/assets/{$asset->id}");

        $response->assertStatus(204);
    }

    public function test_user_cannot_access_assets_from_another_organization(): void
    {
        [$user, $organization, $project, $category] = $this->createSetup();

        $otherProject = Project::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/projects/{$otherProject->id}/assets");

        $response->assertStatus(403);
    }

    public function test_assets_can_be_filtered_by_category(): void
    {
        [$user, $organization, $project, $category] = $this->createSetup();
        $category2 = Category::factory()->create(['project_id' => $project->id]);

        Asset::factory()->count(2)->create([
            'project_id' => $project->id,
            'category_id' => $category->id,
        ]);
        Asset::factory()->create([
            'project_id' => $project->id,
            'category_id' => $category2->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/projects/{$project->id}/assets?category_id={$category->id}");

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_assets_can_be_searched(): void
    {
        [$user, $organization, $project, $category] = $this->createSetup();

        Asset::factory()->create([
            'project_id' => $project->id,
            'category_id' => $category->id,
            'barcode' => 'BARCODE-XYZ-123',
        ]);
        Asset::factory()->create([
            'project_id' => $project->id,
            'category_id' => $category->id,
            'barcode' => 'BARCODE-ABC-999',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/projects/{$project->id}/assets?search=XYZ");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_user_can_import_assets_via_csv(): void
    {
        [$user, $organization, $project, $category] = $this->createSetup();

        $category->update(['name' => 'Electronics', 'attributes' => ['serial_no']]);

        $csvContent = "barcode,category,serial_no,location,warranty_years\n".
                      "BARCODE001,Electronics,SN12345,Office A,3\n".
                      "BARCODE002,Mobile Devices,SN99999,Office B,2\n";

        $file = UploadedFile::fake()->createWithContent('assets.csv', $csvContent);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/assets/import", [
                'file' => $file,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('imported_count', 2);

        $this->assertDatabaseHas('assets', [
            'project_id' => $project->id,
            'category_id' => $category->id,
            'barcode' => 'BARCODE001',
        ]);

        $macbook = Asset::where('barcode', 'BARCODE001')->first();
        $this->assertEquals('SN12345', $macbook->values['serial_no']);
        $this->assertEquals('Office A', $macbook->values['location']);
        $this->assertEquals('3', $macbook->values['warranty_years']);

        $newCategory = Category::where('name', 'Mobile Devices')->where('project_id', $project->id)->first();
        $this->assertNotNull($newCategory);

        $this->assertDatabaseHas('assets', [
            'project_id' => $project->id,
            'category_id' => $newCategory->id,
            'barcode' => 'BARCODE002',
        ]);

        $this->assertContains('serial_no', $category->fresh()->attributes);
        $this->assertContains('serial_no', $newCategory->attributes);
    }

    public function test_user_can_import_assets_via_json(): void
    {
        [$user, $organization, $project, $category] = $this->createSetup();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/assets/import", [
                'category_id' => $category->id,
                'assets' => [
                    [
                        'barcode' => 'JSONBARCODE001',
                        'values' => ['brand' => 'Apple', 'model' => 'MacBook Air'],
                    ],
                    [
                        'barcode' => 'JSONBARCODE002',
                        'values' => ['brand' => 'Dell', 'model' => 'Latitude'],
                    ]
                ]
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('imported_count', 2);

        $this->assertDatabaseHas('assets', [
            'project_id' => $project->id,
            'category_id' => $category->id,
            'barcode' => 'JSONBARCODE001',
        ]);

        $this->assertDatabaseHas('assets', [
            'project_id' => $project->id,
            'category_id' => $category->id,
            'barcode' => 'JSONBARCODE002',
        ]);
    }

    public function test_user_cannot_import_assets_if_unauthorized(): void
    {
        [$user, $organization, $project, $category] = $this->createSetup();
        $otherUser = User::factory()->create();

        $csvContent = "barcode,category\nBARCODE999,Electronics\n";
        $file = UploadedFile::fake()->createWithContent('assets.csv', $csvContent);

        $response = $this->actingAs($otherUser, 'sanctum')
            ->postJson("/api/projects/{$project->id}/assets/import", [
                'file' => $file,
            ]);

        $response->assertStatus(403);
    }

    public function test_import_validates_required_file(): void
    {
        [$user, $organization, $project, $category] = $this->createSetup();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/projects/{$project->id}/assets/import", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['file']);
    }
}
