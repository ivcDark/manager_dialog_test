<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Принудительно фиксируем окружение тестов.
     *
     * Важно: в Docker-контейнере APP_ENV/DB_* заданы на уровне окружения
     * процесса и попадают в $_SERVER, из которого Laravel читает переменные
     * в первую очередь (phpunit.xml их не переопределяет). Без этой
     * страховки тесты подключались бы к PostgreSQL, а RefreshDatabase
     * выполнил бы migrate:fresh по боевой базе. Тесты всегда идут в
     * sqlite в памяти.
     */
    public function createApplication(): Application
    {
        $_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'testing';
        $_SERVER['DB_CONNECTION'] = $_ENV['DB_CONNECTION'] = 'sqlite';
        $_SERVER['DB_DATABASE'] = $_ENV['DB_DATABASE'] = ':memory:';
        putenv('APP_ENV=testing');
        putenv('DB_CONNECTION=sqlite');
        putenv('DB_DATABASE=:memory:');

        /** @var Application $app */
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}
