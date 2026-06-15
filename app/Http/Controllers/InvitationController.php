<?php

namespace App\Http\Controllers;

use App\Http\Requests\InviteMemberRequest;
use App\Http\Resources\InvitationResource;
use App\Models\Invitation;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\OrganizationInvitation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class InvitationController extends Controller
{
    /**
     * Display a listing of pending invitations for the organization.
     */
    public function index(Organization $organization): AnonymousResourceCollection
    {
        $this->authorize('manageMembers', $organization);

        $invitations = $organization->invitations()->paginate(15);

        return InvitationResource::collection($invitations);
    }

    /**
     * Create a new invitation for the organization.
     */
    public function store(InviteMemberRequest $request, Organization $organization): JsonResponse
    {
        $this->authorize('manageMembers', $organization);

        // Check if user is already a member
        $existingMember = $organization->users()->where('email', $request->validated('email'))->exists();
        if ($existingMember) {
            return response()->json([
                'message' => 'This user is already a member of the organization.',
            ], 422);
        }

        // Check if invitation already exists
        $existingInvitation = $organization->invitations()
            ->where('email', $request->validated('email'))
            ->exists();
        if ($existingInvitation) {
            return response()->json([
                'message' => 'An invitation has already been sent to this email.',
            ], 422);
        }

        $invitation = $organization->invitations()->create([
            ...$request->validated(),
            'token' => Str::random(64),
        ]);

        Notification::route('mail', $invitation->email)
            ->notify(new OrganizationInvitation($invitation));

        return (new InvitationResource($invitation))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Cancel a pending invitation.
     */
    public function destroy(Organization $organization, Invitation $invitation): JsonResponse
    {
        $this->authorize('manageMembers', $organization);

        $invitation->delete();

        return response()->json(null, 204);
    }

    /**
     * Accept an invitation using the token.
     * Supports both existing users and new user registration.
     */
    public function accept(Request $request, string $token): JsonResponse
    {
        $invitation = Invitation::where('token', $token)->firstOrFail();

        $user = $request->user();

        // If not authenticated, require registration data
        if (! $user) {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
                'device_name' => ['nullable', 'string'],
            ]);

            // Check if the email is already registered
            $existingUser = User::where('email', $invitation->email)->first();
            if ($existingUser) {
                return response()->json([
                    'message' => 'An account with this email already exists. Please log in first and then accept the invitation.',
                ], 422);
            }

            $user = User::create([
                'name' => $validated['name'],
                'email' => $invitation->email,
                'password' => Hash::make($validated['password']),
            ]);

            $deviceName = $validated['device_name'] ?? $request->header('User-Agent') ?? 'Unknown Device';
            $tokenResult = $user->createToken($deviceName)->plainTextToken;
        } else {
            // Authenticated user must match the invitation email
            if ($user->email !== $invitation->email) {
                return response()->json([
                    'message' => 'This invitation was sent to a different email address.',
                ], 403);
            }

            $tokenResult = null;
        }

        // Add user to organization
        $user->organizations()->attach($invitation->organization_id, [
            'role' => $invitation->role->value,
        ]);

        // Auto-switch to the new organization
        $user->switchOrganization($invitation->organization_id);

        // Delete the invitation
        $invitation->delete();

        $response = [
            'message' => 'Invitation accepted successfully.',
            'organization_id' => $invitation->organization_id,
        ];

        if ($tokenResult) {
            $response['user'] = $user;
            $response['token'] = $tokenResult;
        }

        return response()->json($response);
    }

    /**
     * Get details of an invitation by token.
     */
    public function show(string $token): JsonResponse
    {
        $invitation = Invitation::where('token', $token)->firstOrFail();
        $userExists = User::where('email', $invitation->email)->exists();

        return response()->json([
            'invitation' => [
                'id' => $invitation->id,
                'email' => $invitation->email,
                'role' => $invitation->role->value,
                'organization' => [
                    'id' => $invitation->organization->id,
                    'name' => $invitation->organization->name,
                ],
            ],
            'user_exists' => $userExists,
            'organization' => [
                'name' => $invitation->organization->name,
            ],
        ]);
    }
}
