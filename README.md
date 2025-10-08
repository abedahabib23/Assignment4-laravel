# 📋 Laravel Task Management System

<!-- ![Laravel Task Management](https://via.placeholder.com/800x400/4f46e5/ffffff?text=Laravel+Task+Management+System) -->

![Screenshot Description](https://github.com/AmerDawood/laravel_tasks/blob/main/public/screenshots/website.png)

## 🚀 Overview

A comprehensive task management system built with Laravel 12, featuring role-based access control, real-time notifications, and a modern responsive interface. This system allows teams to efficiently manage tasks, assign them to users, track progress, and collaborate effectively.

## ✨ Key Features

### 🔐 Authentication & Authorization
- **JWT Authentication** - Secure token-based authentication
- **Role-Based Access Control** - Admin, Teacher, and Customer roles
- **Email Verification** - Built-in email verification system
- **Session Management** - Secure login/logout functionality

### 📝 Task Management
- **Create & Manage Tasks** - Full CRUD operations for tasks
- **Task Assignment** - Assign tasks to multiple users
- **Status Tracking** - Mark tasks as pending/completed
- **Task Filtering** - Filter by status, role, and search terms
- **Soft Deletes** - Safe task deletion with restore capability

### 🏷️ Organization Features
- **Tags System** - Categorize tasks with custom tags
- **Notes** - Add detailed notes to tasks
- **Priority Levels** - Set task priorities (Low, Medium, High)
- **Due Dates** - Set and track task deadlines

### 👥 User Management
- **User Dashboard** - Personalized dashboard for each user
- **Admin Panel** - Comprehensive admin interface
- **User Export** - Export user data to Excel
- **Role Management** - Create and manage user roles
- **Permission System** - Granular permission control

### 📊 Analytics & Reporting
- **Task Statistics** - Real-time task completion metrics
- **Progress Tracking** - Visual progress indicators
- **Completion Rates** - Track team productivity
- **Data Export** - Export reports and data

### 🔔 Notifications
- **Real-time Notifications** - Instant task assignment alerts
- **Email Notifications** - Email reminders and updates
- **In-app Notifications** - Dashboard notification system
- **Task Response System** - Accept/reject task assignments

## 🛠️ Technology Stack

### Backend
- **Laravel 12** - PHP Framework
- **PHP 8.2+** - Programming Language
- **MySQL/SQLite** - Database
- **JWT Auth** - Authentication
- **Laravel Sanctum** - API Authentication

### Frontend
- **Blade Templates** - Server-side rendering
- **Bootstrap 5** - CSS Framework
- **Font Awesome** - Icons
- **Axios** - HTTP Client
- **JavaScript ES6+** - Client-side scripting

### Additional Packages
- **Laravel DomPDF** - PDF generation
- **Laravel Excel** - Excel import/export
- **L5 Swagger** - API documentation
- **Laravel Telescope** - Debugging and monitoring
- **Pusher** - Real-time features

## 📋 Requirements

- PHP 8.2 or higher
- Composer
- Node.js & NPM
- MySQL 5.7+ or SQLite
- Web server (Apache/Nginx)

## 🚀 Installation

### 1. Clone the Repository
```bash
git clone https://github.com/yourusername/laravel-task-management.git
cd laravel-task-management
```

### 2. Install Dependencies
```bash
composer install
npm install
```

### 3. Environment Setup
```bash
cp .env.example .env
php artisan key:generate
```

### 4. Database Configuration
Update your `.env` file with database credentials:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel_tasks
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

### 5. Run Migrations
```bash
php artisan migrate
php artisan db:seed
```

### 6. Generate JWT Secret
```bash
php artisan jwt:secret
```

### 7. Start Development Server
```bash
php artisan serve
npm run dev
```

## 🎯 User Roles & Permissions

### 👑 Admin
- View all tasks across the system
- Create, edit, and delete any task
- Manage users and roles
- Access analytics dashboard
- Export data and reports

### 👨‍🏫 Teacher
- Create and manage their own tasks
- View tasks assigned to them
- Assign tasks to other users
- Access task management features

### 👤 Customer
- View tasks assigned to them
- Update task status
- Add notes to assigned tasks
- Accept or reject task assignments

## 📱 API Documentation

The system includes comprehensive API documentation powered by Swagger. Access it at:
```
http://localhost:8000/api/documentation
```

### Key API Endpoints
- `POST /api/auth/login` - User authentication
- `GET /api/tasks` - Get tasks (role-filtered)
- `POST /api/tasks` - Create new task
- `PUT /api/tasks/{id}` - Update task
- `DELETE /api/tasks/{id}` - Delete task
- `POST /api/tasks/{id}/assign-users` - Assign users to task

## 🎨 Screenshots

<div align="center">

### 👨‍💼 Admin Dashboard
<img src="https://github.com/AmerDawood/laravel_tasks/blob/main/public/screenshots/admin-dashboard.png" alt="Admin Dashboard" width="800"/>

---

### 👨‍🏫 Teacher Dashboard
<img src="https://github.com/AmerDawood/laravel_tasks/blob/main/public/screenshots/teacher-dashboard.png" alt="Teacher Dashboard" width="800"/>

---

### 👤 User Panel
<img src="https://github.com/AmerDawood/laravel_tasks/blob/main/public/screenshots/user-dashboard.png" alt="User Panel" width="800"/>

---

### 🔐 Authentication
<table>
  <tr>
    <td align="center" width="50%">
      <b>Login Page</b><br/>
      <img src="https://github.com/AmerDawood/laravel_tasks/blob/main/public/screenshots/login.png" alt="Login" width="400"/>
    </td>
    <td align="center" width="50%">
      <b>Register Page</b><br/>
      <img src="https://github.com/AmerDawood/laravel_tasks/blob/main/public/screenshots/register.png" alt="Register" width="400"/>
    </td>
  </tr>
</table>

---

### 📋 Task Management
<table>
  <tr>
    <td align="center" width="50%">
      <b>Task Details</b><br/>
      <img src="https://github.com/AmerDawood/laravel_tasks/blob/main/public/screenshots/task-details.png" alt="Task Details" width="400"/>
    </td>
    <td align="center" width="50%">
      <b>Assign Users to Task</b><br/>
      <img src="https://github.com/AmerDawood/laravel_tasks/blob/main/public/screenshots/assign-user.png" alt="Assign User" width="400"/>
    </td>
  </tr>
</table>

---

### 📚 API Documentation
<img src="https://github.com/AmerDawood/laravel_tasks/blob/main/public/screenshots/api-documentation.png" alt="API Documentation" width="800"/>

</div>

## 🔧 Configuration

### JWT Configuration
The system uses JWT for API authentication. Configure in `config/jwt.php`:
```php
'ttl' => 60, // Token time to live in minutes
'refresh_ttl' => 20160, // Refresh token time to live
```

### Email Configuration
Configure email settings in `.env`:
```env
MAIL_MAILER=smtp
MAIL_HOST=your-smtp-host
MAIL_PORT=587
MAIL_USERNAME=your-email
MAIL_PASSWORD=your-password
```

## 🧪 Testing

Run the test suite:
```bash
php artisan test
```

## 📦 Deployment

### Production Deployment
1. Set `APP_ENV=production` in `.env`
2. Run `php artisan config:cache`
3. Run `php artisan route:cache`
4. Run `php artisan view:cache`
5. Set up web server configuration
6. Configure SSL certificates

### Docker Deployment
```bash
docker-compose up -d
```

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## 📝 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 👥 Authors

- **Your Name** - *Initial work* - [YourGitHub](https://github.com/yourusername)

## 🙏 Acknowledgments

- Laravel Framework
- Bootstrap Team
- Font Awesome
- All contributors and testers

## 📞 Support

For support, email your-email@example.com or create an issue in the repository.

---

**Made with ❤️ using Laravel**
