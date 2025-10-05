@extends('layouts.app')

@section('title', 'My Assigned Tasks')

@section('styles')
@include('layouts.styles')
@endsection

@section('content')
<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="mb-1">My Assigned Tasks</h1>
                <p class="mb-0 opacity-75">Tasks that have been assigned to you</p>
            </div>
            <a href="{{ route('tasks.index') }}" class="btn btn-outline-light">
                <i class="fas fa-arrow-left me-2"></i>Back to My Tasks
            </a>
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

    <!-- Stats -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="stats-card">
                <div class="stats-number">{{ $tasks->total() }}</div>
                <div class="stats-label">Total Assigned</div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="stats-card">
                <div class="stats-number text-success">
                    {{ $tasks->where('pivot.status', 'accepted')->count() }}
                </div>
                <div class="stats-label">Accepted</div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="stats-card">
                <div class="stats-number text-warning">
                    {{ $tasks->where('pivot.status', 'pending')->count() }}
                </div>
                <div class="stats-label">Pending Response</div>
            </div>
        </div>
    </div>

    <!-- Tasks List -->
    <div id="tasksList">
        @forelse($tasks as $task)
            @php
                $status = $task->pivot->status;
                $statusColor = $status === 'accepted' ? 'success' : ($status === 'rejected' ? 'danger' : 'warning');
            @endphp
            <div class="task-card assigned-task-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <div class="task-title">{{ $task->title }}</div>
                            <span class="badge bg-{{ $statusColor }}">
                                {{ ucfirst($status) }}
                            </span>
                        </div>

                        @if($task->description)
                            <div class="task-description">{{ $task->description }}</div>
                        @endif

                        <div class="task-meta">
                            <span><i class="fas fa-user me-1"></i>Created by: <strong>{{ $task->user->name }}</strong></span>

                            @if($task->due_date)
                                <span><i class="far fa-calendar me-1"></i>{{ $task->due_date->format('M d, Y') }}</span>
                            @endif

                            @if($task->priority)
                                <span class="badge bg-{{ $task->priority === 'high' ? 'danger' : ($task->priority === 'medium' ? 'warning' : 'info') }}">
                                    {{ ucfirst($task->priority) }} Priority
                                </span>
                            @endif

                            <span class="text-muted">
                                Assigned: {{ $task->pivot->created_at->diffForHumans() }}
                            </span>
                        </div>

                        <!-- Task Progress -->
                        @if($task->is_completed)
                            <div class="mt-2">
                                <span class="badge bg-success">
                                    <i class="fas fa-check-circle me-1"></i>Task Completed
                                </span>
                            </div>
                        @endif
                    </div>

                    <div class="task-actions">
                        <!-- Response Buttons -->
                        @if($status === 'pending' && !$task->is_completed)
                            <form method="POST" action="{{ route('tasks.respond', $task) }}" class="d-inline">
                                @csrf
                                @method('POST')
                                <input type="hidden" name="status" value="accepted">
                                <button type="submit" class="btn btn-sm btn-success" title="Accept Task">
                                    <i class="fas fa-check me-1"></i>Accept
                                </button>
                            </form>

                            <form method="POST" action="{{ route('tasks.respond', $task) }}" class="d-inline">
                                @csrf
                                @method('POST')
                                <input type="hidden" name="status" value="rejected">
                                <button type="submit" class="btn btn-sm btn-danger" title="Reject Task"
                                        onclick="return confirm('Are you sure you want to reject this task?')">
                                    <i class="fas fa-times me-1"></i>Reject
                                </button>
                            </form>
                        @endif

                        <!-- View Details -->
                        <a href="{{ route('tasks.show', $task) }}" class="btn btn-sm btn-info text-white" title="View Details">
                            <i class="fas fa-eye"></i>
                        </a>
                    </div>
                </div>

                <!-- All Assignees -->
                @if($task->assignees->count() > 1)
                    <div class="mt-3 pt-3 border-top">
                        <small class="text-muted d-block mb-2">
                            <i class="fas fa-users me-1"></i>Other Assignees ({{ $task->assignees->count() - 1 }}):
                        </small>
                        <div class="d-flex gap-2 flex-wrap">
                            @foreach($task->assignees as $assignee)
                                @if($assignee->id !== auth()->id())
                                    <div class="assignee-badge">
                                        <i class="fas fa-user-circle me-1"></i>
                                        {{ $assignee->name }}
                                        <span class="badge bg-{{ $assignee->pivot->status === 'accepted' ? 'success' : ($assignee->pivot->status === 'rejected' ? 'danger' : 'warning') }} ms-1">
                                            {{ ucfirst($assignee->pivot->status) }}
                                        </span>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @empty
            <div class="empty-state">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                </svg>
                <h5>No assigned tasks</h5>
                <p>You don't have any tasks assigned to you yet</p>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    @if($tasks->hasPages())
        <nav class="mt-4 mb-5">
            {{ $tasks->links() }}
        </nav>
    @endif
</div>

<style>
    .assigned-task-card {
        border-left: 4px solid #4f46e5;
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
    }

    .task-actions form {
        margin: 0;
    }
</style>
@endsection
