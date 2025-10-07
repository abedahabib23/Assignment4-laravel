@extends('layouts.app')

@section('title', 'Task Management')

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

    /* Notification Dropdown Styles */
    .notification-dropdown {
        position: relative;
    }

    .notification-btn {
        position: relative;
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.2);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 0.5rem;
        cursor: pointer;
        transition: all 0.3s;
    }

    .notification-btn:hover {
        background: rgba(255, 255, 255, 0.2);
    }

    .notification-badge {
        position: absolute;
        top: -8px;
        right: -8px;
        background: var(--danger);
        color: white;
        border-radius: 50%;
        width: 22px;
        height: 22px;
        font-size: 0.7rem;
        font-weight: bold;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid white;
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.1); }
    }

    .notification-dropdown-menu {
        position: absolute;
        top: calc(100% + 10px);
        right: 0;
        background: white;
        border-radius: 0.75rem;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        width: 380px;
        max-height: 500px;
        overflow: hidden;
        z-index: 1000;
        display: none;
    }

    .notification-dropdown-menu.show {
        display: block;
        animation: slideDown 0.3s ease;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .notification-header {
        padding: 1rem 1.25rem;
        border-bottom: 1px solid var(--gray-200);
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: var(--gray-50);
    }

    .notification-header h6 {
        margin: 0;
        font-weight: 600;
        color: var(--gray-900);
    }

    .mark-all-read {
        font-size: 0.75rem;
        color: var(--primary);
        text-decoration: none;
        font-weight: 500;
    }

    .mark-all-read:hover {
        text-decoration: underline;
    }

    .notification-list {
        max-height: 400px;
        overflow-y: auto;
    }

    .notification-item {
        padding: 1rem 1.25rem;
        border-bottom: 1px solid var(--gray-200);
        cursor: pointer;
        transition: background-color 0.2s;
        display: flex;
        gap: 1rem;
        text-decoration: none;
        color: inherit;
    }

    .notification-item:hover {
        background-color: var(--gray-50);
    }

    .notification-item.unread {
        background-color: #eff6ff;
    }

    .notification-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .notification-content {
        flex: 1;
        min-width: 0;
    }

    .notification-title {
        font-weight: 600;
        color: var(--gray-900);
        margin-bottom: 0.25rem;
        font-size: 0.875rem;
    }

    .notification-message {
        font-size: 0.8rem;
        color: var(--gray-600);
        margin-bottom: 0.25rem;
    }

    .notification-time {
        font-size: 0.7rem;
        color: var(--gray-600);
    }

    .notification-dot {
        width: 8px;
        height: 8px;
        background: var(--primary);
        border-radius: 50%;
        flex-shrink: 0;
        margin-top: 6px;
    }

    .notification-empty {
        padding: 3rem 1rem;
        text-align: center;
        color: var(--gray-600);
    }

    .notification-empty i {
        font-size: 3rem;
        opacity: 0.3;
        margin-bottom: 1rem;
    }

    /* Stats Cards */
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

    .task-actions {
        display: flex;
        gap: 0.5rem;
        align-items: center;
        flex-wrap: wrap;
    }

    .task-actions form {
        margin: 0;
    }

    .badge {
        padding: 0.25rem 0.5rem;
        border-radius: 0.25rem;
        font-size: 0.75rem;
        font-weight: 500;
    }

    .bg-primary { background-color: var(--primary) !important; }
    .bg-success { background-color: var(--success) !important; }
    .bg-warning { background-color: var(--warning) !important; }
    .bg-danger { background-color: var(--danger) !important; }
    .bg-info { background-color: var(--info) !important; }

    .text-success { color: var(--success) !important; }
    .text-warning { color: var(--warning) !important; }
    .text-danger { color: var(--danger) !important; }

    @keyframes slideInRight {
        from { transform: translateX(400px); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes slideOutRight {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(400px); opacity: 0; }
    }

    @media (max-width: 768px) {
        .notification-dropdown-menu {
            width: 320px;
            right: -60px;
        }

        .stats-number {
            font-size: 1.5rem;
        }
    }
</style>
@endsection

@section('content')
<!-- Page Header -->
<div class="page-header">
    <div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">

        <!-- العنوان والوصف -->
        <div>
            <h1 class="mb-1 fw-bold">Task Management {{ auth()->user()->name }}</h1>
            <p class="mb-0 text-muted">Organize and track your tasks efficiently {{ auth()->user()->role->value }}</p>
        </div>

        <!-- الأزرار -->
        <div class="d-flex align-items-center gap-2">

            <a href="{{ route('tasks.create') }}" class="btn btn-primary btn-lg d-flex align-items-center">
                <i class="fas fa-plus me-2"></i> Create Task
            </a>


<!-- Notification Dropdown -->
                <div class="notification-dropdown">
                    <button type="button" class="notification-btn" id="notificationBtn">
                        <i class="fas fa-bell"></i>
                        @if($unreadCount > 0)
                            <span class="notification-badge" id="notificationBadge">{{ $unreadCount }}</span>
                        @endif
                    </button>

                    <div class="notification-dropdown-menu" id="notificationDropdown">
                        <div class="notification-header">
                            <h6>Notifications</h6>
                            @if($unreadCount > 0)
                                <form method="POST" action="{{ route('notifications.markAllRead') }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="mark-all-read border-0 bg-transparent">
                                        Mark all as read
                                    </button>
                                </form>
                            @endif
                        </div>

                        <div class="notification-list" id="notificationList">
                            @forelse($notifications as $notification)
                                <a href="{{ route('notifications.read', $notification->id) }}?redirect={{ urlencode(route('tasks.show', $notification->data['task_id'])) }}"
                                   class="notification-item {{ is_null($notification->read_at) ? 'unread' : '' }}">
                                    <div class="notification-icon bg-primary">
                                        <i class="fas fa-tasks text-white"></i>
                                    </div>
                                    <div class="notification-content">
                                        <div class="notification-title">{{ $notification->data['title'] }}</div>
                                        <div class="notification-message">{{ $notification->data['message'] }}</div>
                                        <div class="notification-time">
                                            {{ $notification->created_at->diffForHumans() }}
                                        </div>
                                    </div>
                                    @if(is_null($notification->read_at))
                                        <div class="notification-dot"></div>
                                    @endif
                                </a>
                            @empty
                                <div class="notification-empty">
                                    <i class="fas fa-bell-slash"></i>
                                    <p class="mb-0">No new notifications</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>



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


                       <a href="{{ route('tasks.show', $task->id) }}"

                       class="btn btn-sm btn-primary"
                           title="Edit">
                            <i class="fas fa-eye"></i>
                        </a>


                        <a href="{{ route('tasks.assign-users', $task) }}"
                           class="btn btn-sm btn-primary"
                           title="Edit">
                            <i class="fas fa-add"></i>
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


<!-- Laravel Echo & Real-time Notifications -->
@vite(['resources/js/app.js'])

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Notification Dropdown Toggle
    const notificationBtn = document.getElementById('notificationBtn');
    const notificationDropdown = document.getElementById('notificationDropdown');

    if (notificationBtn) {
        notificationBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            notificationDropdown.classList.toggle('show');
        });
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (notificationDropdown && !notificationDropdown.contains(e.target) && e.target !== notificationBtn) {
            notificationDropdown.classList.remove('show');
        }
    });

    @auth
    // Wait for Echo to be ready
    if (typeof window.Echo !== 'undefined') {
        console.log('🎯 Laravel Echo is ready!');

        // Listen for private notifications
        window.Echo.private('users.{{ auth()->id() }}')
            .notification((notification) => {
                console.log('🔔 Notification received:', notification);

                // Update badge count
                updateBadgeCount();

                // Add notification to dropdown
                addNotificationToDropdown(notification);

                // Show toast notification
                showToast(notification.title, notification.message);

                // Browser notification
                if (Notification.permission === 'granted') {
                    new Notification(notification.title, {
                        body: notification.message,
                        icon: '/favicon.ico',
                        tag: 'task-notification'
                    });
                }
            });

        console.log('✅ Listening on channel: users.{{ auth()->id() }}');
    } else {
        console.error('❌ Echo is not defined. Did you run "npm run build"?');
    }

    // Request browser notification permission
    if (Notification.permission === 'default') {
        Notification.requestPermission().then(permission => {
            console.log('Notification permission:', permission);
        });
    }
    @endauth

    // Helper Functions
    function updateBadgeCount() {
        const badge = document.getElementById('notificationBadge');
        if (badge) {
            const currentCount = parseInt(badge.textContent);
            badge.textContent = currentCount + 1;
        } else {
            const newBadge = document.createElement('span');
            newBadge.className = 'notification-badge';
            newBadge.id = 'notificationBadge';
            newBadge.textContent = '1';
            notificationBtn.appendChild(newBadge);
        }
    }

    function addNotificationToDropdown(notification) {
        const notificationList = document.getElementById('notificationList');

        // Remove empty state if exists
        const emptyState = notificationList.querySelector('.notification-empty');
        if (emptyState) {
            emptyState.remove();
        }

        // Create notification item
        const notificationItem = document.createElement('a');
        notificationItem.href = `/tasks/${notification.task_id}`;
        notificationItem.className = 'notification-item unread';
        notificationItem.innerHTML = `
            <div class="notification-icon bg-primary">
                <i class="fas fa-tasks text-white"></i>
            </div>
            <div class="notification-content">
                <div class="notification-title">${escapeHtml(notification.title)}</div>
                <div class="notification-message">${escapeHtml(notification.message)}</div>
                <div class="notification-time">Just now</div>
            </div>
            <div class="notification-dot"></div>
        `;

        // Prepend to list
        notificationList.insertBefore(notificationItem, notificationList.firstChild);

        // Limit to 5 notifications
        const items = notificationList.querySelectorAll('.notification-item');
        if (items.length > 5) {
            items[items.length - 1].remove();
        }
    }

    function showToast(title, message) {
        const toast = document.createElement('div');
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: white;
            padding: 1rem 1.5rem;
            border-radius: 0.5rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            z-index: 9999;
            max-width: 350px;
            animation: slideInRight 0.3s ease;
        `;
        toast.innerHTML = `
            <div style="display: flex; align-items: start; gap: 1rem;">
                <div style="width: 40px; height: 40px; background: #4f46e5; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <i class="fas fa-tasks" style="color: white;"></i>
                </div>
                <div style="flex: 1;">
                    <div style="font-weight: 600; color: #111827; margin-bottom: 0.25rem;">${escapeHtml(title)}</div>
                    <div style="font-size: 0.875rem; color: #6b7280;">${escapeHtml(message)}</div>
                </div>
                <button onclick="this.parentElement.parentElement.remove()" style="background: none; border: none; color: #9ca3af; cursor: pointer; font-size: 1.25rem; padding: 0; line-height: 1;">×</button>
            </div>
        `;
        document.body.appendChild(toast);

        setTimeout(() => {
            toast.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, 5000);
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
});
</script>

@endsection
