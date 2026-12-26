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

### All modules (integrated in one project)
| Module | Relation | Front office | Back office | Main business rules |
|---|---|---|---|---|
| Urban Reporting (Ahmed Rtemi) | IncidentCategory 1—* Incident 1—* Task (+ notifications) | `?action=incidents`, `incident_create`, `notifications` | `?action=admin_incidents`, `admin_incident_map`, `admin_analytics`, `admin_incident_categories` | location chosen on a map (Leaflet/OpenStreetMap) + address lookup, optional photo (JPG/PNG/WEBP ≤ 3 MB, stored privately), duplicate detection, suggested priority, status workflow SUBMITTED → IN_PROGRESS → RESOLVED / REJECTED, notification to the citizen at each change, +10 green points when resolved (once) — details in `docs/urban-reporting-business-rules.md` |
| Green Events | GreenEvent 1—* EventParticipation | `?action=events` | `?action=admin_events` | capacity, 1–5 tickets, attendance gives the event's points |
| Forum (Saied) | Post 1—* Comment, Post/Comment 1—* Reaction, User 1—* ForumWarning | `?action=forum` (public), `post`, `forum_profile`, `forum_warnings` | `?action=admin_forum` (posts, comments, members, warning history) | visitors can read; like / dislike in AJAX (change or remove); images on posts and comments (JPG/PNG/WEBP ≤ 5 MB, private storage); comment editing; emoji picker; author profiles; community statistics; max 5 posts per day, +2 points per post; admins: full CRUD, hide / publish, warnings with history (citizen marks them as read), temporary or permanent forum bans with reason, unban |
| Green Rewards | Pack 1—* Reward | `?action=rewards` | `?action=admin_packs`, `admin_rewards` | see above |
| Complaints | Complaint 1—1..* Response | `?action=complaints` | `?action=admin_complaints` | max 5 open, editable until answered, *Resolved* needs a final answer, rating closes it |
| Donations | Campaign 1—* Donation (type: money / food / clothes / books / other) | `?action=campaigns` | `?action=admin_campaigns` | money 1–10 000 DT, items 1–500; 1 point per 10 DT or 2 per item (max 50); closed campaigns refuse donations; a campaign with donations cannot be deleted |

Every module feeds the same `users.points`, so the green points of all modules unlock the Green Rewards packs.

### Languages (English / Français / العربية)
- Switcher at the top of every page (front and back office); the choice is kept in the session and a cookie.
- Arabic switches the page to right-to-left (`dir="rtl"` + `views/assets/css/rtl.css`).
- Translations are in `lang/fr.php` and `lang/ar.php` (key = English text). `views/partials/i18n.php` translates each page before it is sent; the content typed by users is not translated.
- JavaScript validation messages are translated too.

### Smart assistant (no external API)
- Chat button at the bottom of every front-office page.
- Rule-based: it detects the question's language (EN/FR/AR) and its intent with keywords, then answers with **live data** of the user (points, next reward, upcoming events, open reports, last complaint, open campaigns) and links to the right page.
- `controllers/AssistantController.php`, `routes/assistant.php` (POST + CSRF, max 30 questions per minute), `views/assets/js/assistant.js`.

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
│   ├── Pack/Reward, Incident/IncidentCategory/Task, GreenEvent/EventParticipation,
│   ├── Post/Comment, Complaint/Response, Campaign/Donation controllers
│   └── AssistantController.php
├── models/
│   └── one model per entity  # attributes + getters/setters only
├── views/
│   ├── assets/               # css, js (validation.js), img
│   ├── partials/             # helpers (escaping, icons), alerts
│   ├── layout.php            # front office skin
│   ├── layout_admin.php      # back office skin
│   ├── login.php, register.php
│   ├── user_space.php, profile.php
│   ├── admin_space.php, admin_users.php, admin_user_form.php
│   └── error_403.php
├── routes/                   # routes of each module (incidents, green_events, forum, complaints, donations, assistant)
├── lang/                     # fr.php, ar.php
├── services/                 # Urban Reporting services (duplicates, priority, address lookup)
├── storage/                  # private incident photos (closed to the web by .htaccess)
├── database/                 # one .sql per module (already included in smartliving.sql)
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
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`), click the **SQL** tab, paste the content of `smartliving.sql` and click **Go**. **Existing database?** Import `database/migration_2026_12_updates.sql` instead: it only adds the new tables and columns (no data is deleted).

It creates the `smartliving` database, the tables of **all modules** and demo data (it deletes the old tables first).
4. If your MySQL has a password, change it in `config/database.php`.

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
