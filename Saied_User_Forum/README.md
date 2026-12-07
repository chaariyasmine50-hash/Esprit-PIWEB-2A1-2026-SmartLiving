# SMART LIVING

Smart Living is a PHP MVC application combining the team's User Management foundation with the Community Forum, moderation, reactions, warnings, and account bans.

## Features

- Secure registration, login/logout, session handling, and CSRF-protected mutations.
- User profile editing, password change, account deletion, and green points.
- Admin user CRUD, role/status management, search and role/status filters.
- A dedicated citizen dashboard and an admin dashboard with user and forum statistics.
- Forum posts, comments, reactions, image uploads, moderation, warnings, and timed/permanent bans.
- One `users` table connecting all forum ownership and moderation relationships.

## Database safety

The application reads its database settings from environment variables. Configure them to use a dedicated test database; never point this project at the team's shared database. The team's SQL setup file is separate and must not be imported into this project.

For isolated setup and migration steps, see [SMART_LIVING_SETUP.md](./SMART_LIVING_SETUP.md).
