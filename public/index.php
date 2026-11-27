<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 23:50:00
 * @File:    /srv/http/pixelated/home.pixelated.io/public/index.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin;

use homeadmin\core\Application;

require_once __DIR__ . '/../comp/vendor/autoload.php';

$dotenv = \Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

// Until .env has a database user the site shows the holding page, so a half set up copy is never exposed
if (empty($_ENV['DB_USER']) || empty($_ENV['DB_DSN'])) {
    require __DIR__ . '/../comp/holding.php';
    exit;
}

$config = [
    'userClass' => \homeadmin\models\User::class,
    'db' => [
        'dsn' => $_ENV['DB_DSN'],
        'user' => $_ENV['DB_USER'],
        'password' => $_ENV['DB_PASSWORD'] ?? '',
    ],
];

$app = new Application(dirname(__DIR__), $config);

$app->set_error_reporting();

require_once __DIR__ . '/../comp/routes/routes.php';

$app->run();
