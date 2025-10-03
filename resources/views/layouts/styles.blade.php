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
        --gray-300: #d1d5db;
        --gray-600: #4b5563;
        --gray-700: #374151;
        --gray-900: #111827;
    }

    body {
        background-color: var(--gray-50);
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        line-height: 1.6;
    }

    /* Navigation Styles */
    .navbar {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%) !important;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .navbar-brand {
        font-size: 1.5rem;
        font-weight: 700;
    }

    .nav-link {
        font-weight: 500;
        transition: all 0.2s ease;
        border-radius: 0.375rem;
        margin: 0 0.25rem;
    }

    .nav-link:hover {
        background-color: rgba(255,255,255,0.1);
        transform: translateY(-1px);
    }

    .nav-link.active {
        background-color: rgba(255,255,255,0.2);
        font-weight: 600;
    }

    .dropdown-menu {
        border: none;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        border-radius: 0.75rem;
        padding: 0.5rem;
    }

    .dropdown-item {
        border-radius: 0.5rem;
        transition: all 0.2s ease;
    }

    .dropdown-item:hover {
        background-color: var(--gray-100);
        transform: translateX(4px);
    }

    /* Main Content */
    .main-content {
        min-height: calc(100vh - 200px);
        /* padding-top: 2rem; */
    }

    /* Footer */
    .footer {
        background: linear-gradient(135deg, var(--gray-100) 0%, var(--gray-200) 100%);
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
    }

    .stats-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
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
    }

    .filter-card {
        background: white;
        border-radius: 0.75rem;
        padding: 1.5rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        margin-bottom: 1.5rem;
    }

    .task-card {
        background: white;
        border-radius: 0.75rem;
        padding: 1.25rem;
        margin-bottom: 1rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        transition: all 0.2s;
        border-left: 4px solid transparent;
    }

    .task-card:hover {
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        transform: translateX(4px);
    }

    .task-card.completed {
        border-left-color: var(--success);
        background-color: #f0fdf4;
    }

    .task-card.pending {
        border-left-color: var(--warning);
    }

    .task-title {
        font-size: 1.125rem;
        font-weight: 600;
        color: var(--gray-900);
        margin-bottom: 0.5rem;
    }

    .task-card.completed .task-title {
        text-decoration: line-through;
        color: var(--gray-600);
    }

    .task-description {
        color: var(--gray-600);
        font-size: 0.875rem;
        margin-bottom: 0.75rem;
    }

    .task-meta {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        align-items: center;
        font-size: 0.875rem;
        color: var(--gray-600);
    }

    .tag-badge {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 500;
        background-color: var(--primary);
        color: white;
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

    .btn-sm {
        padding: 0.375rem 0.75rem;
        font-size: 0.875rem;
    }

    .btn-success { background: var(--success); border: none; }
    .btn-danger { background: var(--danger); border: none; }
    .btn-warning { background: var(--warning); border: none; }

    .btn-success:hover, .btn-danger:hover, .btn-warning:hover {
        filter: brightness(0.9);
        transform: translateY(-1px);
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

    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
        color: var(--gray-600);
    }

    .empty-state svg {
        width: 100px;
        height: 100px;
        margin-bottom: 1rem;
        opacity: 0.5;
    }

    .pagination {
        gap: 0.5rem;
    }

    .page-link {
        border-radius: 0.5rem;
        border: 2px solid var(--gray-200);
        color: var(--gray-700);
        padding: 0.5rem 0.875rem;
    }

    .page-item.active .page-link {
        background: var(--primary);
        border-color: var(--primary);
    }

    .loading-spinner {
        display: inline-block;
        width: 1.5rem;
        height: 1.5rem;
        border: 3px solid var(--gray-200);
        border-top-color: var(--primary);
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
    }

    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    .task-actions {
        display: flex;
        gap: 0.5rem;
        margin-top: 0.75rem;
    }

    .checkbox-wrapper {
        position: relative;
        display: inline-block;
    }

    .checkbox-wrapper input[type="checkbox"] {
        width: 1.25rem;
        height: 1.25rem;
        cursor: pointer;
        accent-color: var(--success);
    }

    /* Chart Styles */
    .chart-container {
        background: white;
        border-radius: 1rem;
        padding: 1.5rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        margin-bottom: 1.5rem;
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .chart-container:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .chart-title {
        font-size: 1.25rem;
        font-weight: 600;
        color: var(--gray-900);
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .chart-title i {
        color: var(--primary);
    }

    /* Admin Dashboard Styles */
    .admin-card {
        background: white;
        border-radius: 1rem;
        padding: 1.5rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        transition: all 0.2s;
        border-left: 4px solid var(--primary);
    }

    .admin-card:hover {
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        transform: translateY(-2px);
    }

    .admin-card.success {
        border-left-color: var(--success);
    }

    .admin-card.warning {
        border-left-color: var(--warning);
    }

    .admin-card.danger {
        border-left-color: var(--danger);
    }

    .admin-card.info {
        border-left-color: var(--info);
    }

    .metric-value {
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--gray-900);
        margin-bottom: 0.5rem;
    }

    .metric-label {
        color: var(--gray-600);
        font-size: 0.875rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        font-weight: 500;
    }

    .metric-change {
        font-size: 0.875rem;
        font-weight: 500;
        margin-top: 0.5rem;
    }

    .metric-change.positive {
        color: var(--success);
    }

    .metric-change.negative {
        color: var(--danger);
    }

    /* Role-specific styles */
    .role-card {
        background: white;
        border-radius: 1rem;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        transition: all 0.3s;
        border-left: 4px solid var(--primary);
    }

    .role-card:hover {
        box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
        transform: translateY(-2px);
    }

    .role-name {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--gray-900);
        margin-bottom: 0.25rem;
    }

    .role-description {
        color: var(--gray-600);
        font-size: 0.875rem;
    }

    .permission-badge {
        display: inline-block;
        padding: 0.375rem 0.875rem;
        border-radius: 0.5rem;
        font-size: 0.8rem;
        font-weight: 500;
        background-color: #ede9fe;
        color: var(--primary);
        margin: 0.25rem;
        border: 1px solid #ddd6fe;
    }

    .permission-count {
        background: var(--primary);
        color: white;
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.875rem;
        font-weight: 600;
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
        .main-content {
            padding-top: 1rem;
        }

        .page-header {
            padding: 1.5rem 0;
        }

        .page-header h1 {
            font-size: 2rem;
        }

        .stats-card, .admin-card, .chart-container {
            margin-bottom: 1rem;
        }
    }
</style>
