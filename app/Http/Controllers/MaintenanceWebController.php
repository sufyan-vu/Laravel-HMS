<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\Department;
use App\Services\MaintenanceAssignmentService;
use Illuminate\Http\RedirectResponse;
use App\Models\MaintenanceAssignment;

class MaintenanceWebController extends Controller
{
    /**
     * Maintenance dashboard.
     */
    public function dashboard(Request $request): View
    {
        $query = $this->visibleRequests($request->user());

        $counts = [
            'total' => (clone $query)->count(),
            'submitted' => (clone $query)->where('status', 'submitted')->count(),
            'assigned' => (clone $query)->where('status', 'assigned')->count(),
            'in_progress' => (clone $query)->where('status', 'in_progress')->count(),
            'awaiting_verification' => (clone $query)
                ->where('status', 'awaiting_verification')->count(),
            'closed' => (clone $query)->where('status', 'closed')->count(),
        ];

        $recentRequests = (clone $query)
            ->with([
                'location',
                'department',
                'reporter',
                'activeAssignment.assignedTo',
                'activeAssignment.department',
            ])
            ->latest('submitted_at')
            ->limit(10)
            ->get();

        return view('maintenance.dashboard', compact(
            'counts',
            'recentRequests'
        ));
    }

    /**
     * Searchable maintenance complaint register.
     */
    public function index(Request $request): View
    {
        $query = $this->visibleRequests($request->user());

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function (Builder $q) use ($search) {
                $q->where('reference_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhereHas('reporter', function (Builder $reporterQuery) use ($search) {
                        $reporterQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        $requests = $query
            ->with([
                'location',
                'department',
                'reporter',
                'activeAssignment.assignedTo',
                'activeAssignment.department',
            ])
            ->latest('submitted_at')
            ->paginate(15)
            ->withQueryString();

        return view('maintenance.index', compact('requests'));
    }

    /**
     * View one maintenance complaint.
     */

    public function show(
        Request $request,
        MaintenanceRequest $maintenanceRequest
    ): View {
        $user = $request->user();

        abort_unless(
            $this->visibleRequests($user)
                ->whereKey($maintenanceRequest->id)
                ->exists(),
            404,
            'Maintenance request not found.'
        );

        $maintenanceRequest->load([
            'location.parent',
            'department',
            'reporter',
            'asset.inventoryItem',
            'verifier',
            'closer',
            'assignments.department',
            'assignments.assignedTo',
            'assignments.assignedBy',
            'activeAssignment.department',
            'activeAssignment.assignedTo',
            'activeAssignment.assignedBy',
            'updates.user',
            'updates.photos.uploader',
            'photos.uploader',
        ]);

        // Only show departments where this user can assign maintenance tasks.
        $assignableDepartments = Department::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->filter(fn ($department) => $user->hasPermission(
                'maintenance.assign',
                (int) $department->id
            ))
            ->values();

        // Retrieve active users who hold an active technician role.
        $technicians = User::query()
            ->where('is_active', true)
            ->whereHas('activeUserRoles', function ($query) {
                $query->whereHas('role', function ($roleQuery) {
                    $roleQuery
                        ->where('name', 'technician')
                        ->where('is_active', true);
                });
            })
            ->with('activeUserRoles.role')
            ->orderBy('name')
            ->get();

        $assignableStatuses = [
            'submitted',
            'assigned',
            'acknowledged',
            'in_progress',
        ];

        $canAssign = $assignableDepartments->isNotEmpty()
            && in_array(
                $maintenanceRequest->status,
                $assignableStatuses,
                true
            );

        $activeAssignment = $maintenanceRequest->activeAssignment;

        $canAcknowledge = $activeAssignment
            && (int) $activeAssignment->assigned_to === (int) $user->id
            && $activeAssignment->released_at === null
            && $activeAssignment->acknowledged_at === null
            && $maintenanceRequest->status === 'assigned'
            && $user->hasPermission(
                'maintenance.update',
                (int) $activeAssignment->department_id
            );

        return view('maintenance.show', compact(
            'maintenanceRequest',
            'assignableDepartments',
            'technicians',
            'canAssign',
            'canAcknowledge'
        ));
    }


    /**
     * Assign or reassign a maintenance complaint from the web interface.
     */
    public function assign(
        Request $request,
        MaintenanceRequest $maintenanceRequest,
        MaintenanceAssignmentService $service
    ): RedirectResponse {
        abort_unless(
            $this->visibleRequests($request->user())
                ->whereKey($maintenanceRequest->id)
                ->exists(),
            404
        );

        $validated = $request->validate([
            'department_id' => [
                'required',
                'integer',
                'exists:departments,id',
            ],
            'assigned_to' => [
                'required',
                'integer',
                'exists:users,id',
            ],
            'deadline_at' => [
                'required',
                'date',
                'after:now',
            ],
            'assignment_remarks' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'release_reason' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        abort_unless(
            $request->user()->hasPermission(
                'maintenance.assign',
                (int) $validated['department_id']
            ),
            403,
            'You are not authorized to assign tasks to this department.'
        );

        $service->assign(
            $maintenanceRequest,
            $request->user(),
            $validated
        );

        return redirect()
            ->route('maintenance.requests.show', $maintenanceRequest)
            ->with('success', 'Maintenance task assigned successfully.');
    }


    /**
     * Allow the assigned technician to acknowledge responsibility.
     */
    public function acknowledge(
        Request $request,
        MaintenanceAssignment $assignment,
        MaintenanceAssignmentService $service
    ): RedirectResponse {
        $assignment->load('maintenanceRequest');

        $maintenanceRequest = $assignment->maintenanceRequest;

        abort_unless(
            $this->visibleRequests($request->user())
                ->whereKey($maintenanceRequest->id)
                ->exists(),
            404
        );

        abort_unless(
            $request->user()->hasPermission(
                'maintenance.update',
                (int) $assignment->department_id
            ),
            403,
            'You are not authorized to acknowledge this assignment.'
        );

        $service->acknowledge(
            $assignment,
            $request->user()
        );

        return redirect()
            ->route('maintenance.requests.show', $maintenanceRequest)
            ->with('success', 'Maintenance assignment acknowledged successfully.');
    }


    /**
     * Apply the same visibility rules used by the maintenance API.
     */
    private function visibleRequests(User $user): Builder
    {
        $roleAssignments = $user->activeUserRoles()
            ->with('role:id,name')
            ->get();

        $globalAccessRoles = [
            'super_admin',
            'hospital_admin',
            'management',
        ];

        $hasGlobalAccess = $roleAssignments->contains(function ($assignment) use ($globalAccessRoles) {
            return $assignment->department_id === null
                && in_array($assignment->role?->name, $globalAccessRoles, true);
        });

        $departmentRoles = [
            'department_head',
            'maintenance_supervisor',
        ];

        $departmentIds = $roleAssignments
            ->filter(function ($assignment) use ($departmentRoles) {
                return $assignment->department_id !== null
                    && in_array($assignment->role?->name, $departmentRoles, true);
            })
            ->pluck('department_id')
            ->unique()
            ->values()
            ->all();

        $query = MaintenanceRequest::query();

        if ($hasGlobalAccess) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user, $departmentIds) {
            $q->where('reported_by', $user->id);

            if (!empty($departmentIds)) {
                $q->orWhereIn('department_id', $departmentIds);
            }

            $q->orWhereHas('assignments', function (Builder $assignmentQuery) use ($user) {
                $assignmentQuery
                    ->where('assigned_to', $user->id)
                    ->whereNull('released_at');
            });
        });
    }
}
