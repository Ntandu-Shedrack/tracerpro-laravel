<?php

namespace App\Http\Controllers;

use App\Http\Resources\ActivityResource;
use App\Models\Activity;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ActivityController extends Controller
{
    /**
     * Display a listing of activities for the given project.
     */
    public function index(Request $request, Project $project): AnonymousResourceCollection
    {
        $this->authorize('view', $project);

        $activities = $project->activities()
            ->with('user')
            ->when($request->query('entity_type'), function ($query, string $type): void {
                $query->where('entity_type', $type);
            })
            ->when($request->query('action'), function ($query, string $action): void {
                $query->where('action', $action);
            })
            ->orderBy('created_at', 'desc')
            ->get();

        return ActivityResource::collection($activities);
    }

    /**
     * Display the specified activity.
     */
    public function show(Project $project, Activity $activity): ActivityResource
    {
        $this->authorize('view', $project);

        $activity->load('user');

        return new ActivityResource($activity);
    }
}
