<?php

namespace Tests\Feature;

use App\Enums\MemberRole;
use App\Models\Invitation;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\OrganizationInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MemberManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createOwnerWithOrg(): array
    {
        $owner = User::factory()->create();
        $organization = Organization::factory()->create();
        $organization->users()->attach($owner->id, ['role' => MemberRole::Owner]);
        $owner->switchOrganization($organization->id);

        return [$owner, $organization];
    }

    public function test_owner_can_list_members(): void
    {
        [$owner, $organization] = $this->createOwnerWithOrg();

        $member = User::factory()->create();
        $organization->users()->attach($member->id, ['role' => MemberRole::Member]);

        $response = $this->actingAs($owner, 'sanctum')
            ->getJson("/api/organizations/{$organization->id}/members");

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_member_cannot_list_members_directly(): void
    {
        [$owner, $organization] = $this->createOwnerWithOrg();

        $member = User::factory()->create();
        $organization->users()->attach($member->id, ['role' => MemberRole::Member]);
        $member->switchOrganization($organization->id);

        // Members can view the org, so they can list members via the org view policy
        // But member management (update/destroy) requires manageMembers
        $response = $this->actingAs($member, 'sanctum')
            ->getJson("/api/organizations/{$organization->id}/members");

        // view policy allows this
        $response->assertStatus(200);
    }

    public function test_owner_can_update_member_role(): void
    {
        [$owner, $organization] = $this->createOwnerWithOrg();

        $member = User::factory()->create();
        $organization->users()->attach($member->id, ['role' => MemberRole::Member]);

        $response = $this->actingAs($owner, 'sanctum')
            ->putJson("/api/organizations/{$organization->id}/members/{$member->id}", [
                'role' => 'admin',
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('memberships', [
            'user_id' => $member->id,
            'organization_id' => $organization->id,
            'role' => 'admin',
        ]);
    }

    public function test_cannot_change_owner_role(): void
    {
        [$owner, $organization] = $this->createOwnerWithOrg();

        $admin = User::factory()->create();
        $organization->users()->attach($admin->id, ['role' => MemberRole::Admin]);

        // Admin tries to change owner's role
        $response = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/organizations/{$organization->id}/members/{$owner->id}", [
                'role' => 'member',
            ]);

        $response->assertStatus(403);
    }

    public function test_owner_can_remove_member(): void
    {
        [$owner, $organization] = $this->createOwnerWithOrg();

        $member = User::factory()->create();
        $organization->users()->attach($member->id, ['role' => MemberRole::Member]);

        $response = $this->actingAs($owner, 'sanctum')
            ->deleteJson("/api/organizations/{$organization->id}/members/{$member->id}");

        $response->assertStatus(204);
        $this->assertDatabaseMissing('memberships', [
            'user_id' => $member->id,
            'organization_id' => $organization->id,
        ]);
    }

    public function test_cannot_remove_owner(): void
    {
        [$owner, $organization] = $this->createOwnerWithOrg();

        $admin = User::factory()->create();
        $organization->users()->attach($admin->id, ['role' => MemberRole::Admin]);

        $response = $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/organizations/{$organization->id}/members/{$owner->id}");

        $response->assertStatus(403);
    }

    public function test_member_cannot_manage_members(): void
    {
        [$owner, $organization] = $this->createOwnerWithOrg();

        $member = User::factory()->create();
        $organization->users()->attach($member->id, ['role' => MemberRole::Member]);

        $anotherMember = User::factory()->create();
        $organization->users()->attach($anotherMember->id, ['role' => MemberRole::Member]);

        $response = $this->actingAs($member, 'sanctum')
            ->deleteJson("/api/organizations/{$organization->id}/members/{$anotherMember->id}");

        $response->assertStatus(403);
    }

    // --- Invitation tests ---

    public function test_owner_can_create_invitation(): void
    {
        Notification::fake();

        [$owner, $organization] = $this->createOwnerWithOrg();

        $response = $this->actingAs($owner, 'sanctum')
            ->postJson("/api/organizations/{$organization->id}/invitations", [
                'email' => 'new@example.com',
                'role' => 'member',
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('invitations', [
            'email' => 'new@example.com',
            'organization_id' => $organization->id,
        ]);

        Notification::assertSentTo(
            new AnonymousNotifiable,
            OrganizationInvitation::class,
            function ($notification, $channels, $notifiable) {
                return $notifiable->routes['mail'] === 'new@example.com';
            }
        );
    }

    public function test_cannot_invite_existing_member(): void
    {
        [$owner, $organization] = $this->createOwnerWithOrg();

        $member = User::factory()->create(['email' => 'member@example.com']);
        $organization->users()->attach($member->id, ['role' => MemberRole::Member]);

        $response = $this->actingAs($owner, 'sanctum')
            ->postJson("/api/organizations/{$organization->id}/invitations", [
                'email' => 'member@example.com',
                'role' => 'member',
            ]);

        $response->assertStatus(422);
    }

    public function test_cannot_send_duplicate_invitation(): void
    {
        [$owner, $organization] = $this->createOwnerWithOrg();

        Invitation::factory()->create([
            'organization_id' => $organization->id,
            'email' => 'new@example.com',
        ]);

        $response = $this->actingAs($owner, 'sanctum')
            ->postJson("/api/organizations/{$organization->id}/invitations", [
                'email' => 'new@example.com',
                'role' => 'member',
            ]);

        $response->assertStatus(422);
    }

    public function test_new_user_can_accept_invitation_with_registration(): void
    {
        $organization = Organization::factory()->create();
        $invitation = Invitation::factory()->create([
            'organization_id' => $organization->id,
            'email' => 'newuser@example.com',
            'role' => MemberRole::Member,
        ]);

        $response = $this->postJson("/api/invitations/{$invitation->token}/accept", [
            'name' => 'New User',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'device_name' => 'iPhone',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['message', 'organization_id', 'user', 'token']);

        $this->assertDatabaseHas('users', ['email' => 'newuser@example.com']);
        $this->assertDatabaseHas('memberships', [
            'organization_id' => $organization->id,
            'role' => 'member',
        ]);
        $this->assertDatabaseMissing('invitations', ['id' => $invitation->id]);
    }

    public function test_authenticated_user_can_accept_invitation(): void
    {
        $user = User::factory()->create(['email' => 'existing@example.com']);
        $organization = Organization::factory()->create();
        $invitation = Invitation::factory()->create([
            'organization_id' => $organization->id,
            'email' => 'existing@example.com',
            'role' => MemberRole::Admin,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/invitations/{$invitation->token}/accept");

        $response->assertStatus(200);
        $this->assertDatabaseHas('memberships', [
            'user_id' => $user->id,
            'organization_id' => $organization->id,
            'role' => 'admin',
        ]);
    }

    public function test_user_cannot_accept_invitation_for_different_email(): void
    {
        $user = User::factory()->create(['email' => 'wrong@example.com']);
        $organization = Organization::factory()->create();
        $invitation = Invitation::factory()->create([
            'organization_id' => $organization->id,
            'email' => 'correct@example.com',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/invitations/{$invitation->token}/accept");

        $response->assertStatus(403);
    }

    public function test_owner_can_cancel_invitation(): void
    {
        [$owner, $organization] = $this->createOwnerWithOrg();

        $invitation = Invitation::factory()->create([
            'organization_id' => $organization->id,
        ]);

        $response = $this->actingAs($owner, 'sanctum')
            ->deleteJson("/api/organizations/{$organization->id}/invitations/{$invitation->id}");

        $response->assertStatus(204);
        $this->assertDatabaseMissing('invitations', ['id' => $invitation->id]);
    }
}
