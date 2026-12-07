# Database Design

The test application uses `smart_living_test_db`, using UTF8MB4 for Unicode text and emoji. It must not connect to `smartcity_forum_db`.

## Users
The `users` entity supports authentication and ownership. It has `id`, `name`, `email`, `password_hash`, `role` (`user` or `admin`), last-login time, and nullable ban fields with the administrator and reason. Public registration always creates citizen users.

## Posts
`posts.id` is the primary key. `posts.user_id` is a foreign key to `users.id`. The table stores `title`, `content`, optional relative image path, status, and timestamps.

## Comments
`comments.id` is the primary key. `comments.post_id` is a foreign key to `posts.id`, and `comments.user_id` is a foreign key to `users.id`. Comments can also reference an optional uploaded image.

## Reactions and warnings
`post_reactions` and `comment_reactions` each use a unique target/user key so one user can have only one reaction per item. Foreign keys cascade when the content or account is deleted. `user_warnings` stores administrator, reason, date, and read time. `database/migration_features.sql` migrates existing databases without dropping forum data.

## One-to-many relationship
One user can create many posts and comments. One post can contain many comments. The cascading foreign key from comments to posts permanently removes related comments when their post is deleted.

## JOIN queries
`models/Comment.php` joins comments, users, and posts to show author names and related post titles. `models/Post.php` joins posts and users and uses a correlated count for published comments.

