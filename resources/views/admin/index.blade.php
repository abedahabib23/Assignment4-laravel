@extends('layouts.app')

@section('title', 'Task Analytics')

@section('styles')
@include('layouts.styles')
@endsection

@section('content')
<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="mb-1">Task Analytics</h1>
                <p class="mb-0 opacity-75">Visualize your task data and productivity insights</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('analytics') }}" class="btn btn-light">
                    <i class="fas fa-sync-alt me-2"></i>Refresh
                </a>
                <a href="{{ route('tasks.index') }}" class="btn btn-light">
                    <i class="fas fa-arrow-left me-2"></i>Back to Tasks
                </a>

                   <a href="{{ route('users.index') }}" class="btn btn-light">
                    All Users
                </a>

                  <a href="{{ route('tags.index') }}" class="btn btn-light">
                    Tags
                </a>

                   <form method="POST" action="{{ route('logout') }}" class="d-inline">
                              @csrf
                              <button type="submit" class="btn btn-outline-custom ms-3">Log Out</button>
                   </form>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <!-- Quick Stats -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="stats-card">
                <div class="stats-number">{{ $totalTasks }}</div>
                <div class="stats-label">Total Tasks</div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stats-card">
                <div class="stats-number text-success">{{ $completedTasks }}</div>
                <div class="stats-label">Completed</div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stats-card">
                <div class="stats-number text-warning">{{ $pendingTasks }}</div>
                <div class="stats-label">Pending</div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stats-card">
                <div class="stats-number text-primary">{{ $completionRate }}%</div>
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
                <div class="chart-body" id="tagsChartContainer">
                    @if(count($topTags) > 0)
                        <canvas id="tagsChart"></canvas>
                    @else
                        <div class="text-center text-muted py-5">No tags found</div>
                    @endif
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
                        <div class="stats-number small">{{ $todayCompleted }}</div>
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
                        <div class="stats-number small">{{ $overdueTasks }}</div>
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
                        <div class="stats-number small">{{ $avgCompletionTime }}</div>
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
// Data from server
const statusData = @json($statusData);
const priorityData = @json($priorityData);
const timelineData = @json($timelineData);
const completionByPriority = @json($completionByPriority);
const topTags = @json($topTags);

// Create Status Chart
const statusChart = new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: ['Completed', 'Pending'],
        datasets: [{
            data: [statusData.completed, statusData.pending],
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
                        const percentage = total > 0 ? ((context.parsed / total) * 100).toFixed(1) : 0;
                        return `${context.label}: ${context.parsed} (${percentage}%)`;
                    }
                }
            }
        }
    }
});

// Create Priority Chart
const priorityChart = new Chart(document.getElementById('priorityChart'), {
    type: 'bar',
    data: {
        labels: ['Low', 'Medium', 'High'],
        datasets: [{
            label: 'Tasks',
            data: [priorityData.low, priorityData.medium, priorityData.high],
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

// Create Timeline Chart
const timelineChart = new Chart(document.getElementById('timelineChart'), {
    type: 'line',
    data: {
        labels: timelineData.map(d => d.date),
        datasets: [{
            label: 'Tasks Created',
            data: timelineData.map(d => d.count),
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

// Create Completion by Priority Chart
const completionPriorityChart = new Chart(document.getElementById('completionByPriorityChart'), {
    type: 'radar',
    data: {
        labels: ['Low Priority', 'Medium Priority', 'High Priority'],
        datasets: [{
            label: 'Completion Rate (%)',
            data: [completionByPriority.low, completionByPriority.medium, completionByPriority.high],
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

// Create Tags Chart (only if tags exist)
@if(count($topTags) > 0)
const tagsChart = new Chart(document.getElementById('tagsChart'), {
    type: 'bar',
    data: {
        labels: {!! json_encode(array_keys($topTags)) !!},
        datasets: [{
            label: 'Tasks',
            data: {!! json_encode(array_values($topTags)) !!},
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
@endif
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

.bg-primary { background-color: #4f46e5 !important; }
.bg-success { background-color: #10b981 !important; }
.bg-warning { background-color: #f59e0b !important; }
.bg-danger { background-color: #ef4444 !important; }

.text-success { color: #10b981 !important; }
.text-warning { color: #f59e0b !important; }
.text-primary { color: #4f46e5 !important; }
</style>
@endpush
