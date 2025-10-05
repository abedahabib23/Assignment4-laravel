@extends('layouts.app')

@section('title', 'Roles & Permissions')

@section('content')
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
            <a href="{{ route('roles.create') }}" class="btn btn-light btn-lg shadow-sm">
                <i class="fas fa-plus-circle me-2"></i>New Role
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

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Stats -->
    <div class="row mb-4">
        <div class="col-md-6 mb-3">
            <div class="stats-card">
                <div class="stats-number">{{ $totalRoles }}</div>
                <div class="stats-label">Total Roles</div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="stats-card">
                <div class="stats-number">{{ $totalPermissions }}</div>
                <div class="stats-label">Total Permissions</div>
            </div>
        </div>
    </div>

    <!-- Search -->
    <div class="search-box">
        <form method="GET" action="{{ route('roles.index') }}">
            <div class="input-group">
                <input type="text"
                       name="search"
                       class="form-control"
                       placeholder="🔍 Search roles..."
                       value="{{ request('search') }}">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i>
                </button>
                @if(request('search'))
                    <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-times"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Roles List -->
    <div id="rolesList">
        @forelse($roles as $role)
            <div class="role-card">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="flex-grow-1">
                        <div class="role-name">{{ $role->name }}</div>
                        @if($role->description)
                            <div class="role-description">{{ $role->description }}</div>
                        @endif
                    </div>
                    <div class="role-actions">
                        <a href="{{ route('roles.permissions', $role) }}"
                           class="btn btn-sm btn-info text-white"
                           title="Manage Permissions">
                            <i class="fas fa-key"></i>
                        </a>
                        <a href="{{ route('roles.edit', $role) }}"
                           class="btn btn-sm btn-primary"
                           title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <button type="button"
                                class="btn btn-sm btn-danger"
                                data-bs-toggle="modal"
                                data-bs-target="#deleteModal{{ $role->id }}"
                                title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="permission-count">
                        {{ $role->permissions->count() }} Permission{{ $role->permissions->count() !== 1 ? 's' : '' }}
                    </span>
                </div>

                @if($role->permissions->count() > 0)
                    <div>
                        @foreach($role->permissions->take(5) as $permission)
                            <span class="permission-badge">{{ $permission->name }}</span>
                        @endforeach
                        @if($role->permissions->count() > 5)
                            <span class="permission-badge">+{{ $role->permissions->count() - 5 }} more</span>
                        @endif
                    </div>
                @else
                    <p class="text-muted mb-0"><small>No permissions assigned yet</small></p>
                @endif

                <!-- Delete Confirmation Modal -->
                <div class="modal fade" id="deleteModal{{ $role->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header bg-danger text-white">
                                <h5 class="modal-title">Confirm Delete</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <p>Are you sure you want to delete this role?</p>
                                <p class="text-muted mb-0"><strong>{{ $role->name }}</strong></p>
                                <div class="alert alert-warning mt-3 mb-0">
                                    <i class="fas fa-exclamation-triangle me-2"></i>This action cannot be undone!
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <form method="POST" action="{{ route('roles.destroy', $role) }}" class="d-inline">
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
        @empty
            <div class="empty-state">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z">
                    </path>
                </svg>
                <h5>No roles found</h5>
                <p>Start by creating your first role!</p>
                <a href="{{ route('roles.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Create Role
                </a>
            </div>
        @endforelse
    </div>
</div>
@endsection
