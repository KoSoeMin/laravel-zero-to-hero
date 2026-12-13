<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

# Student Task Management System — Agent Instructions

These project rules extend the Laravel setup guidance above; they do not replace it. If the two conflict, resolve the conflict explicitly and explain the decision.

## Before You Build

- Read `project-spec.md` before implementing any feature. Treat it as the source of truth for scope, requirements, and phase boundaries.
- Do not implement features from a later roadmap phase than the one currently in progress.
- Inspect existing code and conventions before editing; mimic the surrounding style, libraries, and patterns.

## Conventions

- Follow Laravel 13 conventions and first-party patterns.
- Use MVC architecture: routes → controllers → Form Requests → Eloquent models → Blade views.
- Keep controllers focused and thin. Put complex validation in Form Requests and authorization in Policies/Gates. Introduce services only where logic is shared or does not belong in a controller or model.
- Use the Eloquent ORM instead of raw SQL when practical. Use query builder or raw SQL only when justified, and explain why.
- Use Blade layouts and partials for shared UI structure.
- Do not introduce unnecessary dependencies. Prefer first-party Laravel capabilities; justify any new package.

## Safety and Quality

- Follow security best practices: validate all input, hash passwords, keep CSRF enabled, control mass assignment, enforce authorization on every action, and never commit secrets.
- Do not modify unrelated files. Keep changes scoped to the task.
- Explain important implementation decisions, especially anything touching data modeling, authorization, dependencies, or deviations from the spec.

## Workflow

Follow **Plan → Review → Build → Verify**:

1. **Plan** — describe the files to change and why; wait for approval when the task calls for it.
2. **Review** — re-read the relevant code and the plan before writing.
3. **Build** — implement the approved change only.
4. **Verify** — run relevant checks.

## Verification

- Run relevant tests after implementation, e.g. `php artisan test`, and report the result. Add or update tests when behavior changes.
- Run `php artisan route:list` or syntax checks when routes or PHP files change, as appropriate.
- Confirm no unrelated files or the existing welcome route were changed unintentionally.

## Git

- Never commit unless explicitly requested.
- Never use destructive git operations (force-push, reset --hard) unless explicitly requested.

