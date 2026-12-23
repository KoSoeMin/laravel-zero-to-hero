# Student Task Management System

A Laravel web application for planning, organizing, and tracking academic work. Students can organize courses, assignments, and thesis work into projects, then manage tasks through a Todo, In Progress, and Done workflow.

## Current Implementation Status

This repository is currently at **Phase 1: application shell**. The Laravel foundation, initial product shell, and Eloquent domain foundation are in place.

The following product features are **not implemented yet**:

- Authentication and account management
- Project and task CRUD through the web interface
- Kanban board
- Task assignment, priority, and deadline workflows
- Dashboard analytics
- Roles and policy enforcement
- REST API, Sanctum, and React client

The existing project/task models, migrations, and model-layer tests are a foundation for upcoming phases. They are not exposed as working product features yet.

## Current Features

- Welcome page at `/`
- Product shell routes:
  - `/dashboard` — dashboard placeholder
  - `/projects` — projects placeholder
- Shared Blade layout, navigation, footer, and reusable button component
- Initial Eloquent models and migrations for users, projects, project memberships, and tasks
- Model and query test suite covering the existing Eloquent foundation

## Planned Features

- User registration, login, and logout
- Project CRUD with ownership and membership rules
- Task CRUD with status, priority, due date, assignee, and creator
- Kanban board grouped by task status
- Task assignment to eligible project members
- Overdue indicators, filtering, and sorting
- Dashboard summaries and project progress
- Role-based authorization with policies and gates
- Automated feature tests for the complete web workflow
- Optional post-MVP REST API with Sanctum and a React client

## Technology Stack

- PHP 8.3+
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

Planned additions follow the same structure:

- Form Requests for validation
- Policies/Gates for authorization
- Blade partials and components for shared UI
- Eloquent API Resources if the optional API phase is implemented

## Planned Role and Authorization Model

- **System Admin** — global oversight of projects and tasks; stored on `users.role`
- **Project Owner** — the user referenced by `projects.user_id`; full project control
- **Project Member** — collaborator stored in `project_user`; can view projects and update assigned task progress

Authorization is planned to be enforced through policies and gates on every project and task action, not through hidden UI controls.

## Database Overview

Current migrations provide:

- `users`
- `projects`
- `project_user`
- `tasks`
- Laravel cache, jobs, sessions, and password reset tables

Planned schema work includes task priority, due date, assignee, creator, user role, and supporting indexes. Project lifecycle and deletion rules are defined in the project roadmap.

## Requirements

- PHP 8.3 or newer with required Laravel extensions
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

   The current `DatabaseSeeder` creates a placeholder test user and is optional:

   ```bash
   php artisan db:seed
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

- Copy `.env.example` to `.env`; never commit `.env`.
- `.env.example` uses safe local MySQL defaults and contains no real credentials.
- Set `APP_DEBUG=false` in production.
- Generate and protect `APP_KEY` in every environment.
- Configure production database, mail, session, and cache settings through environment variables or the hosting platform's secret store.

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

## Project Structure

```text
app/
  Enums/                 Domain enums
  Http/Controllers/      HTTP controllers
  Models/                Eloquent models
  Providers/             Service providers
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
- Authorization will be enforced with policies and gates on every project and task action.
- Authentication rate limiting and secure session configuration will be added with the auth phase.
- Secrets belong in `.env` or the deployment platform's secret store and must never be committed.
- Production deployments must disable debug mode, use HTTPS, configure secure cookies, and run built frontend assets.

## License and Credits

This project is open-sourced software licensed under the MIT license.

Built with [Laravel](https://laravel.com), [Tailwind CSS](https://tailwindcss.com), and [Vite](https://vite.dev).
