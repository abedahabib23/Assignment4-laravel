<!DOCTYPE html>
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
</html>
