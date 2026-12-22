<?php

use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\Process\Process;

require dirname(__DIR__).'/vendor/autoload.php';

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

// Keep browser requests on the same isolated database across kernel reboots.
$database = tempnam(sys_get_temp_dir(), 'hay_park_test_');
register_shutdown_function(static fn () => unlink($database));
$_SERVER['DATABASE_URL'] = $_ENV['DATABASE_URL'] = 'sqlite:///'.$database;
(new Process(
    [PHP_BINARY, 'bin/console', 'doctrine:migrations:migrate', '--env=test', '--no-interaction'],
    dirname(__DIR__),
    ['DATABASE_URL' => $_SERVER['DATABASE_URL']],
))->mustRun();
