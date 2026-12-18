<?php
/**
 * config/database.php
 * Secure PDO database connection (Singleton)
 */

class Database
{
    private static $pdo = null;
    private const DEFAULT_DATABASE_NAME = 'smartliving';

    public static function getConnexion(): PDO
    {
        if (!isset(self::$pdo)) {
            $host = getenv('SMARTLIVING_DB_HOST');
            $databaseName = getenv('SMARTLIVING_DB_NAME');
            $user = getenv('SMARTLIVING_DB_USER');
            $password = getenv('SMARTLIVING_DB_PASSWORD');

            $host = $host !== false && $host !== '' ? $host : 'localhost';
            $databaseName = $databaseName !== false && $databaseName !== ''
                ? $databaseName
                : self::DEFAULT_DATABASE_NAME;
            $user = $user !== false && $user !== '' ? $user : 'root';
            $password = $password !== false ? $password : '';

            if (!preg_match('/^[A-Za-z0-9.:-]+$/', $host)) {
                throw new RuntimeException('Invalid SMARTLIVING_DB_HOST value.');
            }
            if (!preg_match('/^[A-Za-z0-9_]+$/', $databaseName)) {
                throw new RuntimeException('Invalid SMARTLIVING_DB_NAME value.');
            }

            try {
                self::$pdo = new PDO(
                    'mysql:host=' . $host . ';dbname=' . $databaseName . ';charset=utf8mb4',
                    $user,
                    $password,
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]
                );
            } catch (PDOException) {
                error_log('SmartLiving development database connection failed.');
                throw new RuntimeException(
                    'Unable to connect to the Urban Reporting development database.'
                );
            }
        }

        return self::$pdo;
    }
}
