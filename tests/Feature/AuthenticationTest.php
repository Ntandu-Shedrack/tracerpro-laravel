<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'device_name' => 'iPhone',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'user' => ['id', 'name', 'email'],
                'token',
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com',
            'name' => 'John Doe',
        ]);
    }

    public function test_user_can_register_without_device_name(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'John Doe Without Device',
            'email' => 'john_no_device@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], [
            'User-Agent' => 'Test-Agent-Header',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'user' => ['id', 'name', 'email'],
                'token',
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'john_no_device@example.com',
        ]);
    }

    public function test_user_can_login(): void
    {
        User::factory()->create([
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'john@example.com',
            'password' => 'password123',
            'device_name' => 'iPhone',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'user' => ['id', 'name', 'email'],
                'token',
            ]);
    }

    public function test_user_can_login_without_device_name(): void
    {
        User::factory()->create([
            'email' => 'john_no_device_login@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'john_no_device_login@example.com',
            'password' => 'password123',
        ], [
            'User-Agent' => 'Test-Agent-Header',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'user' => ['id', 'name', 'email'],
                'token',
            ]);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'john@example.com',
            'password' => 'wrong-password',
            'device_name' => 'iPhone',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_authenticated_user_can_access_user_endpoint(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/user');

        $response->assertStatus(200)
            ->assertJson([
                'id' => $user->id,
                'email' => $user->email,
            ]);
    }

    public function test_unauthenticated_user_cannot_access_protected_route(): void
    {
        $response = $this->getJson('/api/user');

        $response->assertStatus(401);
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/logout');

        $response->assertStatus(200)
            ->assertJson(['message' => 'Successfully logged out.']);

        // Verify all tokens are deleted
        $this->assertEquals(0, $user->tokens()->count());
    }

    public function test_user_can_list_tokens(): void
    {
        $user = User::factory()->create();

        // Create multiple tokens
        $user->createToken('iPhone');
        $user->createToken('iPad');

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/tokens');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'tokens' => [
                    '*' => ['id', 'name', 'created_at'],
                ],
            ]);

        // Verify we get at least the 2 tokens we created
        $this->assertGreaterThanOrEqual(2, count($response->json('tokens')));
    }

    public function test_user_can_revoke_specific_token(): void
    {
        $user = User::factory()->create();

        $token1 = $user->createToken('iPhone');
        $token2 = $user->createToken('iPad');

        $countBefore = $user->tokens()->count();

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/tokens/{$token1->accessToken->id}");

        $response->assertStatus(200);

        $countAfter = $user->fresh()->tokens()->count();
        $this->assertEquals($countBefore - 1, $countAfter);
    }

    public function test_user_can_revoke_current_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('iPhone')->plainTextToken;

        $response = $this->withToken($token)
            ->deleteJson('/api/tokens/current');

        $response->assertStatus(200);

        // Token should be deleted
        $this->assertEquals(0, $user->tokens()->count());
    }

    public function test_token_authentication_works(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('Test Device')->plainTextToken;

        $response = $this->withToken($token)
            ->getJson('/api/user');

        $response->assertStatus(200)
            ->assertJson(['id' => $user->id]);
    }

    public function test_invalid_token_is_rejected(): void
    {
        $response = $this->withToken('invalid-token')
            ->getJson('/api/user');

        $response->assertStatus(401);
    }

    public function test_bearer_token_can_be_used_for_authentication(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('Test Device')->plainTextToken;

        $response = $this->getJson('/api/user', [
            'Authorization' => "Bearer {$token}",
        ]);

        $response->assertStatus(200)
            ->assertJson(['id' => $user->id]);
    }

    public function test_forgot_password_sends_reset_link_email_to_valid_user(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'jane@example.com',
        ]);

        $response = $this->postJson('/api/forgot-password', [
            'email' => 'jane@example.com',
        ]);

        $response->assertStatus(200)
            ->assertJson(['message' => __(Password::RESET_LINK_SENT)]);

        Notification::assertSentTo(
            $user,
            ResetPassword::class,
            function ($notification, $channels) use ($user) {
                $url = $notification->toMail($user)->actionUrl;
                $this->assertStringContainsString(config('app.frontend_url'), $url);
                $this->assertStringContainsString('/reset-password?token=', $url);
                $this->assertStringContainsString('email='.urlencode($user->email), $url);

                return true;
            }
        );
    }

    public function test_forgot_password_fails_for_non_existent_user(): void
    {
        $response = $this->postJson('/api/forgot-password', [
            'email' => 'nonexistent@example.com',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_user_can_reset_password_with_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'jane@example.com',
            'password' => Hash::make('oldpassword'),
        ]);

        $token = Password::broker()->createToken($user);

        $response = $this->postJson('/api/reset-password', [
            'token' => $token,
            'email' => 'jane@example.com',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertStatus(200)
            ->assertJson(['message' => __(Password::PASSWORD_RESET)]);

        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
    }

    public function test_user_cannot_reset_password_with_invalid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'jane@example.com',
            'password' => Hash::make('oldpassword'),
        ]);

        $response = $this->postJson('/api/reset-password', [
            'token' => 'invalid-token',
            'email' => 'jane@example.com',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');

        $this->assertTrue(Hash::check('oldpassword', $user->fresh()->password));
    }
}
