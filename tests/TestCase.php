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
     * One directory per process, so two runs at once do not empty each other's, deleted when the process ends.
     */
    public function createApplication(): Application
    {
        /** @var Application $app */
        $app = require Application::inferBasePath() . '/bootstrap/app.php';
        $directory = $app->storagePath('framework/testing/site' . getmypid());
        $files = new Filesystem;

        $clean = static function () use ($files, $directory): void {
            @rmdir("{$directory}/public/build"); // a junction on Windows: deleteDirectory() would empty the real build
            $files->deleteDirectory($directory);
        };
        $clean();
        register_shutdown_function($clean);

        $files->makeDirectory("{$directory}/public", recursive: true);
        $files->makeDirectory("{$directory}/storage/framework/cache", recursive: true);
        $files->makeDirectory("{$directory}/storage/framework/views");

        // What a browser test's pages load from `public/`: add the site's own files here.
        foreach (['build', 'errors.css', 'favicon.ico'] as $path) {
            $files->link($app->publicPath($path), "{$directory}/public/{$path}");
        }

        $app->useStoragePath("{$directory}/storage")->usePublicPath("{$directory}/public");
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}
