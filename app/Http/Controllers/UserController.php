<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use App\Models\Role;
use App\Models\Department;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\AuditLogger;
// use Illuminate\Auth\Access\AuthorizationException;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->search;

                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('employee_id', 'like', "%{$search}%")
                        ->orWhere('designation', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', compact('users'));
    }
    
    
    public function create(): View
    {
        return view('users.create');
    }


    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => [
                'nullable',
                'string',
                'max:255',
                'unique:users,employee_id',
            ],

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:30',
            ],

            'designation' => [
                'nullable',
                'string',
                'max:255',
            ],

            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ]);

        $validated['is_active'] = true;
        $user = User::create($validated);

        app(AuditLogger::class)->log(
            'user.created',
            'A new user account was created.',
            $user,
            null,
            [
                'employee_id' => $user->employee_id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'designation' => $user->designation,
            ]
        );

        return redirect()
            ->route('users.index')
            ->with('success', 'User account created successfully.');
    }


    //  Role Management
    public function show(User $user): View
    {
        $user->load([
            'userRoles.role',
            'userRoles.department',
            'userRoles.grantedBy',
        ]);

        return view('users.show', compact('user'));
    }

    public function editRoles(User $user): View
    {
        abort_if(
            auth()->id() === $user->id,
            403,
            'You cannot manage your own roles.'
        );

        $actor = auth()->user();

        $isSuperAdmin = $actor->activeUserRoles()
            ->whereNull('department_id')
            ->whereHas('role', fn ($query) =>
                $query->where('name', 'super_admin')
                    ->where('is_active', true)
            )
            ->exists();

        $isHospitalAdmin = $actor->activeUserRoles()
            ->whereNull('department_id')
            ->whereHas('role', fn ($query) =>
                $query->where('name', 'hospital_admin')
                    ->where('is_active', true)
            )
            ->exists();

        abort_unless(
            $isSuperAdmin || $isHospitalAdmin,
            403,
            'You are not authorized to manage user roles.'
        );

        if (!$isSuperAdmin) {
            $targetIsProtected = $user->activeUserRoles()
                ->whereNull('department_id')
                ->whereHas('role', fn ($query) =>
                    $query->whereIn('name', [
                        'super_admin',
                        'hospital_admin',
                    ])
                )
                ->exists();

            abort_if(
                $targetIsProtected,
                403,
                'You are not authorized to manage this administrator account.'
            );
        }

        $manageableRoleNames = [
            'management',
            'department_head',
            'inventory_officer',
            'maintenance_supervisor',
            'technician',
            'reporting_staff',
        ];

        $rolesQuery = Role::where('is_active', true);

        if (!$isSuperAdmin) {
            $rolesQuery->whereIn('name', $manageableRoleNames);
        }

        $roles = $rolesQuery->orderBy('id')->get();

        $departments = Department::where('is_active', true)
            ->orderBy('name')
            ->get();

        $assignments = $user->activeUserRoles()
            ->with('department')
            ->get()
            ->keyBy('role_id');

        return view('users.roles', compact(
            'user',
            'roles',
            'departments',
            'assignments'
        ));
    }
    public function updateRoles(Request $request, User $user): RedirectResponse
    {
        abort_if(
            $request->user()->id === $user->id,
            403,
            'You cannot manage your own roles.'
        );

        $actor = $request->user();

        $isSuperAdmin = $actor->activeUserRoles()
            ->whereNull('department_id')
            ->whereHas('role', fn ($query) =>
                $query->where('name', 'super_admin')
                    ->where('is_active', true)
            )
            ->exists();

        $isHospitalAdmin = $actor->activeUserRoles()
            ->whereNull('department_id')
            ->whereHas('role', fn ($query) =>
                $query->where('name', 'hospital_admin')
                    ->where('is_active', true)
            )
            ->exists();

        abort_unless(
            $isSuperAdmin || $isHospitalAdmin,
            403,
            'You are not authorized to manage user roles.'
        );

        if (!$isSuperAdmin) {
            $targetIsProtected = $user->activeUserRoles()
                ->whereNull('department_id')
                ->whereHas('role', fn ($query) =>
                    $query->whereIn('name', [
                        'super_admin',
                        'hospital_admin',
                    ])
                )
                ->exists();

            abort_if(
                $targetIsProtected,
                403,
                'You are not authorized to manage this administrator account.'
            );
        }

        $validated = $request->validate([
            'roles' => ['nullable', 'array'],
            'roles.*.selected' => ['nullable', 'boolean'],
            'roles.*.department_id' => [
                'nullable',
                'integer',
                'exists:departments,id',
            ],
        ]);

        $manageableRoleNames = [
            'management',
            'department_head',
            'inventory_officer',
            'maintenance_supervisor',
            'technician',
            'reporting_staff',
        ];

        $manageableRoleIds = $isSuperAdmin
            ? Role::where('is_active', true)->pluck('id')
            : Role::where('is_active', true)
                ->whereIn('name', $manageableRoleNames)
                ->pluck('id');

        $selectedRoles = collect($validated['roles'] ?? [])
            ->filter(fn ($data) => !empty($data['selected']))
            ->keys()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($selectedRoles->diff($manageableRoleIds)->isNotEmpty()) {
            abort(
                403,
                'You are not authorized to assign one or more selected roles.'
            );
        }

        $selectedDepartmentIds = collect($validated['roles'] ?? [])
            ->filter(fn ($data) =>
                !empty($data['selected']) &&
                !empty($data['department_id'])
            )
            ->pluck('department_id')
            ->unique();

        $activeDepartmentIds = Department::where('is_active', true)
            ->pluck('id');

        if ($selectedDepartmentIds->diff($activeDepartmentIds)->isNotEmpty()) {
            throw ValidationException::withMessages([
                'roles' => 'One or more selected departments are inactive.',
            ]);
        }

        $oldAssignments = $user->activeUserRoles()
            ->whereIn('role_id', $manageableRoleIds)
            ->get()
            ->map(fn ($assignment) => [
                'role_id' => $assignment->role_id,
                'department_id' => $assignment->department_id,
            ])
            ->sortBy('role_id')
            ->values()
            ->all();

        DB::transaction(function () use (
            $request,
            $user,
            $selectedRoles,
            $validated,
            $manageableRoleIds
        ) {
            // Only manage assignments within the administrator's authority.
            $currentAssignments = $user->activeUserRoles()
                ->whereIn('role_id', $manageableRoleIds)
                ->get();

            foreach ($currentAssignments as $assignment) {
                if (!$selectedRoles->contains($assignment->role_id)) {
                    $assignment->update([
                        'revoked_at' => now(),
                    ]);
                }
            }

            foreach ($selectedRoles as $roleId) {
                $departmentId = $validated['roles'][$roleId]['department_id'] ?? null;

                $existingAssignment = $user->activeUserRoles()
                    ->where('role_id', $roleId)
                    ->first();

                if ($existingAssignment) {
                    $existingAssignment->update([
                        'department_id' => $departmentId ?: null,
                    ]);
                } else {
                    $user->userRoles()->create([
                        'role_id' => $roleId,
                        'department_id' => $departmentId ?: null,
                        'granted_by' => $request->user()->id,
                        'granted_at' => now(),
                    ]);
                }
            }
        });

        $newAssignments = $user->activeUserRoles()
            ->whereIn('role_id', $manageableRoleIds)
            ->get()
            ->map(fn ($assignment) => [
                'role_id' => $assignment->role_id,
                'department_id' => $assignment->department_id,
            ])
            ->sortBy('role_id')
            ->values()
            ->all();
        
        if ($oldAssignments !== $newAssignments) {
            app(AuditLogger::class)->log(
                'user.roles_updated',
                'User role assignments were updated.',
                $user,
                ['assignments' => $oldAssignments],
                ['assignments' => $newAssignments]
            );
        }        
        return redirect()
            ->route('users.show', $user)
            ->with('success', 'User roles updated successfully.');
    }

    // EDIT USER RECORD
    public function edit(User $user): View
    {
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => [
                'nullable',
                'string',
                'max:255',
                'unique:users,employee_id,' . $user->id,
            ],
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email,' . $user->id,
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'designation' => ['nullable', 'string', 'max:255'],
        ]);

        $oldValues = [
            'employee_id' => $user->employee_id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'designation' => $user->designation,
        ];
        $user->update($validated);

        $newValues = [
            'employee_id' => $user->employee_id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'designation' => $user->designation,
        ];

        app(AuditLogger::class)->log(
            'user.updated',
            'User account information was updated.',
            $user,
            $oldValues,
            $newValues
        );

        return redirect()
            ->route('users.show', $user)
            ->with('success', 'User information updated successfully.');
    }

    // ACTIVATE / DEACTIVATE USER ACCOUNT
    
    public function toggleStatus(User $user): RedirectResponse
    {
        abort_if(
            auth()->id() === $user->id,
            403,
            'You cannot deactivate your own account.'
        );

        $oldStatus = $user->is_active;

        $user->update([
            'is_active' => !$user->is_active,
        ]);

        $event = $user->is_active
            ? 'user.activated'
            : 'user.deactivated';

        $description = $user->is_active
            ? 'User account was activated.'
            : 'User account was deactivated.';

        app(AuditLogger::class)->log(
            $event,
            $description,
            $user,
            ['is_active' => $oldStatus],
            ['is_active' => $user->is_active]
        );

        return redirect()
            ->route('users.show', $user)
            ->with('success', $description);
    }

}