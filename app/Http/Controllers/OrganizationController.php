<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrganizationRequest;
use App\Http\Requests\UpdateOrganizationRequest;
use App\Http\Resources\OrganizationResource;
use App\Models\JoinRequest;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrganizationController extends Controller
{
    /**
     * Display a listing of organizations for the authenticated user.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Organization::class);

        $organizations = $request->user()
            ->organizations()
            ->withCount(['projects', 'users'])
            ->paginate(15);

        return OrganizationResource::collection($organizations);
    }

    /**
     * Store a newly created organization.
     */
    public function store(StoreOrganizationRequest $request): JsonResponse
    {
        $this->authorize('create', Organization::class);

        $organization = Organization::create($request->validated());

        $request->user()->organizations()->attach($organization->id, ['role' => 'owner']);

        // Auto-switch to the new organization
        $request->user()->switchOrganization($organization->id);

        return (new OrganizationResource($organization))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified organization.
     */
    public function show(Organization $organization): OrganizationResource
    {
        $this->authorize('view', $organization);

        $organization->loadCount(['projects', 'users']);

        return new OrganizationResource($organization);
    }

    /**
     * Update the specified organization.
     */
    public function update(UpdateOrganizationRequest $request, Organization $organization): OrganizationResource
    {
        $this->authorize('update', $organization);

        $organization->update($request->validated());

        return new OrganizationResource($organization);
    }

    /**
     * Delete the specified organization.
     */
    public function destroy(Organization $organization): JsonResponse
    {
        $this->authorize('delete', $organization);

        $organization->delete();

        return response()->json(null, 204);
    }

    /**
     * Switch to the specified organization.
     */
    public function switch(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('view', $organization);

        $switched = $request->user()->switchOrganization($organization->id);

        if (! $switched) {
            return response()->json(['message' => 'You are not a member of this organization.'], 403);
        }

        return response()->json([
            'message' => 'Organization switched successfully.',
            'organization' => new OrganizationResource($organization),
        ]);
    }

    /**
     * List suggested organizations based on the user's email domain.
     */
    public function suggested(Request $request): JsonResponse
    {
        $user = $request->user();
        $email = $user->email;
        $domain = substr(strrchr($email, '@'), 1);

        if (! $domain) {
            return response()->json([]);
        }

        // Common free email domains that we should not match
        $ignoredDomains = [
            'gmail.com', 'yahoo.com', 'outlook.com', 'hotmail.com',
            'aol.com', 'icloud.com', 'mail.com', 'msn.com',
            'live.com', 'zoho.com', 'yandex.com', 'protonmail.com',
            'proton.me', 'mailinator.com',
        ];

        if (in_array(strtolower($domain), $ignoredDomains)) {
            return response()->json([]);
        }

        // Find organizations that have at least one user with the same email domain,
        // and which the current user is NOT already a member of.
        $organizations = Organization::whereHas('users', function ($query) use ($domain) {
            $query->where('email', 'like', "%@{$domain}");
        })
            ->whereDoesntHave('users', function ($query) use ($user) {
                $query->where('users.id', $user->id);
            })
            ->withCount(['projects', 'users'])
            ->get();

        return response()->json(OrganizationResource::collection($organizations));
    }

    /**
     * Join the specified organization.
     */
    public function join(Request $request, Organization $organization): JsonResponse
    {
        $user = $request->user();

        // Check if user is already a member
        if ($user->belongsToOrganization($organization)) {
            return response()->json(['message' => 'You are already a member of this organization.'], 422);
        }

        // Check domain match to ensure the user is allowed to join
        $userDomain = strtolower(substr(strrchr($user->email, '@'), 1));
        $ignoredDomains = [
            'gmail.com', 'yahoo.com', 'outlook.com', 'hotmail.com',
            'aol.com', 'icloud.com', 'mail.com', 'msn.com',
            'live.com', 'zoho.com', 'yandex.com', 'protonmail.com',
            'proton.me', 'mailinator.com',
        ];

        $hasDomainMatch = false;
        if (! in_array($userDomain, $ignoredDomains)) {
            $hasDomainMatch = $organization->users()
                ->where('email', 'like', "%@{$userDomain}")
                ->exists();
        }

        if (! $hasDomainMatch) {
            return response()->json(['message' => 'You are not allowed to join this organization.'], 403);
        }

        if ($organization->require_join_approval) {
            // Create a pending request or return existing one
            $joinRequest = JoinRequest::firstOrCreate(
                ['user_id' => $user->id, 'organization_id' => $organization->id],
                ['status' => 'pending']
            );

            return response()->json([
                'message' => 'Join request submitted successfully. Waiting for admin approval.',
                'status' => 'pending',
                'organization' => new OrganizationResource($organization),
            ], 201);
        }

        // Attach user with role 'member'
        $organization->users()->attach($user->id, ['role' => 'member']);

        // Auto-switch to the joined organization
        $user->switchOrganization($organization->id);

        return response()->json([
            'message' => 'Joined organization successfully.',
            'organization' => new OrganizationResource($organization),
        ]);
    }

    /**
     * Get join requests for the organization.
     */
    public function joinRequests(Request $request, Organization $organization): JsonResponse
    {
        $membership = $request->user()->memberships()->where('organization_id', $organization->id)->first();
        if (! $membership || ! $membership->role->canManageOrganization()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $requests = $organization->joinRequests()->with('user')->where('status', 'pending')->get();

        return response()->json($requests);
    }

    /**
     * Approve a join request.
     */
    public function approveJoinRequest(Request $request, JoinRequest $joinRequest): JsonResponse
    {
        $organization = $joinRequest->organization;
        $membership = $request->user()->memberships()->where('organization_id', $organization->id)->first();
        if (! $membership || ! $membership->role->canManageOrganization()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        if ($joinRequest->status !== 'pending') {
            return response()->json(['message' => 'Request has already been processed.'], 422);
        }

        // Attach user
        if (! $joinRequest->user->belongsToOrganization($organization)) {
            $organization->users()->attach($joinRequest->user_id, ['role' => 'member']);
        }

        $joinRequest->update(['status' => 'approved']);

        return response()->json(['message' => 'Request approved successfully.']);
    }

    /**
     * Reject a join request.
     */
    public function rejectJoinRequest(Request $request, JoinRequest $joinRequest): JsonResponse
    {
        $organization = $joinRequest->organization;
        $membership = $request->user()->memberships()->where('organization_id', $organization->id)->first();
        if (! $membership || ! $membership->role->canManageOrganization()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        if ($joinRequest->status !== 'pending') {
            return response()->json(['message' => 'Request has already been processed.'], 422);
        }

        $joinRequest->update(['status' => 'rejected']);

        return response()->json(['message' => 'Request rejected successfully.']);
    }
}
