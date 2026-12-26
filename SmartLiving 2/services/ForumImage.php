<?php

/**
 * ForumImage - secure images of the forum (posts and comments).
 *  - JPG, PNG or WEBP only, checked with the real file content (finfo + getimagesize), max 5 MB;
 *  - saved with a random name in storage/forum_images (closed to the web by storage/.htaccess);
 *  - sent to the browser only through index.php?action=forum_image (with an access check).
 */
class ForumImage
{
    public const MAX_SIZE = 5242880; // 5 MB
    private const FORMATS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const NAME_PATTERN = '/^[a-f0-9]{32}\.(jpg|png|webp)$/';

    public static function directory(): string
    {
        return __DIR__ . '/../storage/forum_images';
    }

    /** True when the form sent a file */
    public static function hasUpload(?array $file): bool
    {
        return is_array($file) && isset($file['error']) && $file['error'] !== UPLOAD_ERR_NO_FILE;
    }

    /**
     * Checks and saves an uploaded image. Returns the stored file name, or null when no file was sent.
     * @throws RuntimeException with a message for the user
     */
    public static function store(?array $file): ?string
    {
        if (!self::hasUpload($file)) {
            return null;
        }
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            throw new RuntimeException('Images must be no larger than 5 MB.');
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            throw new RuntimeException('The image upload failed. Please try again.');
        }
        if ((int) $file['size'] < 1 || (int) $file['size'] > self::MAX_SIZE) {
            throw new RuntimeException('Images must be no larger than 5 MB.');
        }
        $mime  = (new finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
        $image = @getimagesize((string) $file['tmp_name']);
        if (!isset(self::FORMATS[$mime]) || $image === false || $image['mime'] !== $mime) {
            throw new RuntimeException('Only valid JPG, PNG and WEBP images are allowed.');
        }
        if ($image[0] > 8000 || $image[1] > 8000) {
            throw new RuntimeException('The image dimensions are too large.');
        }
        $dir = self::directory();
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('The image could not be saved.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . self::FORMATS[$mime];
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $name)) {
            throw new RuntimeException('The image could not be saved.');
        }
        return $name;
    }

    public static function isValidName(?string $name): bool
    {
        return $name !== null && preg_match(self::NAME_PATTERN, $name) === 1;
    }

    /** Deletes a stored image (ignores anything that is not one of our file names) */
    public static function discard(?string $name): void
    {
        if (self::isValidName($name) && is_file(self::directory() . '/' . $name)) {
            @unlink(self::directory() . '/' . $name);
        }
    }

    public static function url(string $name): string
    {
        return 'index.php?action=forum_image&f=' . rawurlencode($name);
    }

    /** Sends the image to the browser and stops */
    public static function output(string $name): void
    {
        $path = self::directory() . '/' . $name;
        if (!self::isValidName($name) || !is_file($path)) {
            http_response_code(404);
            exit;
        }
        $types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        header('Content-Type: ' . $types[pathinfo($name, PATHINFO_EXTENSION)]);
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=86400');
        readfile($path);
        exit;
    }
}
