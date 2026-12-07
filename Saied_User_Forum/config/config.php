<?php
declare(strict_types=1);

define('APP_NAME', 'Smart Living');
$scriptDirectory = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php')));
$appPath = $scriptDirectory === '/' || $scriptDirectory === '.' ? '' : rtrim($scriptDirectory, '/');
define('APP_URL', $appPath);
define('APP_SESSION_NAME', 'SL' . substr(hash('sha256', strtolower($appPath)), 0, 16));

