<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Принудительно фиксируем окружение тестов: в Docker-контейнере APP_ENV
     * задан на уровне окружения процесса, а phpunit.xml без force его не
     * переопределяет в $_SERVER, из которого Laravel читает переменные.
     */
    public function createApplication(): Application
    {
        $_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'testing';
        putenv('APP_ENV=testing');

        /** @var Application $app */
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}
