# Student Task Management System — Project Specification

## 1. Project Overview and Goals

The Student Task Management System is a Laravel learning project that helps students plan, organize, and track academic work. Projects (for example, a course, a group assignment, or a thesis) contain tasks that move through a Kanban workflow: Todo, In Progress, and Done.

This is a learning-first project. Each phase introduces a new layer of Laravel so the developer can build understanding incrementally rather than jumping straight to a finished application.

Goals:

- Practice the Laravel MVC request lifecycle using controllers, Blade views, and routes.
- Learn relational data modeling with MySQL, migrations, and Eloquent relationships.
- Implement authentication and authorization with policies and roles.
- Build complete, validated CRUD features for projects and tasks.
- Add a Kanban board, assignment, priorities, deadlines, and dashboard analytics.
- Expose a REST API secured with Sanctum and consume it from a React front end.
- Finish with automated testing, queues, performance work, and deployment.

Non-goals for early phases:

- No API, Sanctum, or React before Phase 5.
- No unnecessary third-party packages; prefer first-party Laravel features.

## 2. Target Users

- **Students (primary):** create projects, manage their own tasks, track deadlines and priorities, and view their progress.
- **Team members / collaborators:** assigned to shared projects and tasks; may update task status and progress.
- **Instructors / administrators:** oversee users and projects, manage roles and permissions, and review activity and analytics.

Key user needs: a clear view of what is due, who owns each task, and how much work remains in each stage.

## 3. Technology Stack

- **Language:** PHP 8.4.1+
- **Framework:** Laravel 13
- **Templating:** Blade
- **Database:** MySQL (SQLite allowed for local tests and early development)
- **Frontend tooling:** Vite with Tailwind CSS (already part of the Laravel skeleton)
- **API (Phase 5):** Laravel Sanctum token authentication, consumed by a React single-page app
- **Testing:** PHPUnit (Laravel feature and unit tests)
- **Async / operations (Phase 6):** Laravel queues, caching, and standard deployment practices

Dependencies must be justified. New packages are added only when a first-party Laravel capability does not reasonably cover the need.

## 4. Core Features

### 4.1 User Registration and Login

- Register with name, email, and password.
- Log in and log out with secure session handling.
- Password reset and email verification as later enhancements.
- Guests are redirected to login; authenticated users reach the dashboard.

### 4.2 Project CRUD

- Create, view, edit, and delete projects.
- Each project has an owner, a name, a description, and timestamps.
- Project lists show ownership, task counts, and progress.
- Deletion rules (cascade or restrict) are defined explicitly.

### 4.3 Task CRUD

- Create, view, edit, and delete tasks within a project.
- Tasks have a title, description, status, priority, due date, and assignee.
- Tasks are always scoped to a project and authorized against the project.

### 4.4 Kanban Board

- Board columns: **Todo**, **In Progress**, **Done**.
- Tasks are grouped by status; counts and empty states are shown per column.
- Status changes are validated against the allowed set of statuses.
- Drag-and-drop is optional and only introduced after the server-side flow works.

### 4.5 Task Assignment

- A task can be assigned to a project member or left unassigned.
- Assignees can be changed by users with permission over the project.
- Assignment is validated so only eligible users can be assigned.

### 4.6 Task Priority and Deadlines

- Priority levels: Low, Medium, High (optionally Urgent).
- Optional due date with overdue highlighting.
- Filtering and sorting by priority and due date.

### 4.7 Dashboard and Analytics

- Summary metrics: number of projects, tasks by status, overdue tasks, tasks due soon.
- Per-user view of assigned work.
- Project-level progress (percent done, counts per column).
- Analytics are computed with efficient Eloquent queries, not raw SQL unless justified.

### 4.8 Roles and Permissions

- Roles such as Student and Admin (optionally Instructor / Collaborator).
- Authorization enforced with Gates and Policies, not ad-hoc checks in views.
- Users may only read or modify resources they own or are assigned to, unless they hold an admin role.
- Role and permission rules are documented and tested.

## 5. Database Design Overview

Conceptual entities and relationships (final schema is defined in Phase 2 migrations):

- **users:** name, email (unique), password hash, role, timestamps.
- **projects:** name, description, owner/creator reference to `users`, timestamps.
- **project membership (optional):** links users to projects they collaborate on, with a role on the project.
- **tasks:** title, description, status (enum: todo, in_progress, done), priority (enum: low, medium, high), due date, project reference, assignee reference to `users`, creator reference, timestamps.
- **roles / permissions (optional):** introduced only if simple role columns become insufficient.

Relationships:

- User has many Projects (owned) and belongs to many Projects (membership).
- Project has many Tasks; a Task belongs to a Project.
- Task belongs to an assignee (User) and a creator (User).
- User has many assigned Tasks.

Constraints and indexes:

- Foreign keys with explicit on-delete behavior.
- Unique email on users.
- Indexes on task status, priority, due date, project reference, and assignee reference.
- Status and priority constrained to known values (enum or validated string columns).

## 6. Application Architecture

Standard Laravel MVC:

- **Routes** (`routes/web.php`, later `routes/api.php`) map HTTP verbs and paths to controllers.
- **Controllers** are thin: validate input, call models/services, and return views or responses.
- **Form Requests** handle complex validation and authorization.
- **Models** (Eloquent) own relationships, scopes, casts, and small domain helpers.
- **Views** (Blade) render UI and use layout/partials for shared structure.
- **Policies / Gates** centralize authorization decisions.
- **Middleware** handles authentication and other cross-cutting concerns.
- **Services** are introduced only where logic is shared or does not belong in a controller or model.

Directory responsibilities follow Laravel defaults: `app/Http/Controllers`, `app/Http/Requests`, `app/Models`, `app/Policies`, `resources/views`, `database/migrations`, `routes`, and `tests`.

Phase 5 adds an API layer (API controllers / resources) and a React client that talks to the API using Sanctum tokens; the existing web UI continues to work through the same domain models.

## 7. Security Requirements

- Passwords are hashed with Laravel's hashing (never stored or logged in plain text).
- CSRF protection stays enabled for all web state-changing routes.
- Mass-assignment is controlled with `$fillable` / `$guarded` on models.
- All user input is validated server-side; complex rules live in Form Requests.
- Authorization is enforced with Policies/Gates on every project and task action — never rely on hidden UI.
- Route model binding plus scoping prevents access to resources the user does not own.
- Sessions and cookies follow secure defaults; secrets live in `.env` and are never committed.
- Rate limiting protects authentication and sensitive endpoints.
- API tokens (Phase 5) are scoped and revocable; token abilities reflect the acting user's permissions.
- Errors show user-safe messages; no stack traces or sensitive data leak to users in production.

## 8. Development Roadmap

### Phase 1: Laravel MVC and Blade

- Learn routing, controllers, and Blade views.
- Build static/mock pages (home, projects list, project detail, board layout) with placeholder data.
- Establish the shared layout, navigation, and styling foundation.

Exit criteria: pages render through controllers and Blade; the welcome route stays intact.

### Phase 2: MySQL, Migrations, Eloquent Relationships and CRUD

- Configure MySQL, create migrations for users, projects, and tasks.
- Define Eloquent models and relationships.
- Implement validated Project and Task CRUD with Blade forms.

Exit criteria: data persists in MySQL; full CRUD works with server-side validation.

### Phase 3: Authentication and Authorization

- Add registration, login, and logout.
- Add policies and gates for project and task ownership.
- Protect routes and scope queries to the authenticated user.

Exit criteria: guests are redirected; users can only act on permitted resources; authorization is tested.

### Phase 4: Complete Project Management Features

- Kanban board driven by task status.
- Task assignment, priority, and deadlines.
- Dashboard and analytics summaries.
- Roles and permissions refined and enforced.
- Filters, sorting, and overdue indicators.

Exit criteria: all core features work end to end through the web UI.

### Phase 5: REST API, Sanctum and React

- Add API routes and JSON resources.
- Secure the API with Sanctum tokens.
- Build a React client consuming the API.

Exit criteria: authenticated API access works and the React client performs core flows against it.

### Phase 6: Testing, Queues, Performance and Deployment

- Expand feature and unit test coverage.
- Use queues for slow or deferred work (e.g., notifications, reports).
- Profile and optimize queries, add caching where it helps.
- Prepare production configuration and deployment.

Exit criteria: a reliable test suite passes, performance is reasonable, and the app deploys reproducibly.
