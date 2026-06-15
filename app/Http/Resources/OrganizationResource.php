<?php

namespace App\Http\Resources;

use App\Models\JoinRequest;
use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Organization
 */
class OrganizationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $joinRequestStatus = null;
        if ($user) {
            $joinRequestStatus = JoinRequest::where('user_id', $user->id)
                ->where('organization_id', $this->id)
                ->value('status');
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'timezone' => $this->timezone,
            'locale' => $this->locale,
            'require_join_approval' => (bool) $this->require_join_approval,
            'join_request_status' => $joinRequestStatus,
            'role' => $this->whenPivotLoaded('memberships', fn () => $this->pivot->role),
            'projects_count' => $this->whenCounted('projects'),
            'members_count' => $this->whenCounted('users'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
