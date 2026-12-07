# SMART LIVING setup

## Project structure

This is one PHP MVC application. `controllers/` handles requests and authorization, `models/` owns PDO queries, `views/` renders the site, `core/` contains routing/auth/security/validation helpers, and `public/` contains CSS, JavaScript, images, and uploads.

The team User Management behavior is integrated into the existing `Models\User` and `Controllers\UserController` flow. Forum posts, comments, reactions, warnings, and bans use that same `users.id`. There is one login/session system and one `users` table.

## Database safety and setup

The application reads database connection settings from environment variables; no database credentials are stored in this project. Configure `SMARTLIVING_DB_HOST`, `SMARTLIVING_DB_NAME`, `SMARTLIVING_DB_USER`, and `SMARTLIVING_DB_PASSWORD` for the PHP/Apache process. Use a dedicated test database, such as `smart_living_test_db`. Do not point this application at the team's database or import the team's destructive SQL.

For a fresh isolated copy:

1. Start MySQL in XAMPP.
2. Configure `SMARTLIVING_DB_HOST`, `SMARTLIVING_DB_NAME`, `SMARTLIVING_DB_USER`, and `SMARTLIVING_DB_PASSWORD` for the PHP/Apache process. Use only a dedicated test database named `smart_living_test_db`.
3. Run `database/schema.sql` only for a fresh test installation. It creates/selects `smart_living_test_db`; do not run it against the team's database or an existing database with data to preserve.
4. The `migration_smartliving_users.sql` and `migration_features.sql` files are for upgrading compatible test schemas. Review and back up the test database before running either. `migration_phase3_review.sql` is explicitly marked review-only and must not be executed without approval.
5. To create local demo accounts, set `SMARTLIVING_ADMIN_PASSWORD` and `SMARTLIVING_USER_PASSWORD` in the local process environment, then run `php database/seed.php`. The script hashes the values, verifies the selected database, and refuses to overwrite an existing demo email or username. Never put passwords in source files or commit them.

## Run on XAMPP

1. Place `Saied_User_Forum` under the XAMPP `htdocs` directory and serve it as its own PHP web root.
2. Start Apache and MySQL in the XAMPP Control Panel.
3. Configure the four `SMARTLIVING_DB_*` environment variables for Apache and prepare the dedicated test database.
4. Open `http://localhost/<repository-directory>/Saied_User_Forum/`, adjusting the URL to match where the repository is located under `htdocs`.

Set the four database environment variables above before starting Apache. Never use the team's shared database.

## User and admin functionality

- Citizens can register, log in/out, use the Smart Living dashboard, edit their profile, change their password, delete their account, and view points/status.
- Admins can search and filter accounts by text, role, and status; create/edit/delete accounts; manage roles, blocking, and points; and review recent registrations and combined user/forum statistics.
- The community includes posts, comments, post/comment reactions, image uploads, moderation, warnings, and temporary/permanent bans.
- Admin-only routes and state-changing forms are server-authorized and CSRF-protected. User IDs and foreign-key relationships are preserved in the test restore.

## Testing

Run PHP syntax checks from PowerShell:

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { & 'C:\xampp\php\php.exe' -l $_.FullName }
```

In the browser, verify registration/login/logout, profile and password changes, admin user CRUD and filters, forum posting/comments/reactions, and moderation. The demo seeder is intentionally non-destructive: if either demo email or username already exists, it exits without changing that account.

## Known environment limitations

Apache/browser testing depends on XAMPP being running and the environment variables being configured. The application does not implement the team's other Smart Living service modules (urban reporting, events, rewards, complaints, or donations); only the requested User Management and Community Forum are included here.
