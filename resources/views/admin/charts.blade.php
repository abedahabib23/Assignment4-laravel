@extends('layouts.app')

@section('title', 'Task Analytics')

@section('styles')
@include('layouts.styles')
@endsection

@section('content')
<!-- Toast Container -->
<div id="toastContainer"></div>

<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="mb-1">Task Analytics</h1>
                <p class="mb-0 opacity-75">Visualize your task data and productivity insights</p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-light" onclick="refreshCharts()">
                    <i class="fas fa-sync-alt me-2"></i>Refresh
                </button>
                <a href="/tasks" class="btn btn-light">
                    <i class="fas fa-arrow-left me-2"></i>Back to Tasks
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <!-- Quick Stats -->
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

    <!-- Charts Row 1 -->
    <div class="row mb-4">
        <!-- Task Status Distribution -->
        <div class="col-lg-6 mb-4">
            <div class="chart-card">
                <div class="chart-header">
                    <h5><i class="fas fa-chart-pie me-2"></i>Task Status Distribution</h5>
                    <p class="text-muted mb-0">Overview of completed vs pending tasks</p>
                </div>
                <div class="chart-body">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Priority Breakdown -->
        <div class="col-lg-6 mb-4">
            <div class="chart-card">
                <div class="chart-header">
                    <h5><i class="fas fa-chart-bar me-2"></i>Priority Breakdown</h5>
                    <p class="text-muted mb-0">Tasks grouped by priority level</p>
                </div>
                <div class="chart-body">
                    <canvas id="priorityChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row 2 -->
    <div class="row mb-4">
        <!-- Tasks Over Time -->
        <div class="col-12 mb-4">
            <div class="chart-card">
                <div class="chart-header">
                    <h5><i class="fas fa-chart-line me-2"></i>Tasks Created Over Time</h5>
                    <p class="text-muted mb-0">Daily task creation trend for the last 30 days</p>
                </div>
                <div class="chart-body">
                    <canvas id="timelineChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row 3 -->
    <div class="row mb-4">
        <!-- Completion Rate by Priority -->
        <div class="col-lg-6 mb-4">
            <div class="chart-card">
                <div class="chart-header">
                    <h5><i class="fas fa-chart-area me-2"></i>Completion Rate by Priority</h5>
                    <p class="text-muted mb-0">How well you complete tasks by priority</p>
                </div>
                <div class="chart-body">
                    <canvas id="completionByPriorityChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Task Tags Distribution -->
        <div class="col-lg-6 mb-4">
            <div class="chart-card">
                <div class="chart-header">
                    <h5><i class="fas fa-tags me-2"></i>Top Task Tags</h5>
                    <p class="text-muted mb-0">Most frequently used tags</p>
                </div>
                <div class="chart-body">
                    <canvas id="tagsChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Additional Stats Cards -->
    <div class="row mb-5">
        <div class="col-md-4 mb-3">
            <div class="stats-card info-card">
                <div class="d-flex align-items-center">
                    <div class="icon-wrapper bg-primary text-white me-3">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div>
                        <div class="stats-number small" id="todayCompleted">0</div>
                        <div class="stats-label">Completed Today</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="stats-card info-card">
                <div class="d-flex align-items-center">
                    <div class="icon-wrapper bg-warning text-white me-3">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div>
                        <div class="stats-number small" id="overdueTasks">0</div>
                        <div class="stats-label">Overdue Tasks</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="stats-card info-card">
                <div class="d-flex align-items-center">
                    <div class="icon-wrapper bg-success text-white me-3">
                        <i class="fas fa-trophy"></i>
                    </div>
                    <div>
                        <div class="stats-number small" id="avgCompletionTime">0</div>
                        <div class="stats-label">Avg. Days to Complete</div>
                    </div>
                </div>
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
let charts = {};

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

// Load All Tasks Data
async function loadTasksData() {
    try {
        const response = await axios.get('/api/tasks', {
            params: { per_page: 1000 } // Get all tasks
        });

        const tasks = response.data.data.data;
        return tasks;
    } catch (error) {
        console.error('Error loading tasks:', error);
        showToast('Failed to load task data', 'error');
        return [];
    }
}

// Update Stats
function updateStats(tasks) {
    const total = tasks.length;
    const completed = tasks.filter(t => t.is_completed).length;
    const pending = total - completed;
    const rate = total > 0 ? Math.round((completed / total) * 100) : 0;

    document.getElementById('totalTasks').textContent = total;
    document.getElementById('completedTasks').textContent = completed;
    document.getElementById('pendingTasks').textContent = pending;
    document.getElementById('completionRate').textContent = rate + '%';

    // Today's completed tasks
    const today = new Date().toDateString();
    const todayCompleted = tasks.filter(t => {
        if (!t.updated_at || !t.is_completed) return false;
        return new Date(t.updated_at).toDateString() === today;
    }).length;
    document.getElementById('todayCompleted').textContent = todayCompleted;

    // Overdue tasks
    const now = new Date();
    const overdue = tasks.filter(t => {
        if (!t.due_date || t.is_completed) return false;
        return new Date(t.due_date) < now;
    }).length;
    document.getElementById('overdueTasks').textContent = overdue;

    // Average completion time
    const completedWithDates = tasks.filter(t => t.is_completed && t.created_at && t.updated_at);
    const avgDays = completedWithDates.length > 0
        ? Math.round(completedWithDates.reduce((sum, t) => {
            const created = new Date(t.created_at);
            const completed = new Date(t.updated_at);
            return sum + (completed - created) / (1000 * 60 * 60 * 24);
        }, 0) / completedWithDates.length)
        : 0;
    document.getElementById('avgCompletionTime').textContent = avgDays;
}

// Create Status Chart
function createStatusChart(tasks) {
    const ctx = document.getElementById('statusChart');
    const completed = tasks.filter(t => t.is_completed).length;
    const pending = tasks.length - completed;

    if (charts.status) charts.status.destroy();

    charts.status = new Chart(ctx, {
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
                    labels: { padding: 20, font: { size: 14 } }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = ((context.parsed / total) * 100).toFixed(1);
                            return `${context.label}: ${context.parsed} (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });
}

// Create Priority Chart
function createPriorityChart(tasks) {
    const ctx = document.getElementById('priorityChart');
    const priorities = { low: 0, medium: 0, high: 0 };

    tasks.forEach(t => {
        const priority = t.priority || 'medium';
        priorities[priority]++;
    });

    if (charts.priority) charts.priority.destroy();

    charts.priority = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Low', 'Medium', 'High'],
            datasets: [{
                label: 'Tasks',
                data: [priorities.low, priorities.medium, priorities.high],
                backgroundColor: ['#3b82f6', '#f59e0b', '#ef4444'],
                borderRadius: 8,
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return `Tasks: ${context.parsed.y}`;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1 }
                }
            }
        }
    });
}

// Create Timeline Chart
function createTimelineChart(tasks) {
    const ctx = document.getElementById('timelineChart');

    // Get last 30 days
    const days = [];
    const counts = [];
    for (let i = 29; i >= 0; i--) {
        const date = new Date();
        date.setDate(date.getDate() - i);
        const dateStr = date.toISOString().split('T')[0];
        days.push(date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }));

        const count = tasks.filter(t => {
            if (!t.created_at) return false;
            return t.created_at.split('T')[0] === dateStr;
        }).length;
        counts.push(count);
    }

    if (charts.timeline) charts.timeline.destroy();

    charts.timeline = new Chart(ctx, {
        type: 'line',
        data: {
            labels: days,
            datasets: [{
                label: 'Tasks Created',
                data: counts,
                borderColor: '#4f46e5',
                backgroundColor: 'rgba(79, 70, 229, 0.1)',
                fill: true,
                tension: 0.4,
                borderWidth: 2,
                pointRadius: 3,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    mode: 'index',
                    intersect: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1 }
                }
            }
        }
    });
}

// Create Completion by Priority Chart
function createCompletionByPriorityChart(tasks) {
    const ctx = document.getElementById('completionByPriorityChart');

    const priorities = ['low', 'medium', 'high'];
    const completionData = priorities.map(priority => {
        const priorityTasks = tasks.filter(t => (t.priority || 'medium') === priority);
        const completed = priorityTasks.filter(t => t.is_completed).length;
        return priorityTasks.length > 0 ? Math.round((completed / priorityTasks.length) * 100) : 0;
    });

    if (charts.completionByPriority) charts.completionByPriority.destroy();

    charts.completionByPriority = new Chart(ctx, {
        type: 'radar',
        data: {
            labels: ['Low Priority', 'Medium Priority', 'High Priority'],
            datasets: [{
                label: 'Completion Rate (%)',
                data: completionData,
                backgroundColor: 'rgba(79, 70, 229, 0.2)',
                borderColor: '#4f46e5',
                borderWidth: 2,
                pointBackgroundColor: '#4f46e5',
                pointBorderColor: '#fff',
                pointHoverBackgroundColor: '#fff',
                pointHoverBorderColor: '#4f46e5'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            scales: {
                r: {
                    beginAtZero: true,
                    max: 100,
                    ticks: {
                        stepSize: 20,
                        callback: function(value) {
                            return value + '%';
                        }
                    }
                }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return `Completion: ${context.parsed.r}%`;
                        }
                    }
                }
            }
        }
    });
}

// Create Tags Chart
function createTagsChart(tasks) {
    const ctx = document.getElementById('tagsChart');

    const tagCounts = {};
    tasks.forEach(task => {
        if (task.tags && task.tags.length > 0) {
            task.tags.forEach(tag => {
                tagCounts[tag.name] = (tagCounts[tag.name] || 0) + 1;
            });
        }
    });

    const sortedTags = Object.entries(tagCounts)
        .sort((a, b) => b[1] - a[1])
        .slice(0, 10);

    const labels = sortedTags.map(t => t[0]);
    const data = sortedTags.map(t => t[1]);

    if (charts.tags) charts.tags.destroy();

    if (labels.length === 0) {
        ctx.parentElement.innerHTML = '<div class="text-center text-muted py-5">No tags found</div>';
        return;
    }

    charts.tags = new Chart(ctx, {
        type: 'horizontalBar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Tasks',
                data: data,
                backgroundColor: '#4f46e5',
                borderRadius: 6,
                borderWidth: 0
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return `Tasks: ${context.parsed.x}`;
                        }
                    }
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: { stepSize: 1 }
                }
            }
        }
    });
}

// Refresh All Charts
async function refreshCharts() {
    showToast('Refreshing charts...', 'info');
    const tasks = await loadTasksData();

    updateStats(tasks);
    createStatusChart(tasks);
    createPriorityChart(tasks);
    createTimelineChart(tasks);
    createCompletionByPriorityChart(tasks);
    createTagsChart(tasks);

    showToast('Charts refreshed successfully', 'success');
}

// Initialize
document.addEventListener('DOMContentLoaded', async function() {
    const tasks = await loadTasksData();

    updateStats(tasks);
    createStatusChart(tasks);
    createPriorityChart(tasks);
    createTimelineChart(tasks);
    createCompletionByPriorityChart(tasks);
    createTagsChart(tasks);
});
</script>

<style>
.chart-card {
    background: white;
    border-radius: 0.75rem;
    padding: 1.5rem;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    height: 100%;
}

.chart-header {
    margin-bottom: 1.5rem;
}

.chart-header h5 {
    color: var(--gray-900);
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.chart-body {
    position: relative;
    min-height: 300px;
}

.info-card {
    transition: transform 0.2s;
}

.info-card:hover {
    transform: translateY(-2px);
}

.icon-wrapper {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

.stats-number.small {
    font-size: 1.5rem;
}
</style>
@endpush
