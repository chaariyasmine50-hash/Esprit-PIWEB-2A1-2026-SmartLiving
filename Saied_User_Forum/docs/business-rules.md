# Business Rules

## Basic rules
- **BR1:** `ForumController::create/store` and `Auth::requireLogin` permit post creation only for authenticated users.
- **BR2:** `core/Validator.php` requires valid title and content lengths before a post is stored.
- **BR3:** Comment creation verifies that `Post::findPublished` finds the post.
- **BR4:** Citizens may edit only posts with `post.user_id === session user id`; administrators can edit all posts.
- **BR5:** The same ownership check protects post deletion.
- **BR6:** `CommentController` and admin routes verify comment ownership for citizen updates and deletions.
- **BR7:** `Auth::requireAdmin` protects every administrative route.
- **BR8:** `database/schema.sql` sets `comments.post_id` to cascade deletes from posts.
- **BR9:** Public post and comment queries filter for `status = 'published'`.
- **BR10:** `CommentController::store` uses `findPublished`, preventing comments on hidden posts.

## Advanced rules
- Administrators hide or restore comments and posts with dedicated status actions.
- Comment counters query the published comments linked to each post, so add, delete, hide, and restore operations update results automatically.
- Search uses prepared PDO `LIKE` parameters over post title and content.
- Hidden posts are removed from public listings and searches.
- Dashboard statistics come from aggregate database queries, not hardcoded values.
- Image uploads require an authenticated, non-banned account and validated JPG, PNG, or WEBP content at or below 5 MB.
- Reactions require authentication and CSRF validation; unique target/user indexes enforce one reaction per account.
- Ban and warning actions require an administrator role and CSRF token. A ban reason is mandatory; temporary bans expire based on their end time.
- Banned users are checked against the database on protected requests, not only at login.
- User text is escaped before rendering; only HTTP(S) URLs are rendered as external links.
- Account warning read state is changed only by a CSRF-protected POST.

These rules make moderation consistent and ensure users see trustworthy, authorized content.

