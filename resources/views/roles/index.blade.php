@extends('layouts.app')

@section('title', 'Roles & Permissions')


@section('content')
<!-- Toast Container -->
<div id="toastContainer"></div>

<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <div class="header-icon">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div>
                    <h1 class="mb-1">Roles & Permissions</h1>
                    <p class="mb-0">Manage user roles and access control</p>
                </div>
            </div>
            <button class="btn btn-light btn-lg shadow-sm" onclick="openCreateRoleModal()">
                <i class="fas fa-plus-circle me-2"></i>New Role
            </button>
        </div>
    </div>
</div>

<div class="container">
    <!-- Stats -->
    <div class="row mb-4">
        <div class="col-md-6 mb-3">
            <div class="stats-card">
                <div class="stats-number" id="totalRoles">0</div>
                <div class="stats-label">Total Roles</div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="stats-card">
                <div class="stats-number" id="totalPermissions">0</div>
                <div class="stats-label">Total Permissions</div>
            </div>
        </div>
    </div>

    <!-- Search -->
    <div class="search-box">
        <input type="text" id="searchInput" class="form-control" placeholder="🔍 Search roles...">
    </div>

    <!-- Roles List -->
    <div id="rolesList">
        <div class="text-center py-5">
            <div class="loading-spinner"></div>
            <p class="mt-3 text-muted">Loading roles...</p>
        </div>
    </div>
</div>

<!-- Create/Edit Role Modal -->
<div class="modal fade" id="roleModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="roleModalTitle">Create New Role</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="roleForm">
                    <input type="hidden" id="roleId">
                    <div class="mb-3">
                        <label class="form-label">Role Name *</label>
                        <input type="text" class="form-control" id="roleName" required placeholder="e.g., Admin, Editor, Viewer">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" id="roleDescription" rows="3" placeholder="Describe what this role can do..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveRole()">
                    <i class="fas fa-save me-2"></i>Save Role
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Assign Permissions Modal -->
<div class="modal fade" id="permissionsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-key me-2"></i>Assign Permissions to <span id="permissionRoleName"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="permissionRoleId">
                <div class="mb-3">
                    <input type="text" id="permissionSearch" class="form-control" placeholder="🔍 Search permissions...">
                </div>
                <div id="permissionsList">
                    <div class="text-center py-3">
                        <div class="loading-spinner"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="savePermissions()">
                    <i class="fas fa-check me-2"></i>Save Permissions
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this role?</p>
                <p class="text-muted mb-0"><strong id="deleteRoleName"></strong></p>
                <div class="alert alert-warning mt-3 mb-0">
                    <i class="fas fa-exclamation-triangle me-2"></i>This action cannot be undone!
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="confirmDelete()">
                    <i class="fas fa-trash me-2"></i>Delete
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Global variables
let allRoles = [];
let allPermissions = [];
let currentRoleId = null;
let deleteRoleId = null;
const token = localStorage.getItem('token');

// API Configuration
axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
axios.defaults.headers.common['Content-Type'] = 'application/json';
axios.defaults.headers.common['Accept'] = 'application/json';

// Toast Notification
function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    const icons = {
        success: '✓',
        error: '✕',
        info: 'ℹ'
    };

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
        <div class="d-flex align-items-center">
            <span style="font-size: 1.5rem; margin-right: 0.75rem;">${icons[type]}</span>
            <div>
                <strong>${type.charAt(0).toUpperCase() + type.slice(1)}</strong>
                <div>${message}</div>
            </div>
        </div>
    `;

    container.appendChild(toast);
    setTimeout(() => toast.classList.add('show'), 100);

    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => container.removeChild(toast), 300);
    }, 4000);
}

// Load Roles
async function loadRoles() {
    try {
        const response = await axios.get('/api/roles');
        allRoles = response.data.data;
        renderRoles(allRoles);
        updateStats();
    } catch (error) {
        console.error('Error loading roles:', error);
        showToast('Failed to load roles', 'error');
        document.getElementById('rolesList').innerHTML = `
            <div class="empty-state">
                <p class="text-danger">Error loading roles. Please try again.</p>
            </div>
        `;
    }
}

// Render Roles
function renderRoles(roles) {
    const container = document.getElementById('rolesList');

    if (roles.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                </svg>
                <h5>No roles found</h5>
                <p>Start by creating your first role!</p>
                <button class="btn btn-primary" onclick="openCreateRoleModal()">
                    <i class="fas fa-plus me-2"></i>Create Role
                </button>
            </div>
        `;
        return;
    }

    let html = '';
    roles.forEach(role => {
        const permissions = role.permissions || [];
        const permissionBadges = permissions.slice(0, 5).map(p =>
            `<span class="permission-badge">${escapeHtml(p.name)}</span>`
        ).join('');
        const moreCount = permissions.length > 5 ? `<span class="permission-badge">+${permissions.length - 5} more</span>` : '';

        html += `
            <div class="role-card">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="flex-grow-1">
                        <div class="role-name">${escapeHtml(role.name)}</div>
                        ${role.description ? `<div class="role-description">${escapeHtml(role.description)}</div>` : ''}
                    </div>
                    <div class="role-actions">
                        <button class="btn btn-sm btn-info text-white" onclick="openPermissionsModal(${role.id}, '${escapeHtml(role.name)}')" title="Manage Permissions">
                            <i class="fas fa-key"></i>
                        </button>
                        <button class="btn btn-sm btn-primary" onclick="editRole(${role.id})" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="deleteRole(${role.id}, '${escapeHtml(role.name)}')" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="permission-count">${permissions.length} Permission${permissions.length !== 1 ? 's' : ''}</span>
                </div>

                ${permissions.length > 0 ? `
                    <div>
                        ${permissionBadges}
                        ${moreCount}
                    </div>
                ` : '<p class="text-muted mb-0"><small>No permissions assigned yet</small></p>'}
            </div>
        `;
    });

    container.innerHTML = html;
}

// Update Stats
function updateStats() {
    document.getElementById('totalRoles').textContent = allRoles.length;
    const totalPerms = new Set();
    allRoles.forEach(role => {
        (role.permissions || []).forEach(p => totalPerms.add(p.id));
    });
    document.getElementById('totalPermissions').textContent = totalPerms.size;
}

// Open Create Role Modal
function openCreateRoleModal() {
    currentRoleId = null;
    document.getElementById('roleModalTitle').textContent = 'Create New Role';
    document.getElementById('roleForm').reset();
    document.getElementById('roleId').value = '';
    const modal = new window.bootstrap.Modal(document.getElementById('roleModal'));
    modal.show();
}

// Edit Role
async function editRole(roleId) {
    try {
        const response = await axios.get(`/api/roles/${roleId}`);
        const role = response.data.data;

        currentRoleId = roleId;
        document.getElementById('roleModalTitle').textContent = 'Edit Role';
        document.getElementById('roleId').value = roleId;
        document.getElementById('roleName').value = role.name || '';
        document.getElementById('roleDescription').value = role.description || '';

        const modal = new window.bootstrap.Modal(document.getElementById('roleModal'));
        modal.show();
    } catch (error) {
        console.error('Error loading role:', error);
        showToast('Failed to load role details', 'error');
    }
}

// Save Role
async function saveRole() {
    const roleId = document.getElementById('roleId').value;
    const data = {
        name: document.getElementById('roleName').value.trim(),
        description: document.getElementById('roleDescription').value.trim()
    };

    if (!data.name) {
        showToast('Please enter a role name', 'error');
        return;
    }

    try {
        if (roleId) {
            await axios.put(`/api/roles/${roleId}`, data);
            showToast('Role updated successfully', 'success');
        } else {
            await axios.post('/api/roles', data);
            showToast('Role created successfully', 'success');
        }

        const modalEl = document.getElementById('roleModal');
        const modal = window.bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();

        loadRoles();
    } catch (error) {
        console.error('Error saving role:', error);
        showToast(error.response?.data?.message || 'Failed to save role', 'error');
    }
}

// Delete Role
function deleteRole(roleId, roleName) {
    deleteRoleId = roleId;
    document.getElementById('deleteRoleName').textContent = roleName;
    const modal = new window.bootstrap.Modal(document.getElementById('deleteModal'));
    modal.show();
}

// Confirm Delete
async function confirmDelete() {
    try {
        await axios.delete(`/api/roles/${deleteRoleId}`);
        showToast('Role deleted successfully', 'success');

        const modalEl = document.getElementById('deleteModal');
        const modal = window.bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();

        loadRoles();
    } catch (error) {
        console.error('Error deleting role:', error);
        showToast('Failed to delete role', 'error');
    }
}

// Open Permissions Modal
async function openPermissionsModal(roleId, roleName) {
    document.getElementById('permissionRoleId').value = roleId;
    document.getElementById('permissionRoleName').textContent = roleName;

    const modal = new window.bootstrap.Modal(document.getElementById('permissionsModal'));
    modal.show();

    await loadPermissions(roleId);
}

// Load Permissions
async function loadPermissions(roleId) {
    try {
        // Load all permissions
        const permsResponse = await axios.get('/api/permissions');
        allPermissions = permsResponse.data.data || [];

        // Load role with current permissions
        const roleResponse = await axios.get(`/api/roles/${roleId}`);
        const role = roleResponse.data.data;
        const assignedPermissions = (role.permissions || []).map(p => p.id);

        renderPermissions(allPermissions, assignedPermissions);
    } catch (error) {
        console.error('Error loading permissions:', error);
        showToast('Failed to load permissions', 'error');
    }
}

// Render Permissions
function renderPermissions(permissions, assignedIds = []) {
    const container = document.getElementById('permissionsList');

    if (permissions.length === 0) {
        container.innerHTML = '<p class="text-muted text-center">No permissions available</p>';
        return;
    }

    let html = '';
    permissions.forEach(perm => {
        const isChecked = assignedIds.includes(perm.id);
        html += `
            <div class="permission-checkbox ${isChecked ? 'checked' : ''}" onclick="togglePermissionCheckbox(this)">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" value="${perm.id}"
                           id="perm_${perm.id}" ${isChecked ? 'checked' : ''}>
                    <label class="form-check-label" for="perm_${perm.id}">
                        <strong>${escapeHtml(perm.name)}</strong>
                        ${perm.description ? `<br><small class="text-muted">${escapeHtml(perm.description)}</small>` : ''}
                    </label>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;
}

// Toggle Permission Checkbox
function togglePermissionCheckbox(element) {
    const checkbox = element.querySelector('input[type="checkbox"]');
    checkbox.checked = !checkbox.checked;

    if (checkbox.checked) {
        element.classList.add('checked');
    } else {
        element.classList.remove('checked');
    }
}

// Save Permissions
async function savePermissions() {
    const roleId = document.getElementById('permissionRoleId').value;
    const checkboxes = document.querySelectorAll('#permissionsList input[type="checkbox"]:checked');
    const permissions = Array.from(checkboxes).map(cb => parseInt(cb.value));

    try {
        await axios.post(`/api/roles/${roleId}/permissions`, { permissions });
        showToast('Permissions assigned successfully', 'success');

        const modalEl = document.getElementById('permissionsModal');
        const modal = window.bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();

        loadRoles();
    } catch (error) {
        console.error('Error saving permissions:', error);
        showToast('Failed to assign permissions', 'error');
    }
}

// Search Roles
function searchRoles(query) {
    const filtered = allRoles.filter(role =>
        role.name.toLowerCase().includes(query.toLowerCase()) ||
        (role.description && role.description.toLowerCase().includes(query.toLowerCase()))
    );
    renderRoles(filtered);
}

// Search Permissions
function searchPermissions(query) {
    const checkboxes = document.querySelectorAll('#permissionsList .permission-checkbox');
    checkboxes.forEach(checkbox => {
        const label = checkbox.querySelector('label').textContent.toLowerCase();
        if (label.includes(query.toLowerCase())) {
            checkbox.style.display = '';
        } else {
            checkbox.style.display = 'none';
        }
    });
}

// Utility Functions
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    loadRoles();

    // Search roles
    let searchTimeout;
    document.getElementById('searchInput').addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => searchRoles(this.value), 300);
    });

    // Search permissions
    document.getElementById('permissionSearch').addEventListener('input', function() {
        searchPermissions(this.value);
    });
});
</script>
@endpush
