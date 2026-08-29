<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Tests\Support;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Builds a throwaway directory that looks like a freshly created Laravel app,
 * so tests can assert "clean install" against something real.
 */
final class SkeletonFixture
{
    private string $root;

    public function __construct()
    {
        $this->root = rtrim(sys_get_temp_dir(), '/\\') . '/laravel-inspector-' . bin2hex(random_bytes(6));

        foreach (self::stockFiles() as $path) {
            $this->write($path, self::stockContents()[$path] ?? '<?php // stock');
        }
    }

    /**
     * Files whose real content matters, because the package compares it.
     *
     * @return array<string, string>
     */
    public static function stockContents(): array
    {
        return [
            'routes/web.php' => <<<'PHP'
                <?php

                use Illuminate\Support\Facades\Route;

                Route::get('/', function () {
                    return view('welcome');
                });
                PHP,
        ];
    }

    public function root(): string
    {
        return str_replace('\\', '/', $this->root);
    }

    public function write(string $path, string $contents = '<?php // added'): self
    {
        $absolute = $this->root . '/' . $path;
        $directory = dirname($absolute);

        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        file_put_contents($absolute, $contents);

        return $this;
    }

    public function destroy(): void
    {
        if (! is_dir($this->root)) {
            return;
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->root, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($files as $file) {
            /** @var SplFileInfo $file */
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }

        rmdir($this->root);
    }

    /**
     * A Laravel 12-shaped stock install: real paths, placeholder content.
     *
     * @return string[]
     */
    public static function stockFiles(): array
    {
        return [
            'app/Http/Controllers/Controller.php',
            'app/Models/User.php',
            'app/Providers/AppServiceProvider.php',
            'bootstrap/app.php',
            'bootstrap/providers.php',
            'bootstrap/cache/.gitignore',
            'config/app.php',
            'config/auth.php',
            'config/cache.php',
            'config/database.php',
            'config/filesystems.php',
            'config/logging.php',
            'config/mail.php',
            'config/queue.php',
            'config/services.php',
            'config/session.php',
            'database/.gitignore',
            'database/factories/UserFactory.php',
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/0001_01_01_000001_create_cache_table.php',
            'database/migrations/0001_01_01_000002_create_jobs_table.php',
            'database/seeders/DatabaseSeeder.php',
            'public/.htaccess',
            'public/favicon.ico',
            'public/index.php',
            'public/robots.txt',
            'resources/css/app.css',
            'resources/js/app.js',
            'resources/js/bootstrap.js',
            'resources/views/welcome.blade.php',
            'routes/console.php',
            'routes/web.php',
            'storage/framework/views/9a8b7c.php',
            'storage/logs/laravel.log',
            'tests/TestCase.php',
            'tests/Feature/ExampleTest.php',
            'tests/Unit/ExampleTest.php',
            'vendor/autoload.php',
            'vendor/laravel/framework/src/Illuminate/Foundation/Application.php',
        ];
    }
}
