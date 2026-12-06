<?php
declare(strict_types=1);

final class I18n
{
    public const SUPPORTED_LOCALES = ['en', 'fr', 'ar'];
    private const DEFAULT_LOCALE = 'en';
    private const COOKIE_NAME = 'smartliving_locale';
    private const COOKIE_LIFETIME = 31536000;
    private const CATALOG_VERSION = 1;

    private static string $locale = self::DEFAULT_LOCALE;
    private static array $catalog = [];
    private static bool $hasPreference = false;

    public static function initialize(): bool
    {
        $sessionLocale = $_SESSION['locale'] ?? null;
        $cookieLocale = $_COOKIE[self::COOKIE_NAME] ?? null;
        $locale = self::isSupported($sessionLocale)
            ? $sessionLocale
            : (self::isSupported($cookieLocale) ? $cookieLocale : null);

        self::$hasPreference = $locale !== null;
        if ($locale !== null) {
            $_SESSION['locale'] = $locale;
        } else {
            unset($_SESSION['locale']);
        }

        self::loadLocale($locale ?? self::DEFAULT_LOCALE);
        return self::$hasPreference;
    }

    public static function hasPreference(): bool
    {
        return self::$hasPreference;
    }

    public static function isSupported($locale): bool
    {
        return is_string($locale) && in_array($locale, self::SUPPORTED_LOCALES, true);
    }

    public static function setLocale(string $locale): bool
    {
        if (!self::isSupported($locale)) {
            return false;
        }

        $_SESSION['locale'] = $locale;
        self::$hasPreference = true;
        self::loadLocale($locale);

        $isHttps = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';

        setcookie(self::COOKIE_NAME, $locale, [
            'expires' => time() + self::COOKIE_LIFETIME,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::COOKIE_NAME] = $locale;

        return true;
    }

    public static function locale(): string
    {
        return self::$locale;
    }

    public static function direction(): string
    {
        return self::$locale === 'ar' ? 'rtl' : 'ltr';
    }

    public static function catalog(): array
    {
        return self::$catalog;
    }

    public static function catalogVersion(): int
    {
        return self::CATALOG_VERSION;
    }

    public static function translate(string $key, array $values = []): string
    {
        $message = self::$catalog[$key] ?? $key;
        foreach ($values as $name => $value) {
            $message = str_replace(':' . $name, (string) $value, $message);
        }
        return $message;
    }

    public static function text(string $key, array $values = []): string
    {
        $attributes = ' data-i18n-key="' . self::escape($key) . '"';
        if ($values !== []) {
            $encodedValues = json_encode(
                $values,
                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
            );
            $attributes .= ' data-i18n-values="' . self::escape($encodedValues === false ? '{}' : $encodedValues) . '"';
        }

        return '<span' . $attributes . '>' . self::escape(self::translate($key, $values)) . '</span>';
    }

    private static function loadLocale(string $locale): void
    {
        self::$locale = self::isSupported($locale) ? $locale : self::DEFAULT_LOCALE;
        $catalogPath = __DIR__ . '/../lang/' . self::$locale . '.php';
        $catalog = is_file($catalogPath) ? require $catalogPath : [];
        self::$catalog = is_array($catalog) ? $catalog : [];
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('i18n_text')) {
    function i18n_text(string $key, array $values = []): string
    {
        return I18n::text($key, $values);
    }
}

if (!function_exists('i18n_translate')) {
    function i18n_translate(string $key, array $values = []): string
    {
        return I18n::translate($key, $values);
    }
}

if (!function_exists('i18n_enum')) {
    function i18n_enum(string $value): string
    {
        return I18n::text(i18n_enum_key($value));
    }
}

if (!function_exists('i18n_enum_key')) {
    function i18n_enum_key(string $value): string
    {
        $labels = [
            'SUBMITTED' => 'Submitted',
            'IN_PROGRESS' => 'In progress',
            'RESOLVED' => 'Resolved',
            'REJECTED' => 'Rejected',
            'TODO' => 'To do',
            'DONE' => 'Done',
            'LOW' => 'Low',
            'MEDIUM' => 'Medium',
            'HIGH' => 'High',
            'ADMIN' => 'Admin',
            'USER' => 'User',
            'ACTIVE' => 'Active',
            'BLOCKED' => 'Blocked',
            'INACTIVE' => 'Inactive',
        ];
        return $labels[strtoupper($value)] ?? $value;
    }
}
