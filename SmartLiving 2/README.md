# Smart Living – Smart City Platform for Tunisian Municipalities

## Overview
This project was developed as part of the **PIWEB – 2nd Year Engineering Program** at **Esprit School of Engineering** (Academic Year 2026–2027).

Smart Living is a web platform that connects citizens and their municipality. Citizens report urban problems, join green events, discuss in a community forum, earn green rewards, file complaints and support local campaigns with donations. Administrators manage the whole platform from a secured back office.

## Table of Contents
- [Overview](#overview)
- [Features](#features)
- [Tech Stack](#tech-stack)
- [Architecture](#architecture)
- [Security](#security)
- [Contributors](#contributors)
- [Academic Context](#academic-context)
- [Getting Started](#getting-started)
- [Contribution](#contribution)
- [License](#license)
- [Acknowledgments](#acknowledgments)

## Features

### User Management (shared module) – done
| Feature | Who | Action |
|---|---|---|
| Register (password hashed with bcrypt) | Visitor | `?action=register` |
| Log in / Log out (PHP sessions) | Everyone | `?action=login` / `?action=logout` |
| Personal space (front office) | User | `?action=dashboard` |
| Read / update my profile | User | `?action=profile` |
| Change my password | User | `?action=password` |
| Delete my account | User | `?action=account_delete` |
| Admin dashboard (statistics) | Admin | `?action=admin` |
| List, search and filter users | Admin | `?action=admin_users` |
| Create a user and choose his role | Admin | `?action=admin_user_create` |
| Update a user, change role, status and points | Admin | `?action=admin_user_edit&id=…` |
| Change a role (Citizen / Administrator) directly in the table | Admin | `?action=admin_user_role` |
| Suspend / reactivate an account | Admin | `?action=admin_user_status` |
| Delete a user | Admin | `?action=admin_user_delete` |

**Roles:** `user` (citizen → front office) and `admin` (back office). Every sensitive page checks the role on the server (`requireAuth()` / `requireRole('admin')`). A user who opens an admin URL gets **403 – Access denied**. A suspended account cannot log in and is logged out immediately. The last administrator can never be demoted, suspended or deleted.

### Green Rewards (Pack 1 --- * Reward) – done
| Feature | Who | Action |
|---|---|---|
| See all packs: completed, in progress or locked | User | `?action=rewards` |
| Open a pack: progress bar and rewards by level of points | User | `?action=pack&id=…` |
| **AF** – Next pack: unlocked when the previous pack is completed | User | `?action=pack&id=…` |
| **AF** – Leaderboard podium of the top 3 green citizens | User | `?action=rewards` |
| Packs CRUD (name, description, level, color) + search | Admin | `?action=admin_packs` |
| Rewards CRUD (name, description, points, icon, pack) + filter by pack | Admin | `?action=admin_rewards` |

Business rules: P1 is always open; a pack opens when the citizen reaches the goal of the previous pack (the goal is the points of its most expensive reward); a locked pack cannot be opened even by typing its URL; two rewards of the same pack cannot have the same points; deleting a pack deletes its rewards.

### Urban Reporting
- Citizens create incidents, view their own reports, and edit/delete them while their status is `SUBMITTED`. Incident details include location, optional coordinates and a private photo.
- Incident forms include an interactive Leaflet map using OpenStreetMap tiles. Citizens can choose or drag a marker, or request their current location through the browser; the written address remains a separate description and coordinates use the existing `latitude` and `longitude` fields.
- Selecting a point can request a reverse-geocoded address through a same-origin PHP proxy to OpenStreetMap Nominatim. Requests are debounced, rate-limited to at most one per second across the application on one server, and cached in the user's session; no lookup runs on page load or while typing. The endpoint can be changed with `SMARTLIVING_NOMINATIM_ENDPOINT` to a compatible HTTPS service. Follow the [Nominatim Usage Policy](https://operations.osmfoundation.org/policies/nominatim/); its public service is capacity-limited and not guaranteed.
- Administrators search and filter incidents, review status statistics, update status and priority, and manage incident categories.
- Administrators can open the City Incident Map (`?action=admin_incident_map`) to view coordinate-bearing incidents, filter by category, priority and status, and open incident details or Google Maps directions. Map data contains incident fields only and excludes citizen identity details.
- Administrators can open the Urban Reporting Analytics dashboard (`?action=admin_analytics`) for real incident/task totals and incident charts. The resolution rate is resolved incidents divided by all incidents; active tasks are `TODO` and `IN_PROGRESS`, and overdue tasks are active tasks past `dueDate`.
- Citizens receive in-app notifications when an administrator changes an incident status. The notification bell links to `?action=notifications`, reads its count from `?action=notification_unread_count`, and marks an item read through the CSRF-protected `?action=notification_mark_read` POST route. This feature requires the additive `migrations/003_create_incident_notifications.sql` migration to be reviewed and applied to `smartliving_urban_dev`; the application does not run migrations automatically.
- Category create, edit, activate/deactivate, and delete-unused-category actions are protected by server-side role checks and CSRF tokens. Signed-in users can browse active categories.
- Administrators manage tasks from an incident's details page. Tasks can be created, listed, edited and deleted; citizens can view tasks for their own incidents.
- One incident can have many tasks. `task.incidentId` references `incident.id`; `incident.category_id` references `incident_category.id`.
- Priority recommendations and duplicate detection are rule-based assistance; the administrator retains control of the final priority, and citizens may confirm a report after a duplicate warning.

### Modules (one per team member)
| Module | Entities |
|---|---|
| Urban Reporting | Incident, IncidentCategory, Task |
| Green Events | GreenEvent, EventParticipation |
| Forum | Post, Comment |
| Green Rewards | Pack, Reward |
| Complaints | Reclamation, Response |
| Donations | Campaign, Donation |

## Tech Stack
### Frontend
- HTML5, CSS3
- JavaScript (client-side form validation)

### Backend
- PHP 8 (MVC architecture, PDO)
- MySQL / MariaDB (XAMPP)

## Architecture
The project follows the **MVC** architecture of the workshop *Sessions and PHP Security*:

```
SmartLiving/
├── config/
│   └── database.php          # PDO connection (Singleton)
├── controllers/
│   ├── AuthController.php    # register, login, logout, sessions, roles, CSRF
│   ├── UserController.php    # user CRUD + profile
│   ├── IncidentCategoryController.php # incident category CRUD
│   ├── IncidentController.php # incident CRUD, permissions and status workflow
│   ├── TaskController.php    # task CRUD and incident-scoped access
│   └── NotificationController.php # recipient-scoped incident notifications
├── models/
│   ├── UserModel.php         # attributes + getters/setters only
│   ├── Incident.php          # incident entity
│   ├── IncidentCategory.php  # category entity
│   ├── Task.php              # task entity
│   └── IncidentNotification.php # citizen notification entity
├── services/
│   ├── IncidentPriorityRecommender.php
│   └── IncidentDuplicateDetector.php
├── views/
│   ├── assets/               # css, js (validation.js), img
│   ├── partials/             # helpers (escaping, icons), alerts
│   ├── layout.php            # front office skin
│   ├── layout_admin.php      # back office skin
│   ├── login.php, register.php
│   ├── user_space.php, profile.php
│   ├── admin_space.php, admin_users.php, admin_user_form.php
│   ├── admin_incident_categories.php, admin_incident_category_form.php
│   ├── admin_city_incident_map.php, admin_analytics.php
│   ├── incident_categories.php
│   ├── notifications.php
│   └── error_403.php
├── database/
│   ├── add_user_status.sql   # migration: status column (active / suspended)
│   └── green_rewards.sql     # migration: Green Rewards module (pack, reward)
├── docs/class_diagram.png
├── smartliving.sql           # database + demo accounts
└── index.php                 # single entry point (?action=...)
```

- **Model:** one piece of data, no SQL.
- **Controller:** all business logic, prepared SQL queries, validation, sessions, CSRF, roles.
- **View:** HTML only, every value escaped with `htmlspecialchars()`.

## Security
| Risk | Protection | Where |
|---|---|---|
| SQL injection | PDO prepared statements, `ATTR_EMULATE_PREPARES = false` | controllers, `config/database.php` |
| Plain-text passwords | `password_hash()` / `password_verify()` | `register()`, `login()`, `UserController` |
| XSS | `htmlspecialchars()` on output, input validation, CSP header | views, controllers, `index.php` |
| CSRF | Token per session, checked with `hash_equals()` on every form | `AuthController`, all forms |
| Session fixation | `session_regenerate_id(true)` after login | `login()` |
| Session theft | Cookie `HttpOnly` + `SameSite=Lax`, strict mode | `index.php` |
| Clickjacking | `X-Frame-Options: DENY` | `index.php` |
| Privilege escalation | Role forced to `user` at sign up, `requireRole()` on each admin page, role re-read from the database on every request | `register()`, `index.php` |
| Abandoned sessions | Expire after 30 minutes of inactivity | `index.php` |

**Input validation:** every form is checked twice: in JavaScript (`views/assets/js/validation.js`) and again in PHP (controllers).

## Contributors
| Name | Module |
|---|---|
| Student 1 | User management + Urban Reporting |
| Student 2 | Green Events |
| Student 3 | Forum |
| Yasmine Chaari | Green Rewards |
| Student 5 | Complaints |
| Student 6 | Donations |

## Academic Context
Developed at **Esprit School of Engineering – Tunisia**
PIWEB – 2A | 2026–2027

## Getting Started
### Installation
1. Clone the repository into the `htdocs` folder of XAMPP:
   ```bash
   cd /Applications/XAMPP/xamppfiles/htdocs     # macOS
   # cd C:\xampp\htdocs                         # Windows
   git clone https://github.com/<organisation>/Esprit-PIWEB-<Classe>-2026-SmartLiving.git SmartLiving
   ```
2. Start **Apache** and **MySQL** in XAMPP.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`), click the **SQL** tab, paste the content of `smartliving.sql` and click **Go**. It creates the `smartliving` database, all the tables and two demo accounts.
4. Configure the local connection using environment variables:
   - `SMARTLIVING_DB_NAME` selects the database (defaults to `smartliving`).
   - `SMARTLIVING_DB_HOST`, `SMARTLIVING_DB_USER` and `SMARTLIVING_DB_PASSWORD`
     optionally override the local MySQL connection settings.
   - `SMARTLIVING_NOMINATIM_ENDPOINT` optionally selects a Nominatim-compatible HTTPS reverse-geocoding endpoint; it defaults to OpenStreetMap's public Nominatim service.
   - For this working copy's Apache requests, set
     `SMARTLIVING_DB_NAME=smartliving_urban_dev` in a local `.htaccess` file or
     the local Apache virtual host. Do not commit credentials.

   For XAMPP Apache, a local `.htaccess` in the project folder can contain:
   ```apache
   SetEnv SMARTLIVING_DB_NAME smartliving_urban_dev
   ```

### Usage
Open `http://localhost/SmartLiving/`

| Account | Email | Password |
|---|---|---|
| Administrator (back office) | `admin@smartliving.tn` | `Admin@1234` |
| Citizen (front office) | `user@smartliving.tn` | `User@1234` |

## Contribution
1. Always start with: `git pull origin main`
2. Work on your own branch: `git checkout -b <your-name>`
3. Commit often: `git commit -m "Add event list page"`
4. Push your branch: `git push origin <your-name>`
5. Open a **Pull Request** to `main`, then merge.
6. Update the task on the **GitHub Project Board** (To do → In progress → Done).

## License
This project is licensed under the **MIT License**. See the [LICENSE](LICENSE) file for details.

## Acknowledgments
We thank our supervisors at **Esprit School of Engineering** for their guidance during this project.
