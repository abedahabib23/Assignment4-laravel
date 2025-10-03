{{-- <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Real-time Notifications</title>

    <!-- Pusher JS -->
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>

    <!-- Simple CSS for styling -->
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #f8f9fa;
            padding: 20px;
            line-height: 1.6;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            font-size: 2rem;
            font-weight: 600;
        }

        .status-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px 30px;
            background: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
        }

        .status {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }

        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #dc3545;
            transition: background-color 0.3s;
        }

        .status-indicator.connected {
            background: #28a745;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.1); opacity: 0.8; }
            100% { transform: scale(1); opacity: 1; }
        }

        .test-buttons {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #007bff;
            color: white;
        }

        .btn-primary:hover {
            background: #0056b3;
            transform: translateY(-2px);
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #1e7e34;
            transform: translateY(-2px);
        }

        .content {
            padding: 30px;
        }

        .section {
            margin-bottom: 40px;
        }

        .section h2 {
            color: #495057;
            margin-bottom: 20px;
            font-size: 1.5rem;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 10px;
        }

        .notifications-list {
            list-style: none;
        }

        .notification-item {
            background: #fff;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            transition: all 0.3s;
            position: relative;
        }

        .notification-item:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }

        .notification-item.new {
            background: linear-gradient(135deg, #e8f5e8 0%, #d4edda 100%);
            border-color: #28a745;
            animation: slideIn 0.5s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .notification-title {
            font-weight: 600;
            color: #495057;
            margin-bottom: 5px;
        }

        .notification-message {
            color: #6c757d;
            margin-bottom: 8px;
        }

        .notification-time {
            font-size: 12px;
            color: #adb5bd;
        }

        .notification-badge {
            position: absolute;
            top: 10px;
            right: 15px;
            background: #28a745;
            color: white;
            font-size: 10px;
            padding: 2px 6px;
            border-radius: 10px;
            font-weight: 500;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }

        .empty-state img {
            width: 80px;
            opacity: 0.5;
            margin-bottom: 20px;
        }

        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }

        .toast {
            background: #28a745;
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            transform: translateX(400px);
            transition: transform 0.3s ease;
            max-width: 350px;
        }

        .toast.show {
            transform: translateX(0);
        }

        .toast-title {
            font-weight: 600;
            margin-bottom: 5px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #495057;
        }

        .stat-label {
            color: #6c757d;
            font-size: 14px;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>🔔 Real-time Notifications</h1>
        </div>

        <!-- Status Bar -->
        <div class="status-bar">
            <div class="status">
                <div class="status-indicator" id="statusIndicator"></div>
                <span id="connectionStatus">Connecting...</span>
            </div>

            <div class="test-buttons">
                <button class="btn btn-primary" onclick="testDirectPusher()">Test Direct Pusher</button>
                <button class="btn btn-success" onclick="createTestTask()">Create Test Task</button>
            </div>
        </div>

        <!-- Content -->
        <div class="content">
            <!-- Statistics -->
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-number" id="totalNotifications">
                        {{ auth()->user()->notifications->count() }}
                    </div>
                    <div class="stat-label">Total Notifications</div>
                </div>

                <div class="stat-card">
                    <div class="stat-number" id="unreadNotifications">
                        {{ auth()->user()->unreadNotifications->count() }}
                    </div>
                    <div class="stat-label">Unread</div>
                </div>

                <div class="stat-card">
                    <div class="stat-number" id="liveNotifications">0</div>
                    <div class="stat-label">Live Today</div>
                </div>
            </div>

            <!-- Live Notifications Section -->
            <div class="section">
                <h2>🔴 Live Notifications</h2>
                <ul class="notifications-list" id="liveNotifications">
                    <li class="empty-state">
                        <div>📡</div>
                        <p>Waiting for real-time notifications...</p>
                    </li>
                </ul>
            </div>

            <!-- Existing Notifications Section -->
            <div class="section">
                <h2>📋 Recent Notifications</h2>
                <ul class="notifications-list" id="existingNotifications">
                    @forelse(auth()->user()->notifications()->latest()->take(10)->get() as $notification)
                        <li class="notification-item {{ $notification->read_at ? '' : 'unread' }}">
                            <div class="notification-title">
                                {{ $notification->data['title'] ?? 'Task Notification' }}
                            </div>
                            <div class="notification-message">
                                {{ $notification->data['message'] ?? 'A new task was created' }}
                            </div>
                            <div class="notification-time">
                                {{ $notification->created_at->diffForHumans() }}
                            </div>
                            @if(!$notification->read_at)
                                <div class="notification-badge">NEW</div>
                            @endif
                        </li>
                    @empty
                        <li class="empty-state">
                            <div>📭</div>
                            <p>No notifications yet</p>
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <script>
        // User ID for private channels (if needed later)
        const userId = @json(auth()->id());

        // Statistics counters
        let liveNotificationCount = 0;

        // Initialize Pusher
        console.log('Initializing Pusher...');

        // Enable Pusher logging for debugging
        Pusher.logToConsole = true;

        const pusher = new Pusher('b3fa8a9249a1ca53104e', {
            cluster: 'eu',
            forceTLS: true,
            enabledTransports: ['ws', 'wss']
        });

        // Get DOM elements
        const statusIndicator = document.getElementById('statusIndicator');
        const connectionStatus = document.getElementById('connectionStatus');
        const liveNotificationsList = document.getElementById('liveNotifications');
        const liveNotificationsCounter = document.getElementById('liveNotifications');

        // Subscribe to tasks channel
        const tasksChannel = pusher.subscribe('tasks');

        // Listen for task created events
        tasksChannel.bind('task.created', function(data) {
            console.log('Task created event received:', data);
            addLiveNotification(data);
            showToast('New Task Created!', data.title || 'A new task was created');
        });

        // Connection event handlers
        pusher.connection.bind('state_change', function(states) {
            console.log('Pusher state changed:', states.previous, '->', states.current);
            updateConnectionStatus(states.current);
        });

        pusher.connection.bind('connected', function() {
            console.log('✅ Connected to Pusher successfully');
            updateConnectionStatus('connected');
        });

        pusher.connection.bind('error', function(err) {
            console.error('❌ Pusher connection error:', err);
            updateConnectionStatus('error');
        });

        // Update connection status UI
        function updateConnectionStatus(state) {
            const indicator = document.getElementById('statusIndicator');
            const status = document.getElementById('connectionStatus');

            switch(state) {
                case 'connected':
                    indicator.classList.add('connected');
                    status.textContent = 'Connected to Pusher';
                    status.style.color = '#28a745';
                    break;
                case 'connecting':
                    status.textContent = 'Connecting...';
                    status.style.color = '#ffc107';
                    break;
                case 'disconnected':
                    indicator.classList.remove('connected');
                    status.textContent = 'Disconnected';
                    status.style.color = '#dc3545';
                    break;
                case 'error':
                    indicator.classList.remove('connected');
                    status.textContent = 'Connection Error';
                    status.style.color = '#dc3545';
                    break;
                default:
                    status.textContent = state.charAt(0).toUpperCase() + state.slice(1);
            }
        }

        // Add live notification to the list
        function addLiveNotification(data) {
            const list = document.getElementById('liveNotifications');

            // Remove empty state if it exists
            const emptyState = list.querySelector('.empty-state');
            if (emptyState) {
                emptyState.remove();
            }

            // Create notification element
            const li = document.createElement('li');
            li.className = 'notification-item new';
            li.innerHTML = `
                <div class="notification-title">${data.title || 'New Task'}</div>
                <div class="notification-message">${data.message || 'A new task was created'}</div>
                <div class="notification-time">Just now</div>
                <div class="notification-badge">LIVE</div>
            `;

            // Add to top of list
            list.prepend(li);

            // Update counter
            liveNotificationCount++;
            document.getElementById('liveNotifications').textContent = liveNotificationCount;

            // Remove 'new' class after animation
            setTimeout(() => {
                li.classList.remove('new');
            }, 3000);
        }

        // Show toast notification
        function showToast(title, message) {
            const container = document.getElementById('toastContainer');

            const toast = document.createElement('div');
            toast.className = 'toast';
            toast.innerHTML = `
                <div class="toast-title">${title}</div>
                <div>${message}</div>
            `;

            container.appendChild(toast);

            // Trigger animation
            setTimeout(() => toast.classList.add('show'), 100);

            // Remove after 5 seconds
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => container.removeChild(toast), 300);
            }, 5000);
        }

        // Test functions
        function testDirectPusher() {
            console.log('Testing direct Pusher...');
            showToast('Test Started', 'Sending direct Pusher test...');

            fetch('/test-pusher-direct')
                .then(response => response.json())
                .then(data => {
                    console.log('Direct Pusher test response:', data);
                    showToast('Test Response', data.message);
                })
                .catch(error => {
                    console.error('Test failed:', error);
                    showToast('Test Failed', 'Check console for details');
                });
        }

        function createTestTask() {
            console.log('Creating test task...');
            showToast('Test Started', 'Creating test task...');

            fetch('/test-task-event')
                .then(response => response.json())
                .then(data => {
                    console.log('Test task response:', data);
                    showToast('Task Created', 'Test task created successfully');
                })
                .catch(error => {
                    console.error('Task creation failed:', error);
                    showToast('Task Failed', 'Check console for details');
                });
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Page loaded, Pusher initialized');
            updateConnectionStatus('connecting');
        });
    </script>
</body>
</html> --}}



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaskMaster - Manage Your Tasks Efficiently</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4f46e5;
            --primary-dark: #4338ca;
            --secondary: #10b981;
            --accent: #f59e0b;
            --dark: #1f2937;
            --light: #f9fafb;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: var(--dark);
            overflow-x: hidden;
        }

        /* Navbar */
        .navbar {
            padding: 1.5rem 0;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            transition: all 0.3s;
        }

        .navbar.scrolled {
            padding: 1rem 0;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        .navbar-brand {
            font-size: 1.75rem;
            font-weight: 800;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .navbar-brand i {
            font-size: 2rem;
        }

        .nav-link {
            color: var(--dark);
            font-weight: 500;
            margin: 0 0.75rem;
            transition: color 0.3s;
        }

        .nav-link:hover {
            color: var(--primary);
        }

        .btn-primary-custom {
            background: var(--primary);
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 50px;
            border: none;
            font-weight: 600;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(79, 70, 229, 0.3);
        }

        .btn-primary-custom:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(79, 70, 229, 0.4);
        }

        .btn-outline-custom {
            border: 2px solid var(--primary);
            color: var(--primary);
            padding: 0.75rem 2rem;
            border-radius: 50px;
            font-weight: 600;
            background: transparent;
            transition: all 0.3s;
        }

        .btn-outline-custom:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }

        /* Hero Section */
        .hero {
            padding: 150px 0 100px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg width="100" height="100" xmlns="http://www.w3.org/2000/svg"><circle cx="50" cy="50" r="2" fill="white" opacity="0.1"/></svg>');
            background-size: 50px 50px;
        }

        .hero-content {
            position: relative;
            z-index: 1;
        }

        .hero h1 {
            font-size: 3.5rem;
            font-weight: 800;
            color: white;
            margin-bottom: 1.5rem;
            line-height: 1.2;
        }

        .hero p {
            font-size: 1.25rem;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 2rem;
            max-width: 600px;
        }

        .hero-image {
            position: relative;
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }

        .hero-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
        }

        /* Features Section */
        .features {
            padding: 100px 0;
            background: var(--light);
        }

        .section-title {
            text-align: center;
            margin-bottom: 4rem;
        }

        .section-title h2 {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 1rem;
        }

        .section-title p {
            font-size: 1.125rem;
            color: #6b7280;
            max-width: 600px;
            margin: 0 auto;
        }

        .feature-card {
            background: white;
            border-radius: 20px;
            padding: 2.5rem;
            text-align: center;
            transition: all 0.3s;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            height: 100%;
            border: 2px solid transparent;
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            border-color: var(--primary);
        }

        .feature-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2rem;
            color: white;
            box-shadow: 0 10px 30px rgba(79, 70, 229, 0.3);
        }

        .feature-card h3 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 1rem;
        }

        .feature-card p {
            color: #6b7280;
            line-height: 1.8;
        }

        /* Stats Section */
        .stats {
            padding: 80px 0;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
        }

        .stat-item {
            text-align: center;
            padding: 2rem;
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            display: block;
        }

        .stat-label {
            font-size: 1.125rem;
            opacity: 0.9;
        }

        /* CTA Section */
        .cta {
            padding: 100px 0;
            background: var(--dark);
            color: white;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .cta::before {
            content: '';
            position: absolute;
            width: 500px;
            height: 500px;
            background: var(--primary);
            border-radius: 50%;
            top: -250px;
            right: -250px;
            opacity: 0.1;
        }

        .cta::after {
            content: '';
            position: absolute;
            width: 400px;
            height: 400px;
            background: var(--secondary);
            border-radius: 50%;
            bottom: -200px;
            left: -200px;
            opacity: 0.1;
        }

        .cta-content {
            position: relative;
            z-index: 1;
        }

        .cta h2 {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 1.5rem;
        }

        .cta p {
            font-size: 1.25rem;
            margin-bottom: 2.5rem;
            opacity: 0.9;
        }

        /* Footer */
        .footer {
            background: #111827;
            color: white;
            padding: 3rem 0 1.5rem;
        }

        .footer-links {
            list-style: none;
            padding: 0;
        }

        .footer-links li {
            margin-bottom: 0.75rem;
        }

        .footer-links a {
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            transition: color 0.3s;
        }

        .footer-links a:hover {
            color: white;
        }

        .social-icons {
            display: flex;
            gap: 1rem;
        }

        .social-icon {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
        }

        .social-icon:hover {
            background: var(--primary);
            transform: translateY(-3px);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2.5rem;
            }

            .hero p {
                font-size: 1rem;
            }

            .section-title h2 {
                font-size: 2rem;
            }

            .cta h2 {
                font-size: 2rem;
            }

            .stat-number {
                font-size: 2rem;
            }
        }

        /* Animations */
        .fade-in {
            opacity: 0;
            transform: translateY(30px);
            animation: fadeIn 0.8s forwards;
        }

        @keyframes fadeIn {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in:nth-child(1) { animation-delay: 0.1s; }
        .fade-in:nth-child(2) { animation-delay: 0.2s; }
        .fade-in:nth-child(3) { animation-delay: 0.3s; }
        .fade-in:nth-child(4) { animation-delay: 0.4s; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-tasks"></i>
                TaskMaster
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item">
                        <a class="nav-link" href="#features">Features</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#about">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#contact">Contact</a>
                    </li>
                    <li class="nav-item ms-3">
                        <button class="btn btn-outline-custom" onclick="window.location.href='/login'">Login</button>
                    </li>
                    <li class="nav-item ms-2">
                        <button class="btn btn-primary-custom" onclick="window.location.href='/register'">Get Started</button>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 hero-content">
                    <h1>Manage Your Tasks Like a Pro</h1>
                    <p>Stay organized, boost productivity, and never miss a deadline with our powerful task management system.</p>
                    <div class="d-flex gap-3 flex-wrap">
                        <button class="btn btn-primary-custom btn-lg" onclick="window.location.href='/register'">
                            Start Free Today
                        </button>
                        <button class="btn btn-outline-custom btn-lg">
                            <i class="fas fa-play-circle me-2"></i>Watch Demo
                        </button>
                    </div>
                </div>
                <div class="col-lg-6 mt-5 mt-lg-0">
                    <div class="hero-image">
                        <div class="hero-card">
                            <div class="d-flex align-items-center mb-3">
                                <div class="bg-success rounded-circle" style="width: 12px; height: 12px;"></div>
                                <span class="ms-2 fw-bold">3 Tasks Completed Today</span>
                            </div>
                            <div class="border-start border-primary border-3 ps-3 mb-3">
                                <h6 class="mb-1">Complete Project Proposal</h6>
                                <small class="text-muted"><i class="far fa-calendar me-1"></i>Due Today</small>
                            </div>
                            <div class="border-start border-warning border-3 ps-3 mb-3">
                                <h6 class="mb-1">Review Team Feedback</h6>
                                <small class="text-muted"><i class="far fa-calendar me-1"></i>Tomorrow</small>
                            </div>
                            <div class="border-start border-3 ps-3" style="border-color: #e5e7eb !important; opacity: 0.5;">
                                <h6 class="mb-1 text-decoration-line-through">Update Documentation</h6>
                                <small class="text-success"><i class="fas fa-check-circle me-1"></i>Completed</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features" id="features">
        <div class="container">
            <div class="section-title">
                <h2>Everything You Need to Stay Organized</h2>
                <p>Powerful features designed to help you manage tasks efficiently and boost your productivity</p>
            </div>
            <div class="row g-4">
                <div class="col-lg-4 col-md-6 fade-in">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-tasks"></i>
                        </div>
                        <h3>Task Management</h3>
                        <p>Create, organize, and prioritize your tasks with ease. Set due dates, add descriptions, and track progress.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 fade-in">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h3>Analytics Dashboard</h3>
                        <p>Visualize your productivity with beautiful charts and insights. Track completion rates and trends over time.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 fade-in">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h3>Team Collaboration</h3>
                        <p>Work together seamlessly. Assign tasks, share updates, and collaborate with your team in real-time.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 fade-in">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-bell"></i>
                        </div>
                        <h3>Smart Reminders</h3>
                        <p>Never miss a deadline. Get timely notifications and reminders for upcoming and overdue tasks.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 fade-in">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-tags"></i>
                        </div>
                        <h3>Custom Tags</h3>
                        <p>Organize tasks your way with custom tags. Filter and find tasks quickly with powerful search.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 fade-in">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <h3>Mobile Friendly</h3>
                        <p>Access your tasks anywhere, anytime. Fully responsive design works perfectly on all devices.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats">
        <div class="container">
            <div class="row">
                <div class="col-md-3 col-6">
                    <div class="stat-item">
                        <span class="stat-number">10K+</span>
                        <span class="stat-label">Active Users</span>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-item">
                        <span class="stat-number">500K+</span>
                        <span class="stat-label">Tasks Completed</span>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-item">
                        <span class="stat-number">98%</span>
                        <span class="stat-label">Satisfaction Rate</span>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-item">
                        <span class="stat-number">24/7</span>
                        <span class="stat-label">Support Available</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta">
        <div class="container">
            <div class="cta-content">
                <h2>Ready to Get Started?</h2>
                <p>Join thousands of users who are already managing their tasks efficiently</p>
                <button class="btn btn-primary-custom btn-lg" onclick="window.location.href='/register'">
                    Create Free Account
                </button>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4 mb-lg-0">
                    <h4 class="mb-3">
                        <i class="fas fa-tasks me-2"></i>TaskMaster
                    </h4>
                    <p class="text-white-50">Making task management simple, efficient, and enjoyable for everyone.</p>
                    <div class="social-icons mt-3">
                        <a href="#" class="social-icon"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social-icon"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="social-icon"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#" class="social-icon"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-3 col-6 mb-4 mb-lg-0">
                    <h5 class="mb-3">Product</h5>
                    <ul class="footer-links">
                        <li><a href="#">Features</a></li>
                        <li><a href="#">Pricing</a></li>
                        <li><a href="#">Security</a></li>
                        <li><a href="#">Updates</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-md-3 col-6 mb-4 mb-lg-0">
                    <h5 class="mb-3">Company</h5>
                    <ul class="footer-links">
                        <li><a href="#">About</a></li>
                        <li><a href="#">Blog</a></li>
                        <li><a href="#">Careers</a></li>
                        <li><a href="#">Contact</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-md-3 col-6 mb-4 mb-lg-0">
                    <h5 class="mb-3">Resources</h5>
                    <ul class="footer-links">
                        <li><a href="#">Help Center</a></li>
                        <li><a href="#">Tutorials</a></li>
                        <li><a href="#">API Docs</a></li>
                        <li><a href="#">Community</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-md-3 col-6">
                    <h5 class="mb-3">Legal</h5>
                    <ul class="footer-links">
                        <li><a href="#">Privacy</a></li>
                        <li><a href="#">Terms</a></li>
                        <li><a href="#">License</a></li>
                        <li><a href="#">Cookies</a></li>
                    </ul>
                </div>
            </div>
            <hr class="my-4" style="border-color: rgba(255,255,255,0.1);">
            <div class="text-center text-white-50">
                <p class="mb-0">&copy; 2025 TaskMaster. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Smooth scroll for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>
