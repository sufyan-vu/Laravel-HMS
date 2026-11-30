<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    public function handle(
        Request $request,
        Closure $next,
        string $permission,
        ?string $departmentParameter = null
    ): Response {

        // Get the department from the route, if provided.
        $department = $departmentParameter
            ? $request->route($departmentParameter)
            : null;

        // Support both route model binding and numeric IDs.
        $departmentId = is_object($department)
            ? $department->getKey()
            : ($department !== null ? (int) $department : null);

        // Check the authenticated user's permission.
        abort_unless(
            $request->user()?->hasPermission(
                $permission,
                $departmentId
            ),
            403,
            'You are not authorized to perform this action.'
        );

        return $next($request);
    }
}
