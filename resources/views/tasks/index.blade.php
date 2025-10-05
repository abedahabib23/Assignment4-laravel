@extends('layouts.app')

@section('title', 'Task Management')

@section('styles')
@include('layouts.styles')
@endsection

@section('content')
<!-- Page Header -->
<div class="page-header">
    <div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">

        <!-- العنوان والوصف -->
        <div>
            <h1 class="mb-1 fw-bold">Task Management</h1>
            <p class="mb-0 text-muted">Organize and track your tasks efficiently</p>
        </div>

        <!-- الأزرار -->
        <div class="d-flex align-items-center gap-2">

            <a href="{{ route('tasks.create') }}" class="btn btn-primary btn-lg d-flex align-items-center">
                <i class="fas fa-plus me-2"></i> Create Task
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-lg">
                    Log Out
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

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Stats Cards -->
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

    <!-- Filters -->
    <div class="filter-card">
        <form method="GET" action="{{ route('tasks.index') }}">
            <div class="row g-3">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control"
                           placeholder="🔍 Search tasks..."
                           value="{{ request('search') }}">
                </div>
                <div class="col-md-3">
                    <select name="is_completed" class="form-select">
                        <option value="">All Status</option>
                        <option value="0" {{ request('is_completed') === '0' ? 'selected' : '' }}>Pending</option>
                        <option value="1" {{ request('is_completed') === '1' ? 'selected' : '' }}>Completed</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="sort_by" class="form-select">
                        <option value="created_at" {{ request('sort_by') === 'created_at' ? 'selected' : '' }}>Created Date</option>
                        <option value="title" {{ request('sort_by') === 'title' ? 'selected' : '' }}>Title</option>
                        <option value="is_completed" {{ request('sort_by') === 'is_completed' ? 'selected' : '' }}>Status</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="sort_order" class="form-select">
                        <option value="desc" {{ request('sort_order') === 'desc' ? 'selected' : '' }}>Descending</option>
                        <option value="asc" {{ request('sort_order') === 'asc' ? 'selected' : '' }}>Ascending</option>
                    </select>
                </div>
                <div class="col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-primary flex-fill" title="Apply Filters">
                        <i class="fas fa-search"></i>
                    </button>
                    <a href="{{ route('tasks.index') }}" class="btn btn-outline-secondary" title="Reset Filters">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Tasks List -->
    <div id="tasksList">
        @forelse($tasks as $task)
            <div class="task-card {{ $task->is_completed ? 'completed' : 'pending' }}">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center gap-3">
                            <div class="checkbox-wrapper">
                                <form method="POST" action="{{ route('tasks.toggle', $task) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="checkbox"
                                           class="form-check-input"
                                           {{ $task->is_completed ? 'checked' : '' }}
                                           onchange="this.form.submit()"
                                           title="Mark as {{ $task->is_completed ? 'pending' : 'completed' }}">
                                </form>
                            </div>
                            <div class="flex-grow-1">
                                <div class="task-title">{{ $task->title }}</div>
                            </div>
                        </div>

                        @if($task->description)
                            <div class="task-description">{{ $task->description }}</div>
                        @endif

                        <div class="task-meta">
                            @if($task->due_date)
                                <span>
                                    <i class="far fa-calendar me-1"></i>
                                    {{ \Carbon\Carbon::parse($task->due_date)->format('M d, Y') }}
                                </span>
                            @endif

                            @if($task->priority)
                                <span class="badge bg-{{ $task->priority === 'high' ? 'danger' : ($task->priority === 'medium' ? 'warning' : 'info') }}">
                                    {{ ucfirst($task->priority) }}
                                </span>
                            @endif

                            @if($task->tags)
                                @foreach($task->tags as $tag)
                                    <span class="tag-badge">{{ $tag->name }}</span>
                                @endforeach
                            @endif

                            <span class="text-muted">
                                Created: {{ $task->created_at->format('M d, Y') }}
                            </span>
                        </div>
                    </div>

                    <div class="task-actions">


                        <a href="{{ route('tasks.assign-users', $task) }}"
                           class="btn btn-sm btn-primary"
                           title="Edit">
                            <i class="fas fa-eye"></i>
                        </a>


                        <a href="{{ route('tasks.edit', $task) }}"
                           class="btn btn-sm btn-primary"
                           title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>

                        <button type="button"
                                class="btn btn-sm btn-danger"
                                data-bs-toggle="modal"
                                data-bs-target="#deleteModal{{ $task->id }}"
                                title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>

                        <!-- Delete Confirmation Modal -->
                        <div class="modal fade" id="deleteModal{{ $task->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header bg-danger text-white">
                                        <h5 class="modal-title">Confirm Delete</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p>Are you sure you want to delete this task?</p>
                                        <p class="text-muted mb-0"><strong>{{ $task->title }}</strong></p>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <form method="POST" action="{{ route('tasks.destroy', $task) }}" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger">
                                                <i class="fas fa-trash me-2"></i>Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="empty-state">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2">
                    </path>
                </svg>
                <h5>No tasks found</h5>
                <p>Start by creating your first task!</p>
                <a href="{{ route('tasks.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Create Task
                </a>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    @if($tasks->hasPages())
        <nav class="mt-4 mb-5">
            <ul class="pagination justify-content-center">
                {{-- Previous Page Link --}}
                @if ($tasks->onFirstPage())
                    <li class="page-item disabled">
                        <span class="page-link"><i class="fas fa-chevron-left"></i></span>
                    </li>
                @else
                    <li class="page-item">
                        <a class="page-link" href="{{ $tasks->previousPageUrl() }}">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    </li>
                @endif

                {{-- Pagination Elements --}}
                @foreach ($tasks->getUrlRange(1, $tasks->lastPage()) as $page => $url)
                    @if ($page == $tasks->currentPage())
                        <li class="page-item active"><span class="page-link">{{ $page }}</span></li>
                    @else
                        <li class="page-item"><a class="page-link" href="{{ $url }}">{{ $page }}</a></li>
                    @endif
                @endforeach

                {{-- Next Page Link --}}
                @if ($tasks->hasMorePages())
                    <li class="page-item">
                        <a class="page-link" href="{{ $tasks->nextPageUrl() }}">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                @else
                    <li class="page-item disabled">
                        <span class="page-link"><i class="fas fa-chevron-right"></i></span>
                    </li>
                @endif
            </ul>
        </nav>
    @endif
</div>

@endsection
