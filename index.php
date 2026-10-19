<?php

/**
 * Front controller aplikasi.
 * Document root dapat diarahkan langsung ke folder project.
 */

require_once __DIR__.'/vendor/autoload.php';
require_once __DIR__.'/core/Url.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->safeLoad();

use Core\App;
use Core\Database;

Database::init();

$app = new App;
