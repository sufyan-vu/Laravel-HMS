<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MaintenanceRequestService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\MaintenanceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use App\Models\MaintenanceAssignment;
use App\Services\MaintenanceAssignmentService;
use App\Services\MaintenanceWorkUpdateService;
use App\Services\MaintenanceVerificationService;

class MaintenanceRequestController extends Controller
{
    public function store(
        Request $request,
        MaintenanceRequestService $service
    ): JsonResponse {
        $maintenanceRequest = $service->submit(
            $request,
            (int) $request->user()->id
        );

        return response()->json([
            'message' => 'Maintenance complaint submitted successfully.',
            'data' => [
                'id' => $maintenanceRequest->id,
                'reference_number' => $maintenanceRequest->reference_number,
                'title' => $maintenanceRequest->title,
                'description' => $maintenanceRequest->description,
                'issue_type' => $maintenanceRequest->issue_type,
                'priority' => $maintenanceRequest->priority,
                'status' => $maintenanceRequest->status,
                'location' => [
                    'id' => $maintenanceRequest->location->id,
                    'name' => $maintenanceRequest->location->name,
                ],
                'department' => [
                    'id' => $maintenanceRequest->department->id,
                    'name' => $maintenanceRequest->department->name,
                ],
                'asset' => $maintenanceRequest->asset ? [
                    'id' => $maintenanceRequest->asset->id,
                    'barcode' => $maintenanceRequest->asset->barcode,
                    'item' => $maintenanceRequest->asset->inventoryItem->name,
                ] : null,
                'submitted_at' => $maintenanceRequest->submitted_at,
                'photos_count' => $maintenanceRequest->photos->count(),
            ],
        ], 201);
    }


    /**
     * List maintenance requests visible to the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],

            'status' => [
                'nullable',
                'in:submitted,assigned,acknowledged,in_progress,awaiting_verification,verified,closed,rejected,cancelled',
            ],

            'priority' => [
                'nullable',
                'in:low,normal,high,urgent',
            ],

            'department_id' => [
                'nullable',
                'integer',
                'exists:departments,id',
            ],

            'location_id' => [
                'nullable',
                'integer',
                'exists:locations,id',
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $query = $this->visibleRequests($request->user());

        // Search by reference number, title or description.
        if (!empty($validated['search'])) {
            $search = $validated['search'];

            $query->where(function ($q) use ($search) {
                $q->where('reference_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (!empty($validated['priority'])) {
            $query->where('priority', $validated['priority']);
        }

        if (!empty($validated['department_id'])) {
            $query->where(
                'department_id',
                $validated['department_id']
            );
        }

        if (!empty($validated['location_id'])) {
            $query->where(
                'location_id',
                $validated['location_id']
            );
        }

        $requests = $query
            ->with([
                'location',
                'department',
                'asset.inventoryItem',
                'reporter',
                'activeAssignment.assignedTo',
                'activeAssignment.department',
            ])
            ->withCount('photos')
            ->latest('submitted_at')
            ->paginate($validated['per_page'] ?? 15);

        return response()->json([
            'message' => 'Maintenance requests retrieved successfully.',
            'data' => $requests->getCollection()
                ->map(fn ($item) => $this->formatRequest($item, false)),
            'pagination' => [
                'current_page' => $requests->currentPage(),
                'last_page' => $requests->lastPage(),
                'per_page' => $requests->perPage(),
                'total' => $requests->total(),
                'from' => $requests->firstItem(),
                'to' => $requests->lastItem(),
            ],
        ]);
    }


    /**
     * Show one maintenance request with its complete history.
     */
    public function show(
        Request $request,
        MaintenanceRequest $maintenanceRequest
    ): JsonResponse {

        $user = $request->user();

        // Return 404 instead of exposing the existence of
        // requests the authenticated user cannot access.
        abort_unless(
            $this->visibleRequests($user)
                ->whereKey($maintenanceRequest->getKey())
                ->exists(),
            404,
            'Maintenance request not found.'
        );

        $maintenanceRequest->load([
            'location',
            'department',
            'asset.inventoryItem',
            'reporter',
            'verifier',
            'closer',

            'assignments.department',
            'assignments.assignedTo',
            'assignments.assignedBy',

            'updates.user',
            'updates.photos.uploader',

            'photos.uploader',

            'activeAssignment.assignedTo',
            'activeAssignment.department',
        ]);

        return response()->json([
            'message' => 'Maintenance request retrieved successfully.',
            'data' => $this->formatRequest($maintenanceRequest, true),
        ]);
    }


    /**
     * Assign or reassign a maintenance complaint.
     */
    public function assign(
        Request $request,
        MaintenanceRequest $maintenanceRequest,
        MaintenanceAssignmentService $service
    ): JsonResponse {
    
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
    
        // Authorization is checked against the responsible
        // maintenance department, not the reporting department.
        abort_unless(
            $request->user()->hasPermission(
                'maintenance.assign',
                (int) $validated['department_id']
            ),
            403,
            'You are not authorized to assign tasks to this department.'
        );
    
        $assignment = $service->assign(
            $maintenanceRequest,
            $request->user(),
            $validated
        );
    
        return response()->json([
            'message' => 'Maintenance task assigned successfully.',
    
            'data' => [
                'assignment_id' => $assignment->id,
    
                'maintenance_request' => [
                    'id' => $assignment->maintenanceRequest->id,
                    'reference_number' => $assignment->maintenanceRequest->reference_number,
                    'status' => $assignment->maintenanceRequest->status,
                ],
    
                'department' => [
                    'id' => $assignment->department->id,
                    'name' => $assignment->department->name,
                ],
    
                'assigned_to' => [
                    'id' => $assignment->assignedTo->id,
                    'name' => $assignment->assignedTo->name,
                    'employee_id' => $assignment->assignedTo->employee_id,
                ],
    
                'assigned_by' => $assignment->assignedBy->name,
    
                'assigned_at' => $assignment->assigned_at,
                'deadline_at' => $assignment->deadline_at,
                'acknowledged_at' => $assignment->acknowledged_at,
            ],
        ], 201);
    }
    
    
    /**
     * Technician acknowledges an assigned maintenance task.
     */
    public function acknowledge(
        Request $request,
        MaintenanceAssignment $assignment,
        MaintenanceAssignmentService $service
    ): JsonResponse {
    
        $updatedAssignment = $service->acknowledge(
            $assignment,
            $request->user()
        );
    
        return response()->json([
            'message' => 'Maintenance assignment acknowledged successfully.',
    
            'data' => [
                'assignment_id' => $updatedAssignment->id,
    
                'reference_number' => $updatedAssignment
                    ->maintenanceRequest
                    ->reference_number,
    
                'status' => $updatedAssignment
                    ->maintenanceRequest
                    ->status,
    
                'technician' => $updatedAssignment->assignedTo->name,
    
                'acknowledged_at' => $updatedAssignment->acknowledged_at,
            ],
        ]);
    }


    /**
     * Approve completed maintenance work.
     */
    public function verify(
        Request $request,
        MaintenanceRequest $maintenanceRequest,
        MaintenanceVerificationService $service
    ): JsonResponse {
        $validated = $request->validate([
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->authorizeVerification($request, $maintenanceRequest);

        $update = $service->verify(
            $maintenanceRequest,
            $request->user(),
            $validated['remarks'] ?? null
        );

        return $this->verificationResponse(
            $update,
            'Maintenance work verified successfully.'
        );
    }


    /**
     * Reject completed work and return it for further repair.
     */
    public function rejectVerification(
        Request $request,
        MaintenanceRequest $maintenanceRequest,
        MaintenanceVerificationService $service
    ): JsonResponse {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $this->authorizeVerification($request, $maintenanceRequest);

        $update = $service->reject(
            $maintenanceRequest,
            $request->user(),
            $validated['reason']
        );

        return $this->verificationResponse(
            $update,
            'Maintenance work rejected and returned for further action.'
        );
    }


    /**
     * Close a verified maintenance request.
     */
    public function close(
        Request $request,
        MaintenanceRequest $maintenanceRequest,
        MaintenanceVerificationService $service
    ): JsonResponse {
        $validated = $request->validate([
            'remarks' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $this->authorizeVerification($request, $maintenanceRequest);

        $update = $service->close(
            $maintenanceRequest,
            $request->user(),
            $validated['remarks']
        );

        return $this->verificationResponse(
            $update,
            'Maintenance request closed successfully.'
        );
    }


    /**
     * Check verification permission within the reporting department.
     */
    private function authorizeVerification(
        Request $request,
        MaintenanceRequest $maintenanceRequest
    ): void {
        abort_unless(
            $request->user()->hasPermission(
                'maintenance.verify',
                (int) $maintenanceRequest->department_id
            ),
            403,
            'You are not authorized to verify or close this maintenance request.'
        );
    }


    /**
     * Consistent response for verification and closure actions.
     */
    private function verificationResponse(
        \App\Models\MaintenanceUpdate $update,
        string $message
    ): JsonResponse {
        return response()->json([
            'message' => $message,

            'data' => [
                'update_id' => $update->id,

                'maintenance_request' => [
                    'id' => $update->maintenanceRequest->id,
                    'reference_number' => $update->maintenanceRequest->reference_number,
                    'status' => $update->maintenanceRequest->status,
                    'verified_at' => $update->maintenanceRequest->verified_at,
                    'verified_by' => $update->maintenanceRequest->verifier?->name,
                    'closed_at' => $update->maintenanceRequest->closed_at,
                    'closed_by' => $update->maintenanceRequest->closer?->name,
                ],

                'event_type' => $update->event_type,
                'old_status' => $update->old_status,
                'new_status' => $update->new_status,
                'remarks' => $update->remarks,
                'recorded_by' => $update->user?->name,
                'recorded_at' => $update->created_at,
            ],
        ]);
    }

    
    /**
     * Build the query containing only requests the user is
     * authorized to see.
     */
    private function visibleRequests(User $user): Builder
    {
        $roleAssignments = $user->activeUserRoles()
            ->with('role:id,name')
            ->get();

        // These global roles have hospital-wide visibility.
        $globalAccessRoles = [
            'super_admin',
            'hospital_admin',
            'management',
        ];

        $hasGlobalAccess = $roleAssignments->contains(
            function ($assignment) use ($globalAccessRoles) {
                return $assignment->department_id === null
                    && in_array(
                        $assignment->role?->name,
                        $globalAccessRoles,
                        true
                    );
            }
        );

        $departmentRoles = [
            'department_head',
            'maintenance_supervisor',
        ];

        $departmentIds = $roleAssignments
            ->filter(function ($assignment) use ($departmentRoles) {
                return $assignment->department_id !== null
                    && in_array(
                        $assignment->role?->name,
                        $departmentRoles,
                        true
                    );
            })
            ->pluck('department_id')
            ->unique()
            ->values()
            ->all();

        $query = MaintenanceRequest::query();

        if ($hasGlobalAccess) {
            return $query;
        }

        // Otherwise, allow:
        // 1. Complaints submitted by this user.
        // 2. Complaints belonging to their authorized department.
        // 3. Complaints currently assigned to this user.
        return $query->where(function ($q) use ($user, $departmentIds) {

            $q->where('reported_by', $user->id);

            if (!empty($departmentIds)) {
                $q->orWhereIn('department_id', $departmentIds);
            }

            $q->orWhereHas('assignments', function ($assignmentQuery) use ($user) {
                $assignmentQuery
                    ->where('assigned_to', $user->id)
                    ->whereNull('released_at');
            });
        });
    }


    /**
     * Technician starts work on an acknowledged assignment.
     */
    public function startWork(
        Request $request,
        MaintenanceAssignment $assignment,
        MaintenanceWorkUpdateService $service
    ): JsonResponse {
        $validated = $request->validate([
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->authorizeAssignmentAction(
            $request,
            $assignment,
            'maintenance.update'
        );

        $update = $service->startWork(
            $assignment,
            $request->user(),
            $validated['remarks'] ?? null
        );

        return $this->workUpdateResponse(
            $update,
            'Work started successfully.'
        );
    }


    /**
     * Technician records inspection findings.
     */
    public function inspection(
        Request $request,
        MaintenanceAssignment $assignment,
        MaintenanceWorkUpdateService $service
    ): JsonResponse {
        $validated = $request->validate([
            'remarks' => ['required', 'string', 'max:2000'],
            'action_taken' => ['nullable', 'string', 'max:5000'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => [
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ]);

        $this->authorizeAssignmentAction(
            $request,
            $assignment,
            'maintenance.update'
        );

        $update = $service->recordInspection(
            $assignment,
            $request->user(),
            $validated['remarks'],
            $validated['action_taken'] ?? null,
            $validated['photos'] ?? []
        );

        return $this->workUpdateResponse(
            $update,
            'Inspection recorded successfully.'
        );
    }


    /**
     * Technician records work progress.
     */
    public function progress(
        Request $request,
        MaintenanceAssignment $assignment,
        MaintenanceWorkUpdateService $service
    ): JsonResponse {
        $validated = $request->validate([
            'remarks' => ['required', 'string', 'max:2000'],
            'action_taken' => ['nullable', 'string', 'max:5000'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => [
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ]);

        $this->authorizeAssignmentAction(
            $request,
            $assignment,
            'maintenance.update'
        );

        $update = $service->recordProgress(
            $assignment,
            $request->user(),
            $validated['remarks'],
            $validated['action_taken'] ?? null,
            $validated['photos'] ?? []
        );

        return $this->workUpdateResponse(
            $update,
            'Work progress recorded successfully.'
        );
    }


    /**
     * Technician submits completed work for verification.
     */
    public function submitForVerification(
        Request $request,
        MaintenanceAssignment $assignment,
        MaintenanceWorkUpdateService $service
    ): JsonResponse {
        $validated = $request->validate([
            'action_taken' => ['required', 'string', 'max:5000'],
            'remarks' => ['nullable', 'string', 'max:2000'],

            // At least one completion photograph is compulsory.
            'photos' => ['required', 'array', 'min:1', 'max:5'],

            'photos.*' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ]);

        $this->authorizeAssignmentAction(
            $request,
            $assignment,
            'maintenance.complete'
        );

        $update = $service->submitForVerification(
            $assignment,
            $request->user(),
            $validated['action_taken'],
            $validated['remarks'] ?? null,
            $validated['photos']
        );

        return $this->workUpdateResponse(
            $update,
            'Work submitted for verification successfully.'
        );
    }


    /**
     * Check permission within the assignment's department.
     */
    private function authorizeAssignmentAction(
        Request $request,
        MaintenanceAssignment $assignment,
        string $permission
    ): void {
        abort_unless(
            $request->user()->hasPermission(
                $permission,
                (int) $assignment->department_id
            ),
            403,
            'You are not authorized to perform this action.'
        );
    }


    /**
     * Consistent response for technician work updates.
     */
    private function workUpdateResponse(
        \App\Models\MaintenanceUpdate $update,
        string $message
    ): JsonResponse {
        return response()->json([
            'message' => $message,

            'data' => [
                'update_id' => $update->id,

                'maintenance_request' => [
                    'id' => $update->maintenanceRequest->id,
                    'reference_number' => $update->maintenanceRequest->reference_number,
                    'status' => $update->maintenanceRequest->status,
                ],

                'assignment_id' => $update->maintenance_assignment_id,
                'event_type' => $update->event_type,
                'old_status' => $update->old_status,
                'new_status' => $update->new_status,
                'remarks' => $update->remarks,
                'action_taken' => $update->action_taken,
                'recorded_by' => $update->user?->name,
                'recorded_at' => $update->created_at,

                'photos' => $update->photos->map(fn ($photo) => [
                    'id' => $photo->id,
                    'photo_type' => $photo->photo_type,
                    'original_filename' => $photo->original_filename,
                    'mime_type' => $photo->mime_type,
                    'file_size' => $photo->file_size,
                    'caption' => $photo->caption,
                    'uploaded_at' => $photo->uploaded_at,
                ]),
            ],
        ]);
    }


    /**
     * Prepare a consistent JSON representation.
     *
     * File paths are intentionally not exposed because
     * maintenance photographs are stored privately.
     */

private function formatRequest(
    MaintenanceRequest $item,
    bool $detailed = false
): array {

    $activeAssignment = $item->activeAssignment;

    $data = [
        'id' => $item->id,
        'reference_number' => $item->reference_number,
        'title' => $item->title,
        'description' => $item->description,
        'issue_type' => $item->issue_type,
        'priority' => $item->priority,
        'status' => $item->status,

        'location' => $item->location ? [
            'id' => $item->location->id,
            'name' => $item->location->name,
            'type' => $item->location->type,
        ] : null,

        'department' => $item->department ? [
            'id' => $item->department->id,
            'name' => $item->department->name,
        ] : null,

        'asset' => $item->asset ? [
            'id' => $item->asset->id,
            'barcode' => $item->asset->barcode,
            'serial_number' => $item->asset->serial_number,
            'item' => $item->asset->inventoryItem?->name,
        ] : null,

        'reporter' => $item->reporter ? [
            'id' => $item->reporter->id,
            'name' => $item->reporter->name,
            'employee_id' => $item->reporter->employee_id,
        ] : null,

        'active_assignment' => $activeAssignment ? [
            'id' => $activeAssignment->id,
            'assigned_to_id' => $activeAssignment->assigned_to,
            'department_id' => $activeAssignment->department_id,
            'assigned_to' => $activeAssignment->assignedTo?->name,
            'department' => $activeAssignment->department?->name,
            'deadline_at' => $activeAssignment->deadline_at,
            'acknowledged_at' => $activeAssignment->acknowledged_at,
        ] : null,

        'submitted_at' => $item->submitted_at,
        'photos_count' => $item->photos_count
            ?? $item->photos->count(),
    ];

    if (!$detailed) {
        return $data;
    }

    $data['verification'] = [
        'verified_at' => $item->verified_at,
        'verified_by' => $item->verifier?->name,
    ];

    $data['closure'] = [
        'closed_at' => $item->closed_at,
        'closed_by' => $item->closer?->name,
        'remarks' => $item->closure_remarks,
    ];

    $data['assignments'] = $item->assignments
        ->map(fn ($assignment) => [
            'id' => $assignment->id,
            'department' => $assignment->department?->name,
            'assigned_to' => $assignment->assignedTo?->name,
            'assigned_by' => $assignment->assignedBy?->name,
            'assigned_at' => $assignment->assigned_at,
            'deadline_at' => $assignment->deadline_at,
            'acknowledged_at' => $assignment->acknowledged_at,
            'assignment_remarks' => $assignment->assignment_remarks,
            'released_at' => $assignment->released_at,
            'release_reason' => $assignment->release_reason,
        ]);

    $data['updates'] = $item->updates
        ->map(fn ($update) => [
            'id' => $update->id,
            'event_type' => $update->event_type,
            'old_status' => $update->old_status,
            'new_status' => $update->new_status,
            'remarks' => $update->remarks,
            'action_taken' => $update->action_taken,
            'user' => $update->user?->name,
            'created_at' => $update->created_at,

            'photos' => $update->photos->map(fn ($photo) => [
                'id' => $photo->id,
                'photo_type' => $photo->photo_type,
                'original_filename' => $photo->original_filename,
                'caption' => $photo->caption,
                'uploaded_at' => $photo->uploaded_at,
                'uploaded_by' => $photo->uploader?->name,
            ]),
        ]);

    $data['photos'] = $item->photos
        ->map(fn ($photo) => [
            'id' => $photo->id,
            'photo_type' => $photo->photo_type,
            'original_filename' => $photo->original_filename,
            'mime_type' => $photo->mime_type,
            'file_size' => $photo->file_size,
            'caption' => $photo->caption,
            'uploaded_at' => $photo->uploaded_at,
            'uploaded_by' => $photo->uploader?->name,
        ]);

    return $data;
}
}