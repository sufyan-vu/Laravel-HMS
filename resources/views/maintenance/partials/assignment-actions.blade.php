
{{-- SUCCESS MESSAGE --}}
@if(session('success'))
    <section class="content-section">
        <div class="panel-heading">
            Assignment Result
        </div>

        <div class="panel-body">
            {{ session('success') }}
        </div>
    </section>
@endif


{{-- VALIDATION ERRORS --}}
@if($errors->any())
    <section class="content-section">
        <div class="panel-heading">
            Validation Errors
        </div>

        <div class="panel-body">
            <strong>Please correct the following:</strong>

            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </section>
@endif


{{-- ASSIGNMENT --}}
@if($canAssign)

    <section class="content-section">

        <div class="panel-heading">
            {{ $maintenanceRequest->activeAssignment
                ? 'Reassign Maintenance Task'
                : 'Assign Maintenance Task' }}
        </div>

        <div class="panel-body">

            <form
                method="POST"
                action="{{ route('maintenance.requests.assign', $maintenanceRequest) }}"
            >
                @csrf

                <table class="data-table">
                    <tbody>

                        <tr>
                            <th style="width:25%;">Maintenance Department</th>

                            <td style="padding:0;">
                                <select
                                    name="department_id"
                                    id="department_id"
                                    class="w-100"
                                    style="width:100%;"
                                    required
                                >
                                    <option value="">Select department</option>

                                    @foreach($assignableDepartments as $department)
                                        <option
                                            value="{{ $department->id }}"
                                            @selected(old('department_id') == $department->id)
                                        >
                                            {{ $department->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>

                        <tr>
                            <th>Technician</th>

                            <td style="padding:0;">
                                <select
                                    name="assigned_to"
                                    id="assigned_to"
                                    class="w-100"
                                    style="width:100%;"
                                    required
                                >
                                    <option value="">Select technician</option>

                                    @foreach($technicians as $technician)

                                        @php
                                            $technicianDepartmentIds = $technician->activeUserRoles
                                                ->filter(fn ($userRole) =>
                                                    $userRole->role?->name === 'technician'
                                                    && $userRole->role?->is_active
                                                )
                                                ->map(fn ($userRole) =>
                                                    $userRole->department_id === null
                                                        ? 'global'
                                                        : (string) $userRole->department_id
                                                )
                                                ->implode(',');
                                        @endphp

                                        <option
                                            value="{{ $technician->id }}"
                                            data-departments="{{ $technicianDepartmentIds }}"
                                            @selected(old('assigned_to') == $technician->id)
                                        >
                                            {{ $technician->name }}
                                            @if($technician->employee_id)
                                                ({{ $technician->employee_id }})
                                            @endif
                                        </option>

                                    @endforeach
                                </select>

                                <small>
                                    Only technicians authorized for the selected department
                                    can be assigned.
                                </small>
                            </td>
                        </tr>

                        <tr>
                            <th>Completion Deadline</th>

                            <td style="padding:0;">
                                <input
                                    type="datetime-local"
                                    name="deadline_at"
                                    id="deadline_at"
                                    value="{{ old('deadline_at') }}"
                                    min="{{ now()->format('Y-m-d\TH:i') }}"
                                    class="w-100"
                                    style="width:100%;"
                                    required
                                >
                            </td>
                        </tr>

                        <tr>
                            <th>Assignment Remarks</th>

                            <td style="padding:0;">
                                <textarea
                                    name="assignment_remarks"
                                    id="assignment_remarks"
                                    rows="3"
                                    class="w-100"
                                    style="width:100%;"
                                    placeholder="Instructions for the assigned technician"
                                >{{ old('assignment_remarks') }}</textarea>
                            </td>
                        </tr>

                        @if($maintenanceRequest->activeAssignment)

                            <tr>
                                <th>Reason for Reassignment</th>

                                <td style="padding:0;">
                                    <textarea
                                        name="release_reason"
                                        id="release_reason"
                                        rows="3"
                                        class="w-100"
                                        style="width:100%;"
                                        required
                                        placeholder="Explain why the previous assignment is being changed"
                                    >{{ old('release_reason') }}</textarea>
                                </td>
                            </tr>

                        @endif

                        <tr>
                            <th></th>

                            <td style="padding:0;">
                                <button type="submit" class="btn btn-primary">
                                    {{ $maintenanceRequest->activeAssignment
                                        ? 'Reassign Task'
                                        : 'Assign Task' }}
                                </button>
                            </td>
                        </tr>

                    </tbody>
                </table>

            </form>

        </div>
    </section>

@endif


{{-- TECHNICIAN ACKNOWLEDGEMENT --}}
@if($canAcknowledge)

    <section class="content-section">

        <div class="panel-heading">
            Technician Acknowledgement
        </div>

        <div class="panel-body">

            <table class="data-table">
                <tbody>

                    <tr>
                        <th style="width:25%;">Responsibility</th>

                        <td>
                            You are the assigned technician for this complaint.
                            Acknowledge responsibility before starting the work.
                        </td>
                    </tr>

                    <tr>
                        <th></th>

                        <td style="padding:0;">
                            <form
                                method="POST"
                                action="{{ route(
                                    'maintenance.assignments.acknowledge',
                                    $maintenanceRequest->activeAssignment
                                ) }}"
                            >
                                @csrf

                                <button type="submit" class="btn btn-primary">
                                    Acknowledge Assignment
                                </button>
                            </form>
                        </td>
                    </tr>

                </tbody>
            </table>

        </div>
    </section>

@endif


<script>
    document.addEventListener('DOMContentLoaded', function () {

        const departmentSelect = document.getElementById('department_id');
        const technicianSelect = document.getElementById('assigned_to');

        if (!departmentSelect || !technicianSelect) {
            return;
        }

        function filterTechnicians() {

            const departmentId = departmentSelect.value;
            const previousValue = technicianSelect.value;

            Array.from(technicianSelect.options).forEach(function (option) {

                if (!option.value) {
                    option.hidden = false;
                    return;
                }

                const allowedDepartments = (
                    option.dataset.departments || ''
                ).split(',');

                const allowed =
                    departmentId !== '' &&
                    (
                        allowedDepartments.includes('global') ||
                        allowedDepartments.includes(departmentId)
                    );

                option.hidden = !allowed;
            });

            const selectedOption = technicianSelect.options[
                technicianSelect.selectedIndex
            ];

            if (
                selectedOption &&
                selectedOption.value &&
                selectedOption.hidden
            ) {
                technicianSelect.value = '';
            } else if (previousValue) {
                technicianSelect.value = previousValue;
            }
        }

        departmentSelect.addEventListener('change', filterTechnicians);

        filterTechnicians();
    });
</script>
