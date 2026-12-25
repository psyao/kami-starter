<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Gives the tests a `storage/` and a `public/` of their own, empty at each test, so they leave the site's files alone.
     * Both are set before the application boots: the configuration and the providers read them while booting.
     */
    public function createApplication(): Application
    {
        /** @var Application $app */
        $app = require Application::inferBasePath() . '/bootstrap/app.php';
        $directory = $app->storagePath('framework/testing/site' . getenv('TEST_TOKEN'));
        $files = new Filesystem;

        $files->deleteDirectory($directory);
        $files->makeDirectory("{$directory}/public", recursive: true);
        $files->makeDirectory("{$directory}/storage/framework/cache", recursive: true);
        $files->makeDirectory("{$directory}/storage/framework/views");
        $files->link($app->publicPath('build'), "{$directory}/public/build");

        $app->useStoragePath("{$directory}/storage")->usePublicPath("{$directory}/public");
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}
