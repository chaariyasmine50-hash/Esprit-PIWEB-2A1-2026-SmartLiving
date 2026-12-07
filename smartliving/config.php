<?php
// Application base URL (e.g. "/smartcity"), computed from the document root so redirects work from any folder depth
if (!defined('BASE_URL')) {
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', (string)(realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT'])) : '';
    $appDir  = str_replace('\\', '/', __DIR__);
    $base    = '/smartcity';
    if ($docRoot !== '' && stripos($appDir, rtrim($docRoot, '/')) === 0) {
        $base = substr($appDir, strlen(rtrim($docRoot, '/')));
    }
    define('BASE_URL', rtrim($base, '/'));
}

class Config {
    private static $pdo = null;

    public static function getConnexion() {
        if (!isset(self::$pdo)) {
            $host = 'localhost';
            $dbname = 'smartcity_db';
            $username = 'root';
            $password = '';

            try {
                self::$pdo = new PDO(
                    "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
                    $username,
                    $password,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false
                    ]
                );
            } catch (PDOException $e) {
                // Attempt to auto-create database if it doesn't exist
                try {
                    $tempPdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
                    ]);
                    $sqlFile = __DIR__ . '/smartcity.sql';
                    if (file_exists($sqlFile)) {
                        $sql = file_get_contents($sqlFile);
                        $tempPdo->exec($sql);
                        self::$pdo = new PDO(
                            "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
                            $username,
                            $password,
                            [
                                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                            ]
                        );
                    } else {
                        die('Database connection error: ' . $e->getMessage());
                    }
                } catch (PDOException $ex) {
                    die('Database connection failed: ' . $ex->getMessage());
                }
            }
        }
        return self::$pdo;
    }
}
?>
