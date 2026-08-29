# Shynu Workspace

A production-oriented **multi-tenant project management** application built with Laravel 13, Sanctum API authentication, MySQL, Blade, Bootstrap, and jQuery.

Every tenant (company) operates in complete data isolation — users, projects, tasks, comments, attachments, and activity logs are scoped by `company_id`.

---

## Features

### Multi-Tenant Architecture
- **Company-based isolation** — every resource is scoped to a company via `company_users` pivot table
- **Cross-tenant security** — controllers resolve the authenticated user's company before accepting resource IDs; a resource from another company returns 404

### Role-Based Access Control (RBAC)
| Role | Capabilities |
|------|-------------|
| **Owner** | Full access: manage company settings, users, projects, tasks, reports, activity logs |
| **Admin** | Manage users, projects, tasks, and view reports |
| **Manager** | Manage projects, create/assign tasks, view reports |
| **Employee** | View/update assigned tasks, add comments |

### Project Management
- Full CRUD for projects with status (active/completed/archived)
- Date range tracking (start_date, end_date)
- Budget and progress tracking
- Project search and filtering

### Task Management
- Full CRUD for tasks with priorities (low/medium/high/urgent) and statuses (todo/in_progress/done)
- Task assignment with tenant-scoped validation
- Time tracking (estimated_hours, actual_hours)
- Due date with overdue detection
- Search, filter by status/priority/assignee, sortable columns

### Comments & Attachments
- Task commenting with full CRUD
- File attachment upload/download support (up to 10MB)
- Activity logging for all mutations (old/new values)

### Dashboard & Reports
- Company-wide statistics (projects, tasks, members)
- Priority breakdown and task status overview
- Recent projects and tasks
- Personal pending tasks view

### Profile Management
- View and update user profile (name, avatar, phone, bio)
- Password change with current password verification

---

## Database Schema

### Tables

| Table | Description | Key Columns |
|-------|-------------|-------------|
| `users` | User accounts | id, name, email, avatar, phone, bio, email_verified_at, password |
| `companies` | Tenant organizations | id, name, slug, description, logo, website, email, is_active |
| `roles` | Role definitions | id, name, description |
| `company_users` | Company membership pivot | id, company_id, user_id, role_id |
| `projects` | Projects within companies | id, company_id, name, description, status, created_by, start_date, end_date, budget, progress |
| `tasks` | Tasks within projects | id, company_id, project_id, assigned_to, title, description, priority, status, due_date, created_by, estimated_hours, actual_hours, notes, sort_order |
| `task_comments` | Comments on tasks | id, company_id, task_id, user_id, body |
| `attachments` | File attachments | id, company_id, task_id, uploaded_by, name, path, mime_type, file_size |
| `activity_logs` | Audit trail | id, company_id, user_id, action, entity_type, entity_id, old_values, new_values, created_at |
| `personal_access_tokens` | Sanctum API tokens | id, tokenable_type, tokenable_id, name, token, abilities |

### Indexes
- `company_users`: unique(company_id, user_id), index(user_id, company_id)
- `projects`: index(company_id, status)
- `tasks`: index(company_id, status, priority), index(company_id, assigned_to), index(project_id, status)
- `task_comments`: index(company_id, task_id)
- `activity_logs`: index(company_id, entity_type, entity_id)

---

## API Endpoints

### Public Routes

| Method | Endpoint | Description |
|--------|----------|-------------|
| `POST` | `/api/register` | Create account + company |
| `POST` | `/api/login` | Authenticate and get token |

### Authenticated Routes

Send token as `Authorization: Bearer <token>` header.

#### Authentication & Profile

| Method | Endpoint | Description |
|--------|----------|-------------|
| `POST` | `/api/logout` | Revoke token |
| `GET` | `/api/user` | Get current user |
| `GET` | `/api/profile` | Get profile details |
| `PUT` | `/api/profile` | Update profile |
| `PUT` | `/api/profile/password` | Change password |

#### Company

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/company` | Get company details |
| `POST` | `/api/companies` | Create new company |
| `PUT` | `/api/company` | Update company (Owner only) |

#### Users (Company Members)

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/users` | List company users (Admin+) |
| `POST` | `/api/users` | Add user to company (Admin+) |
| `DELETE` | `/api/users/{id}` | Remove user from company |

#### Dashboard

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/dashboard` | Get company statistics |

#### Activity Logs

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/activity-logs` | List activity logs (with filters) |

#### Projects

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/projects` | List projects (search, filter, paginate) |
| `POST` | `/api/projects` | Create project |
| `GET` | `/api/projects/{id}` | Get project with tasks |
| `PUT` | `/api/projects/{id}` | Update project |
| `DELETE` | `/api/projects/{id}` | Delete project |

#### Tasks

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/tasks` | List tasks (search, filter, paginate) |
| `GET` | `/api/tasks/{id}` | Get task details |
| `POST` | `/api/projects/{projectId}/tasks` | Create task under project |
| `PUT` | `/api/tasks/{id}` | Update task |
| `DELETE` | `/api/tasks/{id}` | Delete task |

#### Task Comments

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/tasks/{taskId}/comments` | List comments |
| `POST` | `/api/tasks/{taskId}/comments` | Add comment |
| `DELETE` | `/api/tasks/{taskId}/comments/{commentId}` | Delete comment |

#### Attachments

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/tasks/{taskId}/attachments` | List attachments |
| `POST` | `/api/tasks/{taskId}/attachments` | Upload attachment |
| `DELETE` | `/attachments/{id}` | Delete attachment |

---

## Setup

### Prerequisites
- PHP 8.3+
- Composer
- MySQL 8+ or SQLite

### Installation

```sh
# Clone the repository
git clone <repository-url>
cd projectmanagement

# Install dependencies
composer install

# Setup environment
cp .env.example .env
php artisan key:generate

# Create database
# For MySQL: create a database named 'project_management'
# For SQLite: uncomment the SQLite lines in .env

# Run migrations and seed
php artisan migrate:fresh --seed

# Start the server
php artisan serve
```

### Demo Accounts

After seeding, the following accounts are available (password: `password`):

| Email | Role |
|-------|------|
| `owner@example.com` | Owner |
| `admin@example.com` | Admin |
| `manager@example.com` | Manager |
| `employee1@example.com` | Employee |
| `employee2@example.com` | Employee |

### Testing

```sh
# Run all tests
php artisan test

# Run specific test suite
php artisan test --testsuite=Feature
```

### Queue Worker (for notifications)

```sh
php artisan queue:work
```

---

## Architecture

### Models & Relationships

- **User** — belongsToMany Company, belongsToMany Role, hasMany assignedTasks
- **Company** — belongsToMany User, hasMany Project, hasMany Task, hasMany ActivityLog
- **Project** — belongsTo Company, belongsTo Creator(User), hasMany Task
- **Task** — belongsTo Company, belongsTo Project, belongsTo Assignee(User), belongsTo Creator(User), hasMany TaskComment, hasMany Attachment
- **TaskComment** — belongsTo Task, belongsTo User, belongsTo Company
- **Attachment** — belongsTo Task, belongsTo Uploader(User), belongsTo Company
- **ActivityLog** — belongsTo Company, belongsTo User
- **Role** — belongsToMany User

### Middleware & Guards

- Sanctum token authentication for all API routes
- `canManage()` helper on User model for role-based authorization
- Policies for Project and Task authorization

### Caching

- Project list responses are cached per company and invalidated after writes
- Uses `Cache::remember()` with 60-second TTL for project data

### Activity Logging

- All create/update/delete mutations on Company, Project, Task, Comment, Attachment, and User are logged
- Logs store both `old_values` and `new_values` as JSON for audit trail

### Notifications

- Task assignment notifications dispatched via `SendTaskAssignmentNotification` job
- Uses Laravel Mail channel (configurable via `.env`)

---

## Configuration

### Environment Variables

Key variables in `.env`:

```env
# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=project_management
DB_USERNAME=root
DB_PASSWORD=

# Or use SQLite for development
# DB_CONNECTION=sqlite
# DB_DATABASE=

# Queue (for async notifications)
QUEUE_CONNECTION=database

# Cache
CACHE_STORE=database

# Mail (for notifications)
MAIL_MAILER=smtp
```

---

## Testing

The test suite includes:

- **AuthenticationTest** — login, token, logout flow
- **TenantIsolationTest** — cross-company access prevention
- **RolePermissionTest** — RBAC enforcement for all roles
- **ProjectTest** — project CRUD, search, role-based access
- **TaskTest** — task CRUD, assignment, status filtering
- **TaskCommentTest** — comment CRUD
- **ProfileTest** — profile update, password change
- **DashboardTest** — stats endpoint validation

---

## Trade-offs & Future Improvements

1. **Multi-company context** — Users belonging to multiple companies need a company-selection UI
2. **Request/Form Request classes** — Dedicated validation classes as the API surface grows
3. **API Resources** — Transform models to consistent response format
4. **Rate limiting** — Add API rate limiting per token
5. **Soft deletes** — Add soft deletes for projects and tasks for data recovery
6. **File storage** — Move from public to S3-compatible storage for production
7. **Real-time updates** — WebSocket support for live task/comment updates
8. **Export** — CSV/PDF export for reports and task lists
