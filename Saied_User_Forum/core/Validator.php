<?php
declare(strict_types=1);

namespace Core;

final class Validator
{
    public static function post(array $data): array
    {
        $errors = [];
        $title = trim((string) ($data['title'] ?? ''));
        $content = trim((string) ($data['content'] ?? ''));
        if ($title === '') $errors['title'] = I18n::text('Post title is required.');
        elseif (mb_strlen($title) < 5) $errors['title'] = I18n::text('Title must contain at least 5 characters.');
        elseif (mb_strlen($title) > 150) $errors['title'] = I18n::text('Title cannot exceed 150 characters.');
        if ($content === '') $errors['content'] = I18n::text('Post content is required.');
        elseif (mb_strlen($content) < 10) $errors['content'] = I18n::text('Content must contain at least 10 characters.');

        return $errors;
    }

    public static function comment(array $data): array
    {
        $errors = [];
        $content = trim((string) ($data['content'] ?? ''));
        if ($content === '') $errors['content'] = I18n::text('Comment cannot be empty.');
        elseif (mb_strlen($content) < 2) $errors['content'] = I18n::text('Comment must contain at least 2 characters.');
        elseif (mb_strlen($content) > 1000) $errors['content'] = I18n::text('Comment cannot exceed 1000 characters.');
        return $errors;
    }

    /** Adapted from the group's Smart Living identity rules. */
    public static function identity(array $data): array
    {
        $errors = [];
        foreach (['first_name' => 'First name', 'last_name' => 'Last name'] as $field => $label) {
            $value = trim((string) ($data[$field] ?? ''));
            if (!preg_match("/^[\\p{L}][\\p{L}\\s'\\-]{1,49}$/u", $value)) {
                $errors[$field] = I18n::text($label) . ' ' . I18n::text('must be 2 to 50 letters.');
            }
        }
        $username = trim((string) ($data['username'] ?? ''));
        if (!preg_match('/^[a-zA-Z0-9_-]{3,50}$/', $username)) {
            $errors['username'] = I18n::text('Username must be 3–50 characters: letters, numbers, _ or -.');
        }
        $email = trim((string) ($data['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $errors['email'] = I18n::text('Enter a valid email address (up to 150 characters).');
        }
        if (mb_strlen(trim((string) ($data['first_name'] ?? '')) . ' ' . trim((string) ($data['last_name'] ?? ''))) > 100) {
            $errors['last_name'] = I18n::text('Full name must fit within 100 characters.');
        }
        return $errors;
    }

    public static function password(string $password, string $confirmation): array
    {
        $errors = [];
        if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            $errors['password'] = I18n::text('Password needs at least 8 characters, one letter and one number.');
        }
        if ($password !== $confirmation) $errors['password_confirm'] = I18n::text('Passwords do not match.');
        return $errors;
    }

    public static function registration(array $data): array
    {
        return array_merge(self::identity($data), self::password(
            (string) ($data['password'] ?? ''), (string) ($data['password_confirm'] ?? '')
        ));
    }
}
