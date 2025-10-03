@extends('layouts.app')

@section('title', 'My Dashboard')

@section('styles')
@include('layouts.styles')

<style>
    :root {
        --primary: #4f46e5;
        --primary-dark: #4338ca;
        --success: #10b981;
        --danger: #ef4444;
        --warning: #f59e0b;
        --info: #3b82f6;
        --gray-50: #f9fafb;
        --gray-100: #f3f4f6;
        --gray-200: #e5e7eb;
        --gray-600: #4b5563;
        --gray-900: #111827;
    }

    body {
        background-color: var(--gray-50);
    }

    .page-header {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        color: white;
        padding: 2rem 0;
        margin-bottom: 2rem;
        border-radius: 0 0 1rem 1rem;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }

    .stats-card {
        background: white;
        border-radius: 0.75rem;
        padding: 1.5rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        transition: transform 0.2s, box-shadow 0.2s;
        height: 100%;
    }

    .stats-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .icon-wrapper {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        color: white;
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
        margin-top: 0.25rem;
    }

    .dashboard-card {
        background: white;
        border-radius: 0.75rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        overflow: hidden;
    }

    .card-header {
        padding: 1.25rem 1.5rem;
        border-bottom: 1px solid var(--gray-200);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .card-header h5 {
        margin: 0;
        font-size: 1.125rem;
        font-weight: 600;
        color: var(--gray-900);
    }

    .card-body {
        padding: 1.5rem;
    }

    .task-item {
        padding: 1rem;
        border-bottom: 1px solid var(--gray-200);
        transition: background-color 0.2s;
    }

    .task-item:last-child {
        border-bottom: none;
    }

    .task-item:hover {
        background-color: var(--gray-50);
    }

    .task-item.completed {
        opacity: 0.6;
    }

    .task-item.completed .task-title {
        text-decoration: line-through;
    }

    .task-item.overdue {
        background-color: #fef2f2;
        border-left: 3px solid var(--danger);
    }

    .task-title {
        font-weight: 600;
        color: var(--gray-900);
        margin-bottom: 0.25rem;
    }

    .task-description {
        font-size: 0.875rem;
        color: var(--gray-600);
        margin-bottom: 0.5rem;
    }

    .task-meta {
        display: flex;
        gap: 0.75rem;
        flex-wrap: wrap;
        font-size: 0.875rem;
        color: var(--gray-600);
    }

    .compact-task-item {
        padding: 0.75rem;
        border-bottom: 1px solid var(--gray-200);
        transition: background-color 0.2s;
    }

    .compact-task-item:last-child {
        border-bottom: none;
    }

    .compact-task-item:hover {
        background-color: var(--gray-50);
    }

    .compact-task-title {
        font-size: 0.875rem;
        font-weight: 500;
        color: var(--gray-900);
    }

    .activity-item {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1rem;
        border-bottom: 1px solid var(--gray-200);
    }

    .activity-item:last-child {
        border-bottom: none;
    }

    .activity-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        flex-shrink: 0;
    }

    .activity-content {
        flex-grow: 1;
    }

    .activity-title {
        font-weight: 500;
        color: var(--gray-900);
        font-size: 0.875rem;
    }

    .activity-time {
        font-size: 0.75rem;
        color: var(--gray-600);
    }

    .empty-message {
        text-align: center;
        padding: 3rem 1rem;
        color: var(--gray-600);
    }

    .empty-message i {
        font-size: 3rem;
        opacity: 0.3;
        margin-bottom: 1rem;
    }

    .progress-stat {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.75rem 1rem;
        background-color: var(--gray-50);
        border-radius: 0.5rem;
    }

    .progress-label {
        font-size: 0.875rem;
        color: var(--gray-600);
    }

    .progress-value {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--primary);
    }

    .loading-spinner {
        display: inline-block;
        width: 2rem;
        height: 2rem;
        border: 3px solid var(--gray-200);
        border-top-color: var(--primary);
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
    }

    @keyframes spin {
        to { transform: rotate(360deg); }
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

    .checkbox-wrapper input[type="checkbox"] {
        width: 1.25rem;
        height: 1.25rem;
        cursor: pointer;
        accent-color: var(--success);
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

    .btn-outline-primary {
        border: 2px solid var(--primary);
        color: var(--primary);
        transition: all 0.2s;
    }

    .btn-outline-primary:hover {
        background: var(--primary);
        color: white;
        transform: translateY(-1px);
    }

    .btn-outline-success {
        border: 2px solid var(--success);
        color: var(--success);
        transition: all 0.2s;
    }

    .btn-outline-success:hover {
        background: var(--success);
        color: white;
        transform: translateY(-1px);
    }

    .btn-outline-info {
        border: 2px solid var(--info);
        color: var(--info);
        transition: all 0.2s;
    }

    .btn-outline-info:hover {
        background: var(--info);
        color: white;
        transform: translateY(-1px);
    }

    @media (max-width: 768px) {
        .stats-number {
            font-size: 1.5rem;
        }

        .page-header h1 {
            font-size: 1.5rem;
        }

        .card-header h5 {
            font-size: 1rem;
        }
    }
</style>
@endsection

@section('content')
<!-- Toast Container -->
<div id="toastContainer"></div>

<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h1 class="mb-1">Welcome back, <span id="userName">User</span>! 👋</h1>
                <p class="mb-0 opacity-75">Here's what's happening with your tasks today</p>
            </div>
            <div class="d-flex gap-2 mt-2 mt-md-0">
                <button class="btn btn-light" onclick="refreshDashboard()">
                    <i class="fas fa-sync-alt me-2"></i>Refresh
                </button>
                <button class="btn btn-light" onclick="openCreateModal()">
                    <i class="fas fa-plus me-2"></i>New Task
                </button>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <!-- Quick Stats -->
    <div class="row mb-4">
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="stats-card">
                <div class="d-flex align-items-center">
                    <div class="icon-wrapper bg-primary me-3">
                        <i class="fas fa-tasks"></i>
                    </div>
                    <div>
                        <div class="stats-number" id="myTotalTasks">0</div>
                        <div class="stats-label">My Tasks</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="stats-card">
                <div class="d-flex align-items-center">
                    <div class="icon-wrapper bg-success me-3">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div>
                        <div class="stats-number text-success" id="myCompletedTasks">0</div>
                        <div class="stats-label">Completed</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="stats-card">
                <div class="d-flex align-items-center">
                    <div class="icon-wrapper bg-warning me-3">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div>
                        <div class="stats-number text-warning" id="myPendingTasks">0</div>
                        <div class="stats-label">In Progress</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="stats-card">
                <div class="d-flex align-items-center">
                    <div class="icon-wrapper bg-danger me-3">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div>
                        <div class="stats-number text-danger" id="myOverdueTasks">0</div>
                        <div class="stats-label">Overdue</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Row -->
    <div class="row">
        <!-- Left Column -->
        <div class="col-lg-8 mb-4">
            <!-- Today's Tasks -->
            <div class="dashboard-card mb-4">
                <div class="card-header">
                    <h5><i class="fas fa-calendar-day me-2"></i>Today's Tasks</h5>
                    <span class="badge bg-primary" id="todayCount">0</span>
                </div>
                <div class="card-body" id="todayTasks">
                    <div class="text-center py-4">
                        <div class="loading-spinner"></div>
                        <p class="mt-3 text-muted">Loading...</p>
                    </div>
                </div>
            </div>

            <!-- Upcoming Tasks -->
            <div class="dashboard-card mb-4">
                <div class="card-header">
                    <h5><i class="fas fa-calendar-week me-2"></i>Upcoming Tasks</h5>
                    <span class="badge bg-info" id="upcomingCount">0</span>
                </div>
                <div class="card-body" id="upcomingTasks">
                    <div class="text-center py-4">
                        <div class="loading-spinner"></div>
                        <p class="mt-3 text-muted">Loading...</p>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h5><i class="fas fa-history me-2"></i>Recent Activity</h5>
                </div>
                <div class="card-body" id="recentActivity">
                    <div class="text-center py-4">
                        <div class="loading-spinner"></div>
                        <p class="mt-3 text-muted">Loading...</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column -->
        <div class="col-lg-4">
            <!-- Priority Tasks -->
            <div class="dashboard-card mb-4">
                <div class="card-header">
                    <h5><i class="fas fa-fire me-2"></i>High Priority</h5>
                    <span class="badge bg-danger" id="highPriorityCount">0</span>
                </div>
                <div class="card-body" id="highPriorityTasks">
                    <div class="text-center py-4">
                        <div class="loading-spinner"></div>
                        <p class="mt-3 text-muted">Loading...</p>
                    </div>
                </div>
            </div>

            <!-- Progress Chart -->
            <div class="dashboard-card mb-4">
                <div class="card-header">
                    <h5><i class="fas fa-chart-pie me-2"></i>My Progress</h5>
                </div>
                <div class="card-body text-center">
                    <canvas id="progressChart" style="max-height: 200px;"></canvas>
                    <div class="mt-3">
                        <div class="progress-stat">
                            <span class="progress-label">Completion Rate</span>
                            <span class="progress-value" id="myCompletionRate">0%</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h5><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <button class="btn btn-outline-primary" onclick="viewAllTasks()">
                            <i class="fas fa-list me-2"></i>View All Tasks
                        </button>
                        <button class="btn btn-outline-success" onclick="viewCompletedTasks()">
                            <i class="fas fa-check-double me-2"></i>Completed Tasks
                        </button>
                        <button class="btn btn-outline-info" onclick="viewAnalytics()">
                            <i class="fas fa-chart-line me-2"></i>Analytics
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Task Modal -->
<div class="modal fade" id="taskModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create New Task</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="taskForm">
                    <div class="mb-3">
                        <label class="form-label">Title *</label>
                        <input type="text" class="form-control" id="taskTitle" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" id="taskDescription" rows="3"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Due Date</label>
                            <input type="date" class="form-control" id="taskDueDate">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Priority</label>
                            <select class="form-select" id="taskPriority">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveTask()">
                    <i class="fas fa-save me-2"></i>Create Task
                </button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Global variables
const token = localStorage.getItem('token');
let progressChart = null;

// API Configuration
axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
axios.defaults.headers.common['Content-Type'] = 'application/json';
axios.defaults.headers.common['Accept'] = 'application/json';

// Toast Notification
function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    const icons = { success: '✓', error: '✕', info: 'ℹ' };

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

// Load User Data
async function loadUserData() {
    try {
        const response = await axios.get('/api/user');
        const user = response.data;
        document.getElementById('userName').textContent = user.name || 'User';
    } catch (error) {
        console.error('Error loading user data:', error);
    }
}

// Load Dashboard Data
async function loadDashboard() {
    try {
        const response = await axios.get('/api/tasks', {
            params: { per_page: 1000 }
        });

        const tasks = response.data.data.data;

        updateStats(tasks);
        renderTodayTasks(tasks);
        renderUpcomingTasks(tasks);
        renderHighPriorityTasks(tasks);
        renderRecentActivity(tasks);
        createProgressChart(tasks);

    } catch (error) {
        console.error('Error loading dashboard:', error);
        showToast('Failed to load dashboard data', 'error');
    }
}

// Update Stats
function updateStats(tasks) {
    const total = tasks.length;
    const completed = tasks.filter(t => t.is_completed).length;
    const pending = total - completed;

    const now = new Date();
    const overdue = tasks.filter(t => {
        if (!t.due_date || t.is_completed) return false;
        return new Date(t.due_date) < now;
    }).length;

    const rate = total > 0 ? Math.round((completed / total) * 100) : 0;

    document.getElementById('myTotalTasks').textContent = total;
    document.getElementById('myCompletedTasks').textContent = completed;
    document.getElementById('myPendingTasks').textContent = pending;
    document.getElementById('myOverdueTasks').textContent = overdue;
    document.getElementById('myCompletionRate').textContent = rate + '%';
}

// Render Today's Tasks
function renderTodayTasks(tasks) {
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const todayTasks = tasks.filter(t => {
        if (!t.due_date) return false;
        const dueDate = new Date(t.due_date);
        dueDate.setHours(0, 0, 0, 0);
        return dueDate.getTime() === today.getTime();
    });

    document.getElementById('todayCount').textContent = todayTasks.length;

    const container = document.getElementById('todayTasks');
    if (todayTasks.length === 0) {
        container.innerHTML = '<div class="empty-message"><i class="fas fa-calendar-check"></i><p>No tasks due today. Great job!</p></div>';
        return;
    }

    container.innerHTML = todayTasks.map(task => renderTaskItem(task)).join('');
}

// Render Upcoming Tasks
function renderUpcomingTasks(tasks) {
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const nextWeek = new Date(today);
    nextWeek.setDate(today.getDate() + 7);

    const upcomingTasks = tasks.filter(t => {
        if (!t.due_date || t.is_completed) return false;
        const dueDate = new Date(t.due_date);
        return dueDate > today && dueDate <= nextWeek;
    }).slice(0, 5);

    document.getElementById('upcomingCount').textContent = upcomingTasks.length;

    const container = document.getElementById('upcomingTasks');
    if (upcomingTasks.length === 0) {
        container.innerHTML = '<div class="empty-message"><i class="fas fa-inbox"></i><p>No upcoming tasks in the next 7 days</p></div>';
        return;
    }

    container.innerHTML = upcomingTasks.map(task => renderTaskItem(task)).join('');
}

// Render High Priority Tasks
function renderHighPriorityTasks(tasks) {
    const highPriorityTasks = tasks.filter(t =>
        t.priority === 'high' && !t.is_completed
    ).slice(0, 5);

    document.getElementById('highPriorityCount').textContent = highPriorityTasks.length;

    const container = document.getElementById('highPriorityTasks');
    if (highPriorityTasks.length === 0) {
        container.innerHTML = '<div class="empty-message"><i class="fas fa-check"></i><p>No high priority tasks!</p></div>';
        return;
    }

    container.innerHTML = highPriorityTasks.map(task => renderCompactTaskItem(task)).join('');
}

// Render Recent Activity
function renderRecentActivity(tasks) {
    const recentTasks = tasks
        .sort((a, b) => new Date(b.updated_at) - new Date(a.updated_at))
        .slice(0, 5);

    const container = document.getElementById('recentActivity');
    if (recentTasks.length === 0) {
        container.innerHTML = '<div class="empty-message"><i class="fas fa-history"></i><p>No recent activity</p></div>';
        return;
    }

    container.innerHTML = recentTasks.map(task => `
        <div class="activity-item">
            <div class="activity-icon ${task.is_completed ? 'bg-success' : 'bg-warning'}">
                <i class="fas fa-${task.is_completed ? 'check' : 'clock'}"></i>
            </div>
            <div class="activity-content">
                <div class="activity-title">${escapeHtml(task.title)}</div>
                <div class="activity-time">${getTimeAgo(task.updated_at)}</div>
            </div>
            <div class="activity-status">
                <span class="badge bg-${task.is_completed ? 'success' : 'warning'}">
                    ${task.is_completed ? 'Completed' : 'Updated'}
                </span>
            </div>
        </div>
    `).join('');
}

// Render Task Item
function renderTaskItem(task) {
    const isOverdue = task.due_date && new Date(task.due_date) < new Date() && !task.is_completed;

    return `
        <div class="task-item ${task.is_completed ? 'completed' : ''} ${isOverdue ? 'overdue' : ''}">
            <div class="d-flex align-items-start gap-3">
                <div class="checkbox-wrapper">
                    <input type="checkbox"
                           class="form-check-input"
                           ${task.is_completed ? 'checked' : ''}
                           onchange="toggleTaskStatus(${task.id}, this.checked)">
                </div>
                <div class="flex-grow-1">
                    <div class="task-title">${escapeHtml(task.title)}</div>
                    ${task.description ? `<div class="task-description">${escapeHtml(task.description)}</div>` : ''}
                    <div class="task-meta">
                        ${task.due_date ? `<span><i class="far fa-calendar me-1"></i>${formatDate(task.due_date)}</span>` : ''}
                        ${task.priority ? `<span class="badge bg-${getPriorityColor(task.priority)}">${task.priority}</span>` : ''}
                    </div>
                </div>
            </div>
        </div>
    `;
}

// Render Compact Task Item
function renderCompactTaskItem(task) {
    return `
        <div class="compact-task-item">
            <div class="d-flex align-items-center gap-2">
                <input type="checkbox"
                       class="form-check-input"
                       onchange="toggleTaskStatus(${task.id}, this.checked)">
                <div class="flex-grow-1">
                    <div class="compact-task-title">${escapeHtml(task.title)}</div>
                    ${task.due_date ? `<small class="text-muted"><i class="far fa-calendar me-1"></i>${formatDate(task.due_date)}</small>` : ''}
                </div>
            </div>
        </div>
    `;
}

// Create Progress Chart
function createProgressChart(tasks) {
    const ctx = document.getElementById('progressChart');
    const completed = tasks.filter(t => t.is_completed).length;
    const pending = tasks.length - completed;

    if (progressChart) progressChart.destroy();

    progressChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Completed', 'Pending'],
            datasets: [{
                data: [completed, pending],
                backgroundColor: ['#10b981', '#f59e0b'],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { padding: 15, font: { size: 12 } }
                }
            }
        }
    });
}

// Toggle Task Status
async function toggleTaskStatus(taskId, isCompleted) {
    try {
        await axios.patch(`/api/tasks/${taskId}`, {
            is_completed: isCompleted ? 1 : 0
        });

        showToast(`Task marked as ${isCompleted ? 'completed' : 'pending'}`, 'success');
        loadDashboard();

    } catch (error) {
        console.error('Error updating task:', error);
        showToast('Failed to update task status', 'error');
        loadDashboard();
    }
}

// Open Create Modal
function openCreateModal() {
    document.getElementById('taskForm').reset();
    const modal = new window.bootstrap.Modal(document.getElementById('taskModal'));
    modal.show();
}

// Save Task
async function saveTask() {
    const data = {
        title: document.getElementById('taskTitle').value.trim(),
        description: document.getElementById('taskDescription').value.trim(),
        due_date: document.getElementById('taskDueDate').value || null,
        priority: document.getElementById('taskPriority').value,
        is_completed: 0
    };

    if (!data.title) {
        showToast('Please enter a task title', 'error');
        return;
    }

    try {
        await axios.post('/api/tasks', data);
        showToast('Task created successfully', 'success');

        const modalEl = document.getElementById('taskModal');
        const modal = window.bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();

        loadDashboard();

    } catch (error) {
        console.error('Error saving task:', error);
        showToast(error.response?.data?.message || 'Failed to save task', 'error');
    }
}

// Refresh Dashboard
function refreshDashboard() {
    showToast('Refreshing dashboard...', 'info');
    loadDashboard();
}

// Navigation Functions
function viewAllTasks() {
    window.location.href = '/tasks';
}

function viewCompletedTasks() {
    window.location.href = '/tasks?status=completed';
}

function viewAnalytics() {
    window.location.href = '/analytics';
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

function getTimeAgo(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const seconds = Math.floor((now - date) / 1000);

    const intervals = {
        year: 31536000,
        month: 2592000,
        week: 604800,
        day: 86400,
        hour: 3600,
        minute: 60
    };

    for (const [unit, secondsInUnit] of Object.entries(intervals)) {
        const interval = Math.floor(seconds / secondsInUnit);
        if (interval >= 1) {
            return `${interval} ${unit}${interval > 1 ? 's' : ''} ago`;
        }
    }

    return 'just now';
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    loadUserData();
    loadDashboard();
});
</script>
