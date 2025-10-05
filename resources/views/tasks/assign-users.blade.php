@extends('layouts.app')

@section('title', 'Assign Users to Task')

@section('styles')
@include('layouts.styles')
@endsection

@section('content')
<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="mb-1">Assign Users to Task</h1>
                <p class="mb-0 opacity-75">{{ $task->title }}</p>
            </div>
            <a href="{{ route('tasks.show', $task) }}" class="btn btn-outline-light">
                <i class="fas fa-arrow-left me-2"></i>Back to Task
            </a>
        </div>
    </div>
</div>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('tasks.assign-users', $task) }}">
                        @csrf
                        @method('POST')

                        <!-- Task Info -->
                        <div class="alert alert-info mb-4">
                            <h6 class="mb-2"><i class="fas fa-info-circle me-2"></i>Task Details</h6>
                            <p class="mb-1"><strong>Title:</strong> {{ $task->title }}</p>
                            @if($task->description)
                                <p class="mb-1"><strong>Description:</strong> {{ $task->description }}</p>
                            @endif
                            @if($task->due_date)
                                <p class="mb-0"><strong>Due Date:</strong> {{ $task->due_date->format('M d, Y') }}</p>
                            @endif
                        </div>

                        <!-- Users List -->
                        <div class="mb-4">
                            <label class="form-label">
                                <strong>Select Users to Assign</strong>
                                <span class="text-muted">(Select one or more users)</span>
                            </label>

                            @if($users->count() > 0)
                                <div class="user-selection-grid">
                                    @foreach($users as $user)
                                        <div class="user-card">
                                            <div class="form-check">
                                                <input class="form-check-input"
                                                       type="checkbox"
                                                       name="user_ids[]"
                                                       value="{{ $user->id }}"
                                                       id="user_{{ $user->id }}"
                                                       {{ in_array($user->id, $assignedUserIds) ? 'checked' : '' }}>
                                                <label class="form-check-label w-100" for="user_{{ $user->id }}">
                                                    <div class="d-flex align-items-center">
                                                        <div class="user-avatar">
                                                            <i class="fas fa-user"></i>
                                                        </div>
                                                        <div class="flex-grow-1">
                                                            <div class="user-name">{{ $user->name }}</div>
                                                            <div class="user-email">{{ $user->email }}</div>
                                                            <span class="badge bg-{{ $user->role->value === 'admin' ? 'danger' : 'primary' }}">
                                                                {{ ucfirst($user->role->value) }}
                                                            </span>
                                                        </div>
                                                        @if(in_array($user->id, $assignedUserIds))
                                                            @php
                                                                $assignee = $task->assignees->where('id', $user->id)->first();
                                                                $status = $assignee->pivot->status ?? 'pending';
                                                            @endphp
                                                            <span class="badge bg-{{ $status === 'accepted' ? 'success' : ($status === 'rejected' ? 'danger' : 'warning') }}">
                                                                {{ ucfirst($status) }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                @error('user_ids')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            @else
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    No users available to assign
                                </div>
                            @endif
                        </div>

                        <!-- Currently Assigned Users -->
                        @if($task->assignees->count() > 0)
                            <div class="mb-4">
                                <h6 class="mb-3">Currently Assigned Users ({{ $task->assignees->count() }})</h6>
                                <div class="assigned-users-list">
                                    @foreach($task->assignees as $assignee)
                                        <div class="assigned-user-item">
                                            <div class="d-flex align-items-center">
                                                <div class="user-avatar-small me-3">
                                                    <i class="fas fa-user"></i>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <div><strong>{{ $assignee->name }}</strong></div>
                                                    <small class="text-muted">{{ $assignee->email }}</small>
                                                </div>
                                                <span class="badge bg-{{ $assignee->pivot->status === 'accepted' ? 'success' : ($assignee->pivot->status === 'rejected' ? 'danger' : 'warning') }}">
                                                    {{ ucfirst($assignee->pivot->status) }}
                                                </span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Action Buttons -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-user-plus me-2"></i>Assign Selected Users
                            </button>
                            <a href="{{ route('tasks.show', $task) }}" class="btn btn-secondary">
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
    function selectAll() {
        document.querySelectorAll('input[name="user_ids[]"]').forEach(checkbox => {
            checkbox.checked = true;
        });
    }

    function deselectAll() {
        document.querySelectorAll('input[name="user_ids[]"]').forEach(checkbox => {
            checkbox.checked = false;
        });
    }
</script>

<style>
    .user-selection-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 1rem;
    }

    .user-card {
        border: 2px solid #e5e7eb;
        border-radius: 0.75rem;
        padding: 1rem;
        transition: all 0.2s;
        cursor: pointer;
    }

    .user-card:hover {
        border-color: #4f46e5;
        background-color: #f9fafb;
    }

    .user-card .form-check-input:checked ~ .form-check-label {
        color: #4f46e5;
    }

    .user-avatar {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.25rem;
        margin-right: 1rem;
    }

    .user-avatar-small {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
    }

    .user-name {
        font-weight: 600;
        color: #111827;
        margin-bottom: 0.25rem;
    }

    .user-email {
        font-size: 0.875rem;
        color: #6b7280;
        margin-bottom: 0.5rem;
    }

    .assigned-users-list {
        border: 1px solid #e5e7eb;
        border-radius: 0.75rem;
        overflow: hidden;
    }

    .assigned-user-item {
        padding: 1rem;
        border-bottom: 1px solid #e5e7eb;
    }

    .assigned-user-item:last-child {
        border-bottom: none;
    }

    .form-check-input {
        width: 1.25rem;
        height: 1.25rem;
        margin-top: 0;
        cursor: pointer;
    }

    .form-check-label {
        cursor: pointer;
    }
</style>
@endsection
