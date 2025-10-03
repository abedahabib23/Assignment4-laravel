@extends('layouts.app')

@section('title', 'Task Management')

@section('styles')
<style>
    :root {
        --primary: #4f46e5;
        --primary-dark: #4338ca;
        --success: #10b981;
        --danger: #ef4444;
        --warning: #f59e0b;
        --gray-50: #f9fafb;
        --gray-100: #f3f4f6;
        --gray-200: #e5e7eb;
        --gray-300: #d1d5db;
        --gray-600: #4b5563;
        --gray-700: #374151;
        --gray-900: #111827;
    }

    body {
        background-color: var(--gray-50);
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
    }

    .page-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 3rem 0 2.5rem 0;
        margin-bottom: 2rem;
        position: relative;
        overflow: hidden;
    }

    .page-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        opacity: 0.3;
    }

    .page-header .container {
        position: relative;
        z-index: 1;
    }

    .page-header h1 {
        font-size: 2.5rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
        text-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .page-header p {
        font-size: 1.125rem;
        opacity: 0.9;
    }

    .header-icon {
        width: 50px;
        height: 50px;
        background: rgba(255,255,255,0.2);
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        margin-right: 1rem;
        backdrop-filter: blur(10px);
    }

    .stats-card {
        background: white;
        border-radius: 0.75rem;
        padding: 1.5rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .stats-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .stats-number {
        font-size: 2rem;
        font-weight: 700;
        color: var(--gray-900);
    }

    .stats-label {
        color: var(--gray-600);
        font-size: 0.875rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .filter-card {
        background: white;
        border-radius: 0.75rem;
        padding: 1.5rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        margin-bottom: 1.5rem;
    }

    .task-card {
        background: white;
        border-radius: 0.75rem;
        padding: 1.25rem;
        margin-bottom: 1rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        transition: all 0.2s;
        border-left: 4px solid transparent;
    }

    .task-card:hover {
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        transform: translateX(4px);
    }

    .task-card.completed {
        border-left-color: var(--success);
        background-color: #f0fdf4;
    }

    .task-card.pending {
        border-left-color: var(--warning);
    }

    .task-title {
        font-size: 1.125rem;
        font-weight: 600;
        color: var(--gray-900);
        margin-bottom: 0.5rem;
    }

    .task-card.completed .task-title {
        text-decoration: line-through;
        color: var(--gray-600);
    }

    .task-description {
        color: var(--gray-600);
        font-size: 0.875rem;
        margin-bottom: 0.75rem;
    }

    .task-meta {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        align-items: center;
        font-size: 0.875rem;
        color: var(--gray-600);
    }

    .tag-badge {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 500;
        background-color: var(--primary);
        color: white;
    }

    .btn-primary {
        background: var(--primary);
        border: none;
        padding: 0.625rem 1.25rem;
        border-radius: 0.5rem;
        font-weight: 500;
        transition: all 0.2s;
    }

    .btn-primary:hover {
        background: var(--primary-dark);
        transform: translateY(-1px);
        box-shadow: 0 4px 6px rgba(79, 70, 229, 0.3);
    }

    .btn-sm {
        padding: 0.375rem 0.75rem;
        font-size: 0.875rem;
    }

    .btn-success { background: var(--success); border: none; }
    .btn-danger { background: var(--danger); border: none; }
    .btn-warning { background: var(--warning); border: none; }

    .btn-success:hover, .btn-danger:hover, .btn-warning:hover {
        filter: brightness(0.9);
        transform: translateY(-1px);
    }

    .form-control, .form-select {
        border: 2px solid var(--gray-200);
        border-radius: 0.5rem;
        padding: 0.625rem 0.875rem;
        transition: border-color 0.2s;
    }

    .form-control:focus, .form-select:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    }

    .modal-content {
        border-radius: 1rem;
        border: none;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    }

    .modal-header {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        color: white;
        border-radius: 1rem 1rem 0 0;
        border: none;
    }

    .toast {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        min-width: 300px;
        background: white;
        border-radius: 0.75rem;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        padding: 1rem;
        transform: translateX(400px);
        transition: transform 0.3s ease;
    }

    .toast.show {
        transform: translateX(0);
    }

    .toast.success { border-left: 4px solid var(--success); }
    .toast.error { border-left: 4px solid var(--danger); }
    .toast.info { border-left: 4px solid var(--primary); }

    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
        color: var(--gray-600);
    }

    .empty-state svg {
        width: 100px;
        height: 100px;
        margin-bottom: 1rem;
        opacity: 0.5;
    }

    .pagination {
        gap: 0.5rem;
    }

    .page-link {
        border-radius: 0.5rem;
        border: 2px solid var(--gray-200);
        color: var(--gray-700);
        padding: 0.5rem 0.875rem;
    }

    .page-item.active .page-link {
        background: var(--primary);
        border-color: var(--primary);
    }

    .loading-spinner {
        display: inline-block;
        width: 1.5rem;
        height: 1.5rem;
        border: 3px solid var(--gray-200);
        border-top-color: var(--primary);
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
    }

    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    .task-actions {
        display: flex;
        gap: 0.5rem;
        margin-top: 0.75rem;
    }

    .checkbox-wrapper {
        position: relative;
        display: inline-block;
    }

    .checkbox-wrapper input[type="checkbox"] {
        width: 1.25rem;
        height: 1.25rem;
        cursor: pointer;
        accent-color: var(--success);
    }
</style>
@endsection

@section('content')
<!-- Toast Container -->
<div id="toastContainer"></div>

<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <div class="header-icon">
                    <i class="fas fa-tasks"></i>
                </div>
                <div>
                    <h1 class="mb-1">Task Management</h1>
                    <p class="mb-0">Organize, track, and accomplish your goals efficiently</p>
                </div>
            </div>
            <button class="btn btn-light btn-lg shadow-sm" onclick="openCreateModal()">
                <i class="fas fa-plus-circle me-2"></i>New Task
            </button>
        </div>
    </div>
</div>

<div class="container">
    <!-- Stats Cards -->
    <div class="row mb-4" id="statsCards">
        <div class="col-md-3 mb-3">
            <div class="stats-card">
                <div class="stats-number" id="totalTasks">0</div>
                <div class="stats-label">Total Tasks</div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stats-card">
                <div class="stats-number text-success" id="completedTasks">0</div>
                <div class="stats-label">Completed</div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stats-card">
                <div class="stats-number text-warning" id="pendingTasks">0</div>
                <div class="stats-label">Pending</div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stats-card">
                <div class="stats-number text-primary" id="completionRate">0%</div>
                <div class="stats-label">Completion Rate</div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="filter-card">
        <div class="row g-3">
            <div class="col-md-4">
                <input type="text" id="searchInput" class="form-control" placeholder="🔍 Search tasks...">
            </div>
            <div class="col-md-3">
                <select id="statusFilter" class="form-select">
                    <option value="">All Status</option>
                    <option value="0">Pending</option>
                    <option value="1">Completed</option>
                </select>
            </div>
            <div class="col-md-2">
                <select id="sortBy" class="form-select">
                    <option value="created_at">Created Date</option>
                    <option value="title">Title</option>
                    <option value="is_completed">Status</option>
                </select>
            </div>
            <div class="col-md-2">
                <select id="sortOrder" class="form-select">
                    <option value="desc">Descending</option>
                    <option value="asc">Ascending</option>
                </select>
            </div>
            <div class="col-md-1">
                <button class="btn btn-outline-secondary w-100" onclick="resetFilters()" title="Reset Filters">
                    <i class="fas fa-redo"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Tasks List -->
    <div id="tasksList">
        <div class="text-center py-5">
            <div class="loading-spinner"></div>
            <p class="mt-3 text-muted">Loading tasks...</p>
        </div>
    </div>

    <!-- Pagination -->
    <nav class="mt-4 mb-5">
        <ul class="pagination justify-content-center" id="pagination"></ul>
    </nav>
</div>

<!-- Create/Edit Task Modal -->
<div class="modal fade" id="taskModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Create New Task</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="taskForm">
                    <input type="hidden" id="taskId">
                    <div class="mb-3">
                        <label class="form-label">Title *</label>
                        <input type="text" class="form-control" id="taskTitle" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" id="taskDescription" rows="4"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Due Date</label>
                        <input type="date" class="form-control" id="taskDueDate">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Priority</label>
                        <select class="form-select" id="taskPriority">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="taskCompleted">
                            <label class="form-check-label" for="taskCompleted">
                                Mark as completed
                            </label>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveTask()">
                    <i class="fas fa-save me-2"></i>Save Task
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
                <p>Are you sure you want to delete this task?</p>
                <p class="text-muted mb-0"><strong id="deleteTaskTitle"></strong></p>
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
let currentPage = 1;
let currentTaskId = null;
let deleteTaskId = null;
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

// Load Tasks
async function loadTasks(page = 1) {
    currentPage = page;
    const search = document.getElementById('searchInput').value.trim();
    const status = document.getElementById('statusFilter').value;
    const sortBy = document.getElementById('sortBy').value;
    const sortOrder = document.getElementById('sortOrder').value;

    const params = {
        page: page,
        per_page: 10,
        search: search,
        is_completed: status,
        sort_by: sortBy,
        sort_order: sortOrder
    };

    try {
        const response = await axios.get('/api/tasks', { params });
        const { data, meta } = response.data.data;

        renderTasks(data);
        renderPagination(meta);
        updateStats(data, meta.total);

    } catch (error) {
        console.error('Error loading tasks:', error);
        showToast('Failed to load tasks', 'error');
        document.getElementById('tasksList').innerHTML = `
            <div class="empty-state">
                <p class="text-danger">Error loading tasks. Please try again.</p>
            </div>
        `;
    }
}

// Render Tasks
function renderTasks(tasks) {
    const container = document.getElementById('tasksList');

    if (tasks.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                </svg>
                <h5>No tasks found</h5>
                <p>Start by creating your first task!</p>
                <button class="btn btn-primary" onclick="openCreateModal()">
                    <i class="fas fa-plus me-2"></i>Create Task
                </button>
            </div>
        `;
        return;
    }

    let html = '';
    tasks.forEach(task => {
        const tags = task.tags ? task.tags.map(tag =>
            `<span class="tag-badge">${tag.name}</span>`
        ).join(' ') : '';

        html += `
            <div class="task-card ${task.is_completed ? 'completed' : 'pending'}">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center gap-3">
                            <div class="checkbox-wrapper">
                                <input type="checkbox"
                                       class="form-check-input"
                                       ${task.is_completed ? 'checked' : ''}
                                       onchange="toggleTaskStatus(${task.id}, this.checked)"
                                       title="Mark as ${task.is_completed ? 'pending' : 'completed'}">
                            </div>
                            <div class="flex-grow-1">
                                <div class="task-title">${escapeHtml(task.title)}</div>
                            </div>
                        </div>

                        ${task.description ? `<div class="task-description">${escapeHtml(task.description)}</div>` : ''}

                        <div class="task-meta">
                            ${task.due_date ? `<span><i class="far fa-calendar me-1"></i>${formatDate(task.due_date)}</span>` : ''}
                            ${task.priority ? `<span class="badge bg-${getPriorityColor(task.priority)}">${task.priority}</span>` : ''}
                            ${tags}
                            <span class="text-muted">Created: ${formatDate(task.created_at)}</span>
                        </div>
                    </div>

                    <div class="task-actions">
                        <button class="btn btn-sm btn-primary" onclick="editTask(${task.id})" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="deleteTask(${task.id}, '${escapeHtml(task.title)}')" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;
}

// Render Pagination
function renderPagination(meta) {
    const container = document.getElementById('pagination');
    let html = '';

    // Previous button
    html += `
        <li class="page-item ${meta.current_page === 1 ? 'disabled' : ''}">
            <a class="page-link" href="#" onclick="loadTasks(${meta.current_page - 1}); return false;">
                <i class="fas fa-chevron-left"></i>
            </a>
        </li>
    `;

    // Page numbers
    for (let i = 1; i <= meta.last_page; i++) {
        if (i === 1 || i === meta.last_page || (i >= meta.current_page - 1 && i <= meta.current_page + 1)) {
            html += `
                <li class="page-item ${i === meta.current_page ? 'active' : ''}">
                    <a class="page-link" href="#" onclick="loadTasks(${i}); return false;">${i}</a>
                </li>
            `;
        } else if (i === meta.current_page - 2 || i === meta.current_page + 2) {
            html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
        }
    }

    // Next button
    html += `
        <li class="page-item ${meta.current_page === meta.last_page ? 'disabled' : ''}">
            <a class="page-link" href="#" onclick="loadTasks(${meta.current_page + 1}); return false;">
                <i class="fas fa-chevron-right"></i>
            </a>
        </li>
    `;

    container.innerHTML = html;
}

// Update Stats
function updateStats(tasks, total) {
    const completed = tasks.filter(t => t.is_completed).length;
    const pending = tasks.filter(t => !t.is_completed).length;
    const rate = total > 0 ? Math.round((completed / total) * 100) : 0;

    document.getElementById('totalTasks').textContent = total;
    document.getElementById('completedTasks').textContent = completed;
    document.getElementById('pendingTasks').textContent = pending;
    document.getElementById('completionRate').textContent = rate + '%';
}

// Toggle Task Status
async function toggleTaskStatus(taskId, isCompleted) {
    try {
        await axios.patch(`/api/tasks/${taskId}`, {
            is_completed: isCompleted ? 1 : 0
        });

        showToast(`Task marked as ${isCompleted ? 'completed' : 'pending'}`, 'success');
        loadTasks(currentPage);

    } catch (error) {
        console.error('Error updating task:', error);
        showToast('Failed to update task status', 'error');
        loadTasks(currentPage);
    }
}

// Open Create Modal
function openCreateModal() {
    currentTaskId = null;
    document.getElementById('modalTitle').textContent = 'Create New Task';
    document.getElementById('taskForm').reset();
    document.getElementById('taskId').value = '';
    const modal = new window.bootstrap.Modal(document.getElementById('taskModal'));
    modal.show();
}

// Edit Task
async function editTask(taskId) {
    try {
        const response = await axios.get(`/api/tasks/${taskId}`);
        const task = response.data;

        currentTaskId = taskId;
        document.getElementById('modalTitle').textContent = 'Edit Task';
        document.getElementById('taskId').value = taskId;
        document.getElementById('taskTitle').value = task.title || '';
        document.getElementById('taskDescription').value = task.description || '';
        document.getElementById('taskDueDate').value = task.due_date || '';
        document.getElementById('taskPriority').value = task.priority || 'medium';
        document.getElementById('taskCompleted').checked = task.is_completed || false;

        const modal = new window.bootstrap.Modal(document.getElementById('taskModal'));
        modal.show();

    } catch (error) {
        console.error('Error loading task:', error);
        showToast('Failed to load task details', 'error');
    }
}

// Save Task
async function saveTask() {
    const taskId = document.getElementById('taskId').value;
    const data = {
        title: document.getElementById('taskTitle').value.trim(),
        description: document.getElementById('taskDescription').value.trim(),
        due_date: document.getElementById('taskDueDate').value || null,
        priority: document.getElementById('taskPriority').value,
        is_completed: document.getElementById('taskCompleted').checked ? 1 : 0
    };

    if (!data.title) {
        showToast('Please enter a task title', 'error');
        return;
    }

    try {
        if (taskId) {
            await axios.patch(`/api/tasks/${taskId}`, data);
            showToast('Task updated successfully', 'success');
        } else {
            await axios.post('/api/tasks', data);
            showToast('Task created successfully', 'success');
        }

        const modalEl = document.getElementById('taskModal');
        const modal = window.bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();
        loadTasks(currentPage);

    } catch (error) {
        console.error('Error saving task:', error);
        showToast(error.response?.data?.message || 'Failed to save task', 'error');
    }
}

// Delete Task
function deleteTask(taskId, taskTitle) {
    deleteTaskId = taskId;
    document.getElementById('deleteTaskTitle').textContent = taskTitle;
    const modal = new window.bootstrap.Modal(document.getElementById('deleteModal'));
    modal.show();
}

// Confirm Delete
async function confirmDelete() {
    try {
        await axios.delete(`/api/tasks/${deleteTaskId}`);
        showToast('Task deleted successfully', 'success');
        const modalEl = document.getElementById('deleteModal');
        const modal = window.bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();
        loadTasks(currentPage);

    } catch (error) {
        console.error('Error deleting task:', error);
        showToast('Failed to delete task', 'error');
    }
}

// Reset Filters
function resetFilters() {
    document.getElementById('searchInput').value = '';
    document.getElementById('statusFilter').value = '';
    document.getElementById('sortBy').value = 'created_at';
    document.getElementById('sortOrder').value = 'desc';
    loadTasks(1);
}

// Utility Functions
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}

function getPriorityColor(priority) {
    const colors = { low: 'info', medium: 'warning', high: 'danger' };
    return colors[priority] || 'secondary';
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    loadTasks();

    // Search with debounce
    let searchTimeout;
    document.getElementById('searchInput').addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => loadTasks(1), 500);
    });

    // Filter change handlers
    document.getElementById('statusFilter').addEventListener('change', () => loadTasks(1));
    document.getElementById('sortBy').addEventListener('change', () => loadTasks(1));
    document.getElementById('sortOrder').addEventListener('change', () => loadTasks(1));
});
</script>
@endpush
