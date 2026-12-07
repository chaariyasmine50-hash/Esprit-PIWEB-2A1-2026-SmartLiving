<?php
declare(strict_types=1);

namespace Config;

use PDO;
use RuntimeException;

final class Database
{
    public static function connect(): PDO
    {
        $host = self::requiredEnvironmentValue('SMARTLIVING_DB_HOST');
        $database = self::requiredEnvironmentValue('SMARTLIVING_DB_NAME');
        $user = self::requiredEnvironmentValue('SMARTLIVING_DB_USER');
        $password = getenv('SMARTLIVING_DB_PASSWORD');

        if ($password === false) {
            throw new RuntimeException('Missing required environment variable: SMARTLIVING_DB_PASSWORD');
        }

        return new PDO(
            'mysql:host=' . $host . ';dbname=' . $database . ';charset=utf8mb4',
            $user,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }

    private static function requiredEnvironmentValue(string $name): string
    {
        $value = getenv($name);

        if ($value === false || $value === '') {
            throw new RuntimeException('Missing required environment variable: ' . $name);
        }

        return $value;
    }
}
