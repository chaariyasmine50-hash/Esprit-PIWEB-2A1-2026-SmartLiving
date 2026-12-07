# Integration notes: Smart Living User module

Source: Smart Living Team's repository User module (MIT license, see project root). The source has its own `UserModel`, `UserController`, `AuthController`, views and `smartliving.sql` schema. Directly replacing the forum files would break existing post/comment foreign keys and security/session assumptions.

Adapted features in this project:

| Team User module | Unified Smart Living application |
|---|---|
| `users.username`, `first_name`, `last_name` | Added to existing `users` table; `name` kept as display name for forum compatibility |
| `users.password` | Kept original secure `password_hash` field; bcrypt hashes from team demo accounts remain compatible |
| `role=user/admin` | Migrated from `citizen/admin` to `user/admin` |
| `status=active/blocked` | Added manual block; original timed/permanent bans and warnings still work |
| `points` | Added to same users table |
| Team login/register/profile | Adapted into existing `auth` and new `user` MVC routes and views |
| Team admin CRUD | Adapted into `user/create`, `user/edit`, `user/update`, `user/delete`, `user/toggleStatus`, `admin/users`; role/status filters and user statistics are included |
| Team standalone `smartliving.sql` | **Not imported** because it drops tables; replaced with non-destructive `migration_smartliving_users.sql` |

The isolated test database is `smart_living_test_db`. Data migration keeps IDs and forum references in the test copy; the application connection configuration targets only that database. The website is branded **Smart Living**.

All mutating routes use POST + CSRF; permissions are enforced server-side. Existing Forum, Moderation, Warnings and Dashboard code remains in the same application.
