@extends('layouts.app')

@section('title', 'Task Details')

@section('styles')
@include('layouts.styles')
@endsection

@section('content')
<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="mb-1">Task Details</h1>
                <p class="mb-0 opacity-75">{{ $task->title }}</p>
            </div>
            <div class="d-flex gap-2">
                @can('update', $task)
                    <a href="{{ route('tasks.edit', $task) }}" class="btn btn-light">
                        <i class="fas fa-edit me-2"></i>Edit
                    </a>
                @endcan
            @if (in_array(auth()->user()->role->value, ['admin', 'teacher']))
    <a href="{{ route('tasks.index') }}" class="btn btn-outline-light">
        <i class="fas fa-arrow-left me-2"></i>Back
    </a>
@else
    <a href="{{ route('dashboard') }}" class="btn btn-outline-light">
        <i class="fas fa-arrow-left me-2"></i>Back
    </a>
@endif

            </div>
        </div>
    </div>
</div>

<div class="container">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row">
        <!-- Main Task Details -->
        <div class="col-lg-8 mb-4">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <!-- Task Title and Status -->
                    <div class="d-flex justify-content-between align-items-start mb-4">
                        <div class="flex-grow-1">
                            <h2 class="mb-2">{{ $task->title }}</h2>
                            <div class="d-flex gap-2 flex-wrap">
                                <span class="badge bg-{{ $task->is_completed ? 'success' : 'warning' }}">
                                    <i class="fas fa-{{ $task->is_completed ? 'check-circle' : 'clock' }} me-1"></i>
                                    {{ $task->is_completed ? 'Completed' : 'Pending' }}
                                </span>
                                @if($task->priority)
                                    <span class="badge bg-{{ $task->priority === 'high' ? 'danger' : ($task->priority === 'medium' ? 'warning' : 'info') }}">
                                        {{ ucfirst($task->priority) }} Priority
                                    </span>
                                @endif
                            </div>
                        </div>
                        @can('update', $task)
                            <form method="POST" action="{{ route('tasks.toggle', $task) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-{{ $task->is_completed ? 'warning' : 'success' }}">
                                    <i class="fas fa-{{ $task->is_completed ? 'undo' : 'check' }} me-2"></i>
                                    {{ $task->is_completed ? 'Mark as Pending' : 'Mark as Complete' }}
                                </button>
                            </form>
                        @endcan
                    </div>

                    <!-- Description -->
                    @if($task->description)
                        <div class="mb-4">
                            <h5 class="mb-2"><i class="fas fa-align-left me-2"></i>Description</h5>
                            <p class="text-muted">{{ $task->description }}</p>
                        </div>
                    @endif

                    <!-- Task Meta Information -->
                    <div class="row g-3 mb-4">
                        @if($task->due_date)
                            <div class="col-md-6">
                                <div class="info-box">
                                    <i class="far fa-calendar text-primary"></i>
                                    <div>
                                        <small class="text-muted">Due Date</small>
                                        <div class="fw-semibold">{{ $task->due_date->format('M d, Y') }}</div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="col-md-6">
                            <div class="info-box">
                                <i class="fas fa-user text-primary"></i>
                                <div>
                                    <small class="text-muted">Created By</small>
                                    <div class="fw-semibold">{{ $task->user->name }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="info-box">
                                <i class="far fa-clock text-primary"></i>
                                <div>
                                    <small class="text-muted">Created</small>
                                    <div class="fw-semibold">{{ $task->created_at->format('M d, Y') }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="info-box">
                                <i class="fas fa-edit text-primary"></i>
                                <div>
                                    <small class="text-muted">Last Updated</small>
                                    <div class="fw-semibold">{{ $task->updated_at->diffForHumans() }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="d-flex gap-2">
                        @can('update', $task)
                            <a href="{{ route('tasks.edit', $task) }}" class="btn btn-primary">
                                <i class="fas fa-edit me-2"></i>Edit Task
                            </a>
                        @endcan

                        @can('delete', $task)
                            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal">
                                <i class="fas fa-trash me-2"></i>Delete Task
                            </button>
                        @endcan
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Assign Users Card -->
            @if($task->user_id === auth()->id() || auth()->user()->role === 'admin')
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h5 class="mb-3"><i class="fas fa-users me-2"></i>Assigned Users</h5>

                        <a href="{{ route('tasks.assign-users-form', $task) }}" class="btn btn-primary w-100 mb-3">
                            <i class="fas fa-user-plus me-2"></i>Manage Assignments
                        </a>

                        @if($task->assignees->count() > 0)
                            <div class="assignees-list">
                                @foreach($task->assignees as $assignee)
                                    <div class="assignee-item">
                                        <div class="d-flex align-items-center">
                                            <div class="assignee-avatar">
                                                <i class="fas fa-user"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="assignee-name">{{ $assignee->name }}</div>
                                                <small class="text-muted">{{ $assignee->email }}</small>
                                            </div>
                                        </div>
                                        <div class="mt-2">
                                            <span class="badge bg-{{ $assignee->pivot->status === 'accepted' ? 'success' : ($assignee->pivot->status === 'rejected' ? 'danger' : 'warning') }}">
                                                {{ ucfirst($assignee->pivot->status) }}
                                            </span>
                                            <small class="text-muted d-block mt-1">
                                                {{ \Carbon\Carbon::parse($assignee->pivot->created_at)->diffForHumans() }}
                                            </small>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-muted text-center mb-0">
                                <i class="fas fa-info-circle me-1"></i>No users assigned yet
                            </p>
                        @endif
                    </div>
                </div>
            @endif

            <!-- Tags Card (if you have tags) -->
            @if($task->tags && $task->tags->count() > 0)
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="mb-3"><i class="fas fa-tags me-2"></i>Tags</h5>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($task->tags as $tag)
                                <span class="badge bg-secondary">{{ $tag->name }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>


   <!-- Notes Section -->
<div class="col-lg-12 mb-4">
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="mb-0"><i class="fas fa-sticky-note me-2 text-primary"></i>Notes</h4>

                <!-- Add Note Button -->
                @auth
                     @can('create', App\Models\Tag::class)
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addNoteModal">
            <i class="fas fa-plus me-2"></i>Add Note
        </button>
    @endcan
                @endauth
            </div>

            <!-- Notes List -->
            @if($task->notes->count() > 0)
                @foreach($task->notes as $note)
                    <div class="border rounded p-3 mb-3 bg-light position-relative">
                        <p class="mb-2">{{ $note->content }}</p>
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">
                                <i class="far fa-clock me-1"></i>
                                {{ $note->created_at->diffForHumans() }}
                            </small>

                            <div class="d-flex gap-2">
                                <a href="{{ route('notes.edit', $note) }}" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="{{ route('notes.destroy', $note) }}" method="POST" class="d-inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"
                                        onclick="return confirm('Delete this note?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            @else
                <p class="text-muted text-center my-4">
                    <i class="fas fa-info-circle me-2"></i>No notes for this task yet.
                </p>
            @endif
        </div>
    </div>
</div>

<!-- Add Note Modal -->
<div class="modal fade" id="addNoteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('notes.store') }}" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="task_id" value="{{ $task->id }}">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus me-2 text-primary"></i>Add Note</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="content" class="form-label">Note Content</label>
                    <textarea name="content" id="content" class="form-control" rows="4" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Save
                </button>
            </div>
        </form>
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

<style>
    .info-box {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1rem;
        background-color: #f9fafb;
        border-radius: 0.5rem;
    }

    .info-box i {
        font-size: 1.5rem;
    }

    .assignees-list {
        max-height: 400px;
        overflow-y: auto;
    }

    .assignee-item {
        padding: 1rem;
        border-bottom: 1px solid #e5e7eb;
    }

    .assignee-item:last-child {
        border-bottom: none;
    }

    .assignee-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        margin-right: 0.75rem;
    }

    .assignee-name {
        font-weight: 600;
        color: #111827;
    }
</style>
@endsection
