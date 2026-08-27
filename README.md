# Northstar Workspace

Production-oriented multi-tenant project management starter built with Laravel 13, Sanctum, MySQL, Blade, Bootstrap, and jQuery.

## Setup

1. Copy `.env.example` to `.env`.
2. Create a MySQL database named `project_management`.
3. Keep `DB_USERNAME=root` and `DB_PASSWORD=` empty for the requested local setup, or change them for your environment.
4. Run `composer install`.
5. Run `php artisan key:generate`.
6. Run `php artisan migrate --seed`.
7. Start the app with `php artisan serve`.

Demo owner: `owner@example.com` / `password`.

## Architecture

- `company_users` is the membership boundary. Every tenant-owned table stores `company_id`.
- Controllers resolve the authenticated user's company before accepting resource IDs. A resource from another company therefore returns 404, even when its numeric ID is guessed.
- Policies and role helpers enforce Owner, Admin, Manager, and Employee capabilities.
- Task listings use eager loading, indexed filters, bounded pagination, search, and safe sort direction handling.
- Project list responses are cached per company and invalidated after project writes.
- Important mutations write `activity_logs` with old/new JSON values.
- Assignment notifications are dispatched to the database queue through `SendTaskAssignmentNotification`; run `php artisan queue:work` in production.

## API

Public: `POST /api/register`, `POST /api/login`

Authenticated: `POST /api/logout`, project CRUD endpoints, nested project task creation/listing, task detail/update, and nested task comments. Send the Sanctum token as `Authorization: Bearer <token>`.

## Testing

Run `php artisan test`. The feature suite includes cross-company URL and listing isolation. Add authorization, status transition, assignment, and reporting scenarios as the domain expands.

## Trade-offs

The current UI is intentionally a lightweight Blade dashboard backed by the JSON API, using CDN Bootstrap and jQuery for fast deployment. For a larger product, move the dashboard assets into the Vite build, add company-selection context for users belonging to multiple companies, and introduce dedicated request/resource classes as the API surface grows.
