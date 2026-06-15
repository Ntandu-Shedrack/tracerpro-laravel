<?php

namespace App\Http\Resources;

use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Activity
 */
class ActivityResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'user_id' => $this->user_id,
            'entity_type' => $this->entity_type,
            'entity_id' => $this->entity_id,
            'entity_name' => $this->entity_name,
            'action' => $this->action,
            'changes' => $this->changes,
            'user' => new MemberResource($this->whenLoaded('user')),
            'user_name' => $this->relationLoaded('user') ? $this->user?->name : null,
            'created_at' => $this->created_at,
        ];
    }
}
