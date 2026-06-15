<?php

namespace App\Http\Controllers;

use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * List all notifications for user under active organization context.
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

        $notifications = Notification::where('user_id', $user->id)
            ->where('organization_id', $org->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'data' => NotificationResource::collection($notifications)
        ]);
    }

    /**
     * Mark a specific notification as read.
     */
    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $notification = Notification::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $notification->update(['read' => true]);

        return response()->json([
            'message' => 'Notification marked as read successfully.'
        ]);
    }

    /**
     * Mark all user notifications in selected organization as read.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $user = $request->user();
        $org = $user->activeOrganization;

        if (!$org) {
            return response()->json([
                'message' => 'No active organization selected.'
            ], 403);
        }

        Notification::where('user_id', $user->id)
            ->where('organization_id', $org->id)
            ->where('read', false)
            ->update(['read' => true]);

        return response()->json([
            'message' => 'All notifications marked as read.'
        ]);
    }

    /**
     * Delete/Archive a notification.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $notification = Notification::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $notification->delete();

        return response()->json([
            'message' => 'Notification deleted successfully.'
        ]);
    }
}
