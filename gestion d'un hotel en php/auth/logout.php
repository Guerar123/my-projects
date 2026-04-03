<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/helpers/Session.php';

Session::start();
Session::destroy();

header("Location: /guerra_palace/assets/auth/login.php");
exit;
