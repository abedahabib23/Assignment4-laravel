@extends('layouts.app')

@section('title', 'Manage Permissions')

@section('content')
<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="mb-1"><i class="fas fa-key me-2"></i>Assign Permissions to {{ $role->name }}</h1>
                <p class="mb-0">Select permissions for this role</p>
            </div>
            <a href="{{ route('roles.index') }}" class="btn btn-outline-light">
                <i class="fas fa-arrow-left me-2"></i>Back to Roles
            </a>
        </div>
    </div>
</div>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('roles.updatePermissions', $role) }}">
                        @csrf
                        @method('PUT')

                        <!-- Search Box -->
                        <div class="mb-4">
                            <input type="text"
                                   id="permissionSearch"
                                   class="form-control"
                                   placeholder="🔍 Search permissions..."
                                   onkeyup="filterPermissions()">
                        </div>

                        <!-- Permissions List -->
                        <div id="permissionsList">
                            @forelse($allPermissions as $permission)
                                <div class="permission-checkbox {{ in_array($permission->id, $assignedPermissions) ? 'checked' : '' }}"
                                     data-permission-name="{{ strtolower($permission->name) }}"
                                     onclick="toggleCheckbox(this)">
                                    <div class="form-check">
                                        <input class="form-check-input"
                                               type="checkbox"
                                               name="permissions[]"
                                               value="{{ $permission->id }}"
                                               id="perm_{{ $permission->id }}"
                                               {{ in_array($permission->id, $assignedPermissions) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="perm_{{ $permission->id }}">
                                            <strong>{{ $permission->name }}</strong>
                                            @if($permission->description)
                                                <br><small class="text-muted">{{ $permission->description }}</small>
                                            @endif
                                        </label>
                                    </div>
                                </div>
                            @empty
                                <p class="text-muted text-center">No permissions available</p>
                            @endforelse
                        </div>

                        <!-- Action Buttons -->
                        <div class="mt-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-check me-2"></i>Save Permissions
                            </button>
                            <a href="{{ route('roles.index') }}" class="btn btn-secondary">
                                Cancel
                            </a>
                            <button type="button" class="btn btn-outline-primary ms-auto" onclick="selectAll()">
                                <i class="fas fa-check-double me-2"></i>Select All
                            </button>
                            <button type="button" class="btn btn-outline-secondary" onclick="deselectAll()">
                                <i class="fas fa-times me-2"></i>Deselect All
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleCheckbox(element) {
        const checkbox = element.querySelector('input[type="checkbox"]');
        checkbox.checked = !checkbox.checked;

        if (checkbox.checked) {
            element.classList.add('checked');
        } else {
            element.classList.remove('checked');
        }
    }

    function filterPermissions() {
        const search = document.getElementById('permissionSearch').value.toLowerCase();
        const permissions = document.querySelectorAll('.permission-checkbox');

        permissions.forEach(permission => {
            const name = permission.getAttribute('data-permission-name');
            if (name.includes(search)) {
                permission.style.display = '';
            } else {
                permission.style.display = 'none';
            }
        });
    }

    function selectAll() {
        const checkboxes = document.querySelectorAll('#permissionsList input[type="checkbox"]');
        const containers = document.querySelectorAll('#permissionsList .permission-checkbox');

        checkboxes.forEach((checkbox, index) => {
            if (containers[index].style.display !== 'none') {
                checkbox.checked = true;
                containers[index].classList.add('checked');
            }
        });
    }

    function deselectAll() {
        const checkboxes = document.querySelectorAll('#permissionsList input[type="checkbox"]');
        const containers = document.querySelectorAll('#permissionsList .permission-checkbox');

        checkboxes.forEach((checkbox, index) => {
            if (containers[index].style.display !== 'none') {
                checkbox.checked = false;
                containers[index].classList.remove('checked');
            }
        });
    }
</script>

<style>
    .permission-checkbox {
        padding: 15px;
        border: 2px solid #e0e0e0;
        border-radius: 10px;
        margin-bottom: 10px;
        cursor: pointer;
        transition: all 0.3s;
    }

    .permission-checkbox:hover {
        border-color: #667eea;
        background-color: #f8f9ff;
    }

    .permission-checkbox.checked {
        border-color: #667eea;
        background-color: #f0f3ff;
    }

    .permission-checkbox .form-check-input {
        width: 20px;
        height: 20px;
        cursor: pointer;
    }

    .permission-checkbox .form-check-label {
        cursor: pointer;
        margin-left: 10px;
    }
</style>
@endsection
