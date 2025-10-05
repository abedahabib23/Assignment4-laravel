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
        margin-bottom: 1.5rem;
    }

    .card-header {
        padding: 1.25rem 1.5rem;
        border-bottom: 1px solid var(--gray-200);
        display: flex;
        justify-content: between;
        align-items: center;
        background: white;
    }

    .card-header h5 {
        margin: 0;
        font-size: 1.125rem;
        font-weight: 600;
        color: var(--gray-900);
    }

    .card-body {
        padding: 0;
    }

    .task-item {
        padding: 1rem 1.5rem;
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
        padding: 0.75rem 1.5rem;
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
        padding: 1rem 1.5rem;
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
        display: block;
    }

    .checkbox-wrapper input[type="checkbox"] {
        width: 1.25rem;
        height: 1.25rem;
        cursor: pointer;
        accent-color: var(--success);
    }

    .bg-primary { background-color: var(--primary) !important; }
    .bg-success { background-color: var(--success) !important; }
    .bg-warning { background-color: var(--warning) !important; }
    .bg-danger { background-color: var(--danger) !important; }
    .bg-info { background-color: var(--info) !important; }

    .text-success { color: var(--success) !important; }
    .text-warning { color: var(--warning) !important; }
    .text-danger { color: var(--danger) !important; }

    .badge {
        padding: 0.25rem 0.5rem;
        border-radius: 0.25rem;
        font-size: 0.75rem;
        font-weight: 500;
    }

    .assigned-task-card {
        background: white;
        border-radius: 0.75rem;
        padding: 1.5rem;
        margin-bottom: 1rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        border-left: 4px solid var(--primary);
        transition: all 0.2s;
    }

    .assigned-task-card:hover {
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        transform: translateX(2px);
    }

    .assignee-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.375rem 0.75rem;
        background-color: #f3f4f6;
        border-radius: 0.5rem;
        font-size: 0.875rem;
        color: #374151;
    }

    .task-actions {
        display: flex;
        gap: 0.5rem;
        align-items: center;
        flex-wrap: wrap;
    }

    .task-actions form {
        margin: 0;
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
<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h1 class="mb-1">Welcome back, {{ $user->name }}! 👋</h1>
                <p class="mb-0 opacity-75">Here's what's happening with your tasks today</p>
            </div>
         <div class="d-flex gap-2 mt-2 mt-md-0">
    <a href="{{ route('dashboard') }}" class="btn btn-light">
        <i class="fas fa-sync-alt me-2"></i>Refresh
    </a>
<button type="submit" class="btn btn-outline-primary d-flex align-items-center px-3 py-2 shadow-sm rounded-pill">
    <i class="fas fa-bell me-2"></i>
    <span>Notifications</span>
</button>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn btn-outline-danger">
            <i class="fas fa-sign-out-alt me-2"></i>Logout
        </button>
    </form>

</div>

        </div>
    </div>
</div>

<div class="container">
    <!-- Success/Error Messages -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Quick Stats -->
    <div class="row mb-4">
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="stats-card">
                <div class="d-flex align-items-center">
                    <div class="icon-wrapper bg-primary me-3">
                        <i class="fas fa-tasks"></i>
                    </div>
                    <div>
                        <div class="stats-number">{{ $totalTasks }}</div>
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
                        <div class="stats-number text-success">{{ $completedTasks }}</div>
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
                        <div class="stats-number text-warning">{{ $pendingTasks }}</div>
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
                        <div class="stats-number text-danger">{{ $overdueTasks }}</div>
                        <div class="stats-label">Overdue</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tasks Assigned to Me Section -->
    @if(isset($assignedTasks) && $assignedTasks->count() > 0)
        <div class="row mt-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4><i class="fas fa-user-check me-2"></i>Tasks Assigned to Me</h4>
                    <a href="{{ route('tasks.assigned') }}" class="btn btn-outline-primary">
                        View All <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                </div>

                @foreach($assignedTasks->take(3) as $task)
                    @php
                        $status = $task->pivot->status;
                        $statusColor = $status === 'accepted' ? 'success' : ($status === 'rejected' ? 'danger' : 'warning');
                    @endphp
                    <div class="assigned-task-card">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center gap-3 mb-2 flex-wrap">
                                    <div class="task-title">{{ $task->title }}</div>
                                    <span class="badge bg-{{ $statusColor }}">
                                        {{ ucfirst($status) }}
                                    </span>
                                </div>

                                @if($task->description)
                                    <div class="task-description">{{ Str::limit($task->description, 150) }}</div>
                                @endif

                                <div class="task-meta">
                                    <span><i class="fas fa-user me-1"></i>By: <strong>{{ $task->user->name }}</strong></span>

                                    @if($task->due_date)
                                        <span><i class="far fa-calendar me-1"></i>{{ $task->due_date->format('M d, Y') }}</span>
                                    @endif

                                    @if($task->priority)
                                        <span class="badge bg-{{ $task->priority === 'high' ? 'danger' : ($task->priority === 'medium' ? 'warning' : 'info') }}">
                                            {{ ucfirst($task->priority) }}
                                        </span>
                                    @endif

                                    @if($task->is_completed)
                                        <span class="badge bg-success">
                                            <i class="fas fa-check-circle me-1"></i>Completed
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="task-actions">
                                @if($status === 'pending' && !$task->is_completed)
                                    <form method="POST" action="{{ route('tasks.respond', $task) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="status" value="accepted">
                                        <button type="submit" class="btn btn-sm btn-success">
                                            <i class="fas fa-check me-1"></i>Accept
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('tasks.respond', $task) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="status" value="rejected">
                                        <button type="submit" class="btn btn-sm btn-danger"
                                                onclick="return confirm('Are you sure you want to reject this task?')">
                                            <i class="fas fa-times me-1"></i>Reject
                                        </button>
                                    </form>
                                @endif

                                <a href="{{ route('tasks.show', $task) }}" class="btn btn-sm btn-info text-white">
                                    <i class="fas fa-eye me-1"></i>View
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>
@endsection
