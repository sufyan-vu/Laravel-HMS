<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceAssignment;
use App\Models\MaintenanceRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $roles = $user->activeUserRoles()
            ->with('role')
            ->get();

        $roleNames = $roles
            ->pluck('role.name')
            ->filter()
            ->unique()
            ->values();

        $globalRoles = [
            'super_admin',
            'hospital_admin',
            'management',
        ];

        $departmentRoles = [
            'department_head',
            'maintenance_supervisor',
        ];

        $hasGlobalAccess = $roles->contains(function ($assignment) use ($globalRoles) {
            return $assignment->department_id === null
                && in_array($assignment->role?->name, $globalRoles, true);
        });

        $departmentIds = $roles
            ->filter(function ($assignment) use ($departmentRoles) {
                return in_array($assignment->role?->name, $departmentRoles, true)
                    && $assignment->department_id !== null;
            })
            ->pluck('department_id')
            ->unique()
            ->values();

        $isTechnician = $roleNames->contains('technician');

        $canViewMaintenance = $user->hasPermission('maintenance.view');

        $maintenanceStats = collect();
        $recentRequests = collect();
        $assignedTasks = collect();
        $myReportedRequests = collect();

        if ($canViewMaintenance) {
            /*
             * Requests relevant to the signed-in user's role.
             */
            $requestsQuery = MaintenanceRequest::query();

            if ($hasGlobalAccess) {
                // Global management can see all maintenance requests.
            } elseif ($departmentIds->isNotEmpty()) {
                $requestsQuery->where(function (Builder $query) use ($departmentIds, $user) {
                    $query->whereIn('department_id', $departmentIds)
                        ->orWhere('reported_by', $user->id)
                        ->orWhereHas('assignments', function (Builder $assignmentQuery) use ($user) {
                            $assignmentQuery
                                ->where('assigned_to', $user->id)
                                ->whereNull('released_at');
                        });
                });
            } else {
                $requestsQuery->where(function (Builder $query) use ($user) {
                    $query->where('reported_by', $user->id)
                        ->orWhereHas('assignments', function (Builder $assignmentQuery) use ($user) {
                            $assignmentQuery
                                ->where('assigned_to', $user->id)
                                ->whereNull('released_at');
                        });
                });
            }

            $maintenanceStats = (clone $requestsQuery)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $recentRequests = (clone $requestsQuery)
                ->with([
                    'department',
                    'location',
                    'reporter',
                    'activeAssignment.assignedTo',
                ])
                ->latest('submitted_at')
                ->limit(8)
                ->get();

            /*
             * A technician sees only their own active assignments here.
             * Released assignments are excluded.
             */
            if ($isTechnician) {
                $assignedTasks = MaintenanceAssignment::query()
                    ->where('assigned_to', $user->id)
                    ->whereNull('released_at')
                    ->with([
                        'maintenanceRequest.department',
                        'maintenanceRequest.location',
                    ])
                    ->orderByDesc('assigned_at')
                    ->limit(8)
                    ->get();
            }

            /*
             * Requests personally submitted by this user.
             */
            $myReportedRequests = MaintenanceRequest::query()
                ->where('reported_by', $user->id)
                ->with(['department', 'location'])
                ->latest('submitted_at')
                ->limit(5)
                ->get();
        }

        return view('dashboard', compact(
            'user',
            'roleNames',
            'canViewMaintenance',
            'maintenanceStats',
            'recentRequests',
            'assignedTasks',
            'myReportedRequests',
            'isTechnician'
        ));
    }
}