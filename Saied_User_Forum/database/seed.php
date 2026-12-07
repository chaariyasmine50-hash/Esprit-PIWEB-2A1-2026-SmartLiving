<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/Database.php';

use Config\Database;

$adminPassword = getenv('SMARTLIVING_ADMIN_PASSWORD');
$userPassword = getenv('SMARTLIVING_USER_PASSWORD');

if (!is_string($adminPassword) || !is_string($userPassword) || $adminPassword === '' || $userPassword === '') {
    fwrite(STDERR, "Set SMARTLIVING_ADMIN_PASSWORD and SMARTLIVING_USER_PASSWORD for this one-time local seed.\n");
    exit(1);
}

foreach ([$adminPassword, $userPassword] as $password) {
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        fwrite(STDERR, "Each demo password must be at least 8 characters and contain a letter and a number.\n");
        exit(1);
    }
}

$db = Database::connect();
$databaseName = $db->query('SELECT DATABASE()')->fetchColumn();
if ($databaseName !== 'smart_living_test_db') {
    fwrite(STDERR, "Refusing to seed a database other than smart_living_test_db.\n");
    exit(1);
}

$accounts = [
    [
        'email' => 'admin@smartliving.tn',
        'username' => 'smartliving_admin',
        'first_name' => 'Salma',
        'last_name' => 'Admin',
        'role' => 'admin',
        'points' => 0,
        'password' => $adminPassword,
    ],
    [
        'email' => 'user@smartliving.tn',
        'username' => 'smartliving_user',
        'first_name' => 'Yasmine',
        'last_name' => 'Ben Ali',
        'role' => 'user',
        'points' => 120,
        'password' => $userPassword,
    ],
];

$db->beginTransaction();
try {
    $find = $db->prepare('SELECT id FROM users WHERE email = :email OR username = :username LIMIT 1');
    $insert = $db->prepare(
        'INSERT INTO users (username, first_name, last_name, name, email, password_hash, role, status, points)
         VALUES (:username, :first_name, :last_name, :name, :email, :password_hash, :role, \'active\', :points)'
    );

    foreach ($accounts as $account) {
        $find->execute(['email' => $account['email'], 'username' => $account['username']]);
        if ($find->fetchColumn()) {
            throw new RuntimeException('A demo email or username already exists. No existing account was changed.');
        }

        $insert->execute([
            'username' => $account['username'],
            'first_name' => $account['first_name'],
            'last_name' => $account['last_name'],
            'name' => $account['first_name'] . ' ' . $account['last_name'],
            'email' => $account['email'],
            'password_hash' => password_hash($account['password'], PASSWORD_DEFAULT),
            'role' => $account['role'],
            'points' => $account['points'],
        ]);
    }

    $db->commit();
    echo "Demo accounts created in smart_living_test_db.\n";
} catch (Throwable $exception) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, "Demo account seeding failed: " . $exception->getMessage() . "\n");
    exit(1);
}
