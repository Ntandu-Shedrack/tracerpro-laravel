<?php

namespace App\Http\Controllers;

use App\Http\Resources\ActivityResource;
use App\Http\Resources\MemberResource;
use App\Models\Activity;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Get dashboard metrics and data for the selected organization.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $org = $user->activeOrganization;

        if (!$org) {
            return response()->json([
                'message' => 'No active organization selected.'
            ], 403);
        }

        // Count projects, categories, and assets
        $projectCount = $org->projects()->count();
        $categoryCount = $org->categories()->count();
        $assetCount = $org->assets()->count();
        $memberCount = $org->users()->count();

        // Calculate monthly growth
        $currentMonthCount = $org->assets()
            ->where('assets.created_at', '>=', now()->startOfMonth())
            ->count();

        $previousCount = $org->assets()
            ->where('assets.created_at', '<', now()->startOfMonth())
            ->count();

        if ($previousCount > 0) {
            $monthlyGrowth = round(($currentMonthCount / $previousCount) * 100, 1);
        } elseif ($currentMonthCount > 0) {
            $monthlyGrowth = 100.0;
        } else {
            $monthlyGrowth = 0.0;
        }

        // Fetch chart data for last 6 months (asset creation additions)
        $chartData = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthDate = now()->subMonths($i);
            $monthName = $monthDate->format('M');
            $monthStart = $monthDate->copy()->startOfMonth();
            $monthEnd = $monthDate->copy()->endOfMonth();

            $count = $org->assets()
                ->where('assets.created_at', '>=', $monthStart)
                ->where('assets.created_at', '<=', $monthEnd)
                ->count();

            $chartData[] = [
                'month' => $monthName,
                'count' => $count,
            ];
        }

        // Fetch latest 10 activities of organization projects
        $projectIds = $org->projects()->pluck('id');
        $activities = Activity::whereIn('project_id', $projectIds)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        // Fetch category distribution
        $categories = $org->categories()->with('assets')->get();
        $categoryDistribution = [];
        foreach ($categories as $category) {
            $total = $category->assets->count();
            $active = $category->assets->filter(function ($asset) {
                $status = $asset->values['status'] ?? '';
                $statusLower = strtolower($status);
                return str_contains($statusLower, 'deploy') || str_contains($statusLower, 'active');
            })->count();

            $categoryDistribution[] = [
                'name' => $category->name,
                'value' => $total,
                'active' => $active,
            ];
        }

        // Fetch lifecycle distribution
        $assets = $org->assets()->get(['values']);
        $statusCounts = [];
        foreach ($assets as $asset) {
            $status = $asset->values['status'] ?? 'Unknown';
            $statusCounts[$status] = ($statusCounts[$status] ?? 0) + 1;
        }
        $lifecycleDistribution = [];
        foreach ($statusCounts as $status => $count) {
            $lifecycleDistribution[] = [
                'name' => $status,
                'value' => $count,
            ];
        }

        // Fetch organization members (up to 5 for preview)
        $members = $org->users()->take(5)->get();

        return response()->json([
            'stats' => [
                'projectCount' => $projectCount,
                'categoryCount' => $categoryCount,
                'assetCount' => $assetCount,
                'memberCount' => $memberCount,
                'monthlyGrowth' => $monthlyGrowth,
            ],
            'chartData' => $chartData,
            'categoryDistribution' => $categoryDistribution,
            'lifecycleDistribution' => $lifecycleDistribution,
            'activities' => ActivityResource::collection($activities),
            'members' => MemberResource::collection($members),
        ]);
    }
}
