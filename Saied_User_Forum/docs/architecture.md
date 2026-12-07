# MVC Architecture

## Request flow
The browser sends a route such as `index.php?route=forum/details/1`. `index.php` loads configuration and classes, and `Core\Router` selects a controller and method. The controller validates input and authorization, calls models, and renders a view.

## Models
Post, Comment, and User models contain PDO database operations. They own queries, JOIN relationships, counters, and statistics.

## Controllers
Controllers process HTTP methods, sessions, validation, ownership, role checks, CSRF validation, redirects, notifications, and flash messages.

## Views
Views render HTML and validation feedback. They do not execute SQL.

## OOP and PDO
The application uses classes, constructors, encapsulation, reusable core classes, prepared PDO statements, and exceptions for database operations.

