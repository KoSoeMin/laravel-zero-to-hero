# Student Task Management System

A Laravel web application for planning, organizing, and tracking academic work. Students can organize courses, assignments, and thesis work into projects, then manage tasks through a Todo, In Progress, and Done workflow.

## Current Implementation Status

The web application through Stage 13.1 is implemented. The following product features are available:

- User registration, login, and logout
- Project CRUD with ownership, membership, and deletion safeguards
- Task CRUD with status, priority, due date, assignee, and creator
- Kanban board grouped by task status
- Task status updates for task assignees and project owners/admins
- Task assignment to eligible project members
- Overdue indicators, filtering, and sorting
- Dashboard summaries and project progress
- Role-based authorization with policies and gates
- Admin user management with role changes and administrator safeguards
- Production-safe administrator creation with `php artisan admin:create`
- Database seeding restricted to local and testing environments
- Production environment template, validated trusted proxy configuration, and deployment guide
- Continuous integration for PHP tests, code style, and frontend builds
- Automated feature tests for the web workflow

The following features are **not implemented yet**:

- REST API, Sanctum, and React client

## Current Features

- Welcome page at `/`
- Shared Blade layout, navigation, footer, and reusable UI components
- Authentication pages and session-based login/logout
- `/dashboard` — dashboard summaries and assigned task view
- `/projects` — owned and shared projects with progress
- Project detail, create, edit, delete, and member management pages
- Task list, detail, create, edit, delete, status filter, priority filter, and sorting
- `/projects/{project}/board` — Kanban board with status update controls
- `/admin/users` — admin-only paginated user list and role management
- `php artisan admin:create` — interactive administrator creation for any environment
- Eloquent models and migrations for users, projects, project memberships, and tasks
- Feature and model test suite covering the implemented web workflow
- GitHub Actions CI covering PHP tests, Pint, and the frontend build

## Technology Stack

- PHP 8.4.1+
- Laravel 13
- Blade
- MySQL
- Vite
- Tailwind CSS 4
- PHPUnit

## Architecture Overview

The application follows Laravel's MVC conventions:

- **Routes** — `routes/web.php`
- **Controllers** — `app/Http/Controllers`
- **Models** — `app/Models`
- **Blade views** — `resources/views`
- **Migrations** — `database/migrations`
- **Tests** — `tests`

Key supporting layers follow the same structure:

- Form Requests for validation (`app/Http/Requests`)
- Policies for authorization (`app/Policies`)
- Blade partials and components for shared UI
- Admin middleware for admin-only routes (`app/Http/Middleware`)
- Eloquent API Resources if the optional API phase is implemented

## Role and Authorization Model

| Role | Permissions |
| --- | --- |
| **System Admin** | Global oversight of projects and tasks; can manage any project and its members, update any task status, and access `/admin/users` to promote Students to Admin or demote Admins to Student. Admins cannot demote their own account, and at least one Admin must remain. |
| **Project Owner** | The user referenced by `projects.user_id`; full control of the owned project and its tasks, including task details, assignment, status, deletion, and project membership management. |
| **Project Member** | A collaborator stored in `project_user`; can view the project and its tasks and update the status only of tasks assigned to themselves. Members cannot edit task details, priority, due date, or assignee, and cannot create or delete tasks. Removing a member revokes access immediately and unassigns their tasks in that project. |

Authorization is enforced through policies and gates (`ProjectPolicy`, `TaskPolicy`, and `UserPolicy`) on every project, task, and user-management action, not through hidden UI controls. Admin routes are additionally protected by the `auth` and `admin` middleware, and all web state-changing routes keep CSRF protection enabled.

## Database Overview

Current migrations provide:

- `users` with a role column
- `projects`
- `project_user`
- `tasks` with status, priority, due date, assignee, creator, and soft deletion
- Supporting task indexes, plus Laravel cache, jobs, sessions, and password reset tables

## Requirements

- PHP 8.4.1 or newer with required Laravel extensions
- Composer
- MySQL
- Node.js and npm
- Git

## Local Setup

1. Clone the repository and enter the project directory.

2. Install PHP dependencies:

   ```bash
   composer install
   ```

3. Create the environment file from the example:

   ```bash
   # Windows
   copy .env.example .env

   # macOS / Linux
   cp .env.example .env
   ```

4. Generate the application key:

   ```bash
   php artisan key:generate
   ```

5. Create a MySQL database named `student_task_manager` and update the `DB_*` values in `.env` if your local MySQL credentials differ.

6. Run the database migrations:

   ```bash
   php artisan migrate
   ```

   The `DatabaseSeeder` creates a Student account for `test@example.com` and an Admin account for `admin@example.com` for local development and tests only. It is optional:

   ```bash
   php artisan db:seed
   ```

   Seeding is disabled in production, staging, and every environment other than `local` and `testing`, even when `--force` is passed. Never seed demo accounts in production. Create an administrator interactively instead:

   ```bash
   php artisan admin:create
   ```

7. Install frontend dependencies and build assets:

   ```bash
   npm install
   npm run build
   ```

8. Start the development server:

   ```bash
   php artisan serve
   ```

   For frontend development with Vite:

   ```bash
   npm run dev
   ```

## Environment Configuration

- Copy `.env.example` to `.env` for local development; never commit `.env`.
- `.env.example` uses safe local MySQL defaults and contains no real credentials.
- Use `.env.production.example` as the starting point for production configuration.
- Set `APP_ENV=production`, `APP_DEBUG=false`, and an HTTPS `APP_URL` in production.
- Generate and protect `APP_KEY` in every environment, and back it up securely.
- Configure production database, mail, session, cache, and queue settings through environment variables or the hosting platform's secret store.
- Set `TRUSTED_PROXIES` only to the exact IP addresses or CIDR ranges of your reverse proxy or load balancer. Leave it blank when the application is not behind a trusted proxy, and never use `*`.
- See [`DEPLOYMENT.md`](DEPLOYMENT.md) for the complete production deployment, security, backup, and rollback runbook.

## Running Tests

Run the PHPUnit test suite:

```bash
php artisan test
```

Or through the Composer script:

```bash
composer test
```

The test suite uses SQLite in-memory by default, as configured in `phpunit.xml`. The local application is configured for MySQL.

GitHub Actions runs the suite on PHP 8.4 and 8.5, checks formatting with Pint, and builds frontend assets with Node 24. See `.github/workflows/ci.yml`.

## Project Structure

```text
app/
  Console/Commands/      Artisan commands, including admin:create
  Enums/                 Domain enums
  Http/Controllers/      HTTP controllers
  Models/                Eloquent models
  Providers/             Service providers
config/
  trustedproxy.php       Validated TRUSTED_PROXIES parsing
database/
  factories/             Model factories
  migrations/            Database migrations
  seeders/               Database seeders
resources/
  views/                 Blade templates
routes/
  web.php                Web routes
tests/
  Feature/               HTTP and application feature tests
  Unit/                  Unit tests
```

## Roadmap

1. **Phase 1 — Application shell:** clean up learning demos, establish product routes, layout, navigation, and baseline tests.
2. **Phase 2 — Schema and domain foundation:** complete task fields, roles, relationships, factories, and model tests.
3. **Phase 3 — Authentication and authorization:** registration, login, logout, policies, and ownership scoping.
4. **Phase 4 — Project and task CRUD:** validated web forms, ownership rules, soft deletion, and restoration.
5. **Phase 5 — Kanban and productivity features:** assignment, priority, deadlines, filters, dashboard summaries.
6. **Phase 6 — Hardening and deployment readiness:** expanded tests, documentation, performance review, and production setup.
7. **Phase 7 — Optional API and React:** Sanctum API resources and a React client after the web MVP is complete.

## Security and Production Notes

- Passwords are hashed using Laravel's hashing facilities.
- Web state-changing forms use CSRF protection.
- Mass assignment is restricted on models.
- Authorization is enforced with policies and gates on every project, task, and user-management action.
- Login attempts are rate limited, and session cookies use Laravel's `http_only` and `same_site` defaults; set `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, and `SESSION_HTTP_ONLY=true` in production.
- Secrets belong in `.env` or the deployment platform's secret store and must never be committed.
- Production deployments must disable debug mode, use HTTPS, configure secure cookies, and run built frontend assets.
- `DatabaseSeeder` refuses to run outside `local` and `testing`, even with `--force`. Create production administrators with `php artisan admin:create`; the command prompts interactively and never accepts or logs passwords in shell history.
- Configure `TRUSTED_PROXIES` with exact proxy IPs or CIDRs only when needed; invalid entries fail configuration loading and blank never uses a wildcard.
- See [`DEPLOYMENT.md`](DEPLOYMENT.md) for environment, proxy, queue, scheduler, backup, rollback, and monitoring guidance.

## License and Credits

This project is open-sourced software licensed under the MIT license.

Built with [Laravel](https://laravel.com), [Tailwind CSS](https://tailwindcss.com), and [Vite](https://vite.dev).
