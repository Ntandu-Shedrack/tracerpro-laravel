<?php

namespace App\Http\Middlewares;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationSelected
{
    /**
     * Ensure the authenticated user has selected a current organization.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user) {
            $headerOrgId = $request->header('X-Active-Organization');
            if ($headerOrgId) {
                $switched = $user->switchOrganization((int) $headerOrgId);
                if (! $switched) {
                    return response()->json([
                        'message' => 'You are not a member of the selected organization.',
                    ], 403);
                }
            }
        }

        if (! $request->user()?->current_organization_id) {
            return response()->json([
                'message' => 'No organization selected. Please switch to an organization first.',
            ], 403);
        }

        return $next($request);
    }
}
