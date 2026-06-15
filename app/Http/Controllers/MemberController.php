<?php

namespace App\Http\Controllers;

use App\Enums\MemberRole;
use App\Http\Resources\MemberResource;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    /**
     * Display a listing of members for the organization.
     */
    public function index(Organization $organization): AnonymousResourceCollection
    {
        $this->authorize('view', $organization);

        $members = $organization->users()->paginate(15);

        return MemberResource::collection($members);
    }

    /**
     * Update the role of a member in the organization.
     */
    public function update(Request $request, Organization $organization, string $memberId): JsonResponse
    {
        $this->authorize('manageMembers', $organization);

        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in([MemberRole::Admin->value, MemberRole::Member->value])],
        ]);

        $membership = $organization->memberships()
            ->where('user_id', $memberId)
            ->firstOrFail();

        // Prevent changing the owner's role
        if ($membership->role === MemberRole::Owner) {
            return response()->json([
                'message' => 'Cannot change the role of the organization owner.',
            ], 403);
        }

        $membership->update(['role' => $validated['role']]);

        return response()->json([
            'message' => 'Member role updated successfully.',
        ]);
    }

    /**
     * Remove a member from the organization.
     */
    public function destroy(Request $request, Organization $organization, string $memberId): JsonResponse
    {
        $this->authorize('manageMembers', $organization);

        $membership = $organization->memberships()
            ->where('user_id', $memberId)
            ->firstOrFail();

        // Prevent removing the owner
        if ($membership->role === MemberRole::Owner) {
            return response()->json([
                'message' => 'Cannot remove the organization owner.',
            ], 403);
        }

        // Prevent removing yourself
        if ((int) $memberId === $request->user()->id) {
            return response()->json([
                'message' => 'Cannot remove yourself from the organization.',
            ], 403);
        }

        $membership->delete();

        return response()->json(null, 204);
    }
}
