# Smart Living – Coaching Presentation

## Introduction
Good morning. This is my individual Smart Living module for the ESPRIT project.

## Purpose
The forum lets citizens discuss pollution, recycling, transportation, green spaces, and community events. It gives the city useful community feedback.

## Entities
The main entities are Post and Comment. One post can contain many comments.

## CRUD
Users can create, read, update, and delete posts and comments. Administrators can manage every record.

## Front Office
The homepage has a search bar, live database statistics, discussion cards, registration, login, post details, and comments.

## Back Office
The dashboard has statistics, post management, comment management, and moderation tools.

## Validation and security
The application validates in JavaScript and PHP. It uses password hashing, secure sessions, CSRF tokens, PDO prepared statements, escaping, ownership checks, and role checks.

## Business rules
Citizens own their content. Administrators moderate all content. Hidden content is not public, and deleting a post deletes its comments.

## Architecture
The project follows MVC and OOP. Models use PDO. Controllers control requests and authorization. Views present HTML.

## Demonstration
1. Open the forum homepage and search “Tunis”.
2. Register or log in as a citizen.
3. Create a post and open it.
4. Add, edit, and delete a comment.
5. Log in as the administrator.
6. Open the dashboard and hide, restore, edit, or delete content.
7. Explain the JOIN and relationship in the database.

## Conclusion
This project provides a modern, secure, database-driven community forum and is prepared for future integration with the main Smart City application.

