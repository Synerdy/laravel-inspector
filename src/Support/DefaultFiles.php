<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Support;

/**
 * The files that ship with a stock `laravel/laravel` application.
 *
 * This is deliberately a union across Laravel 9 through 13 and is matched by
 * *name*, never by content, so the package does not care which Laravel version
 * the inspected application runs. A file whose path is not listed here was put
 * there by somebody — that is the whole detection rule.
 *
 * The trade-off is stated openly in the report: because content is never
 * compared, an edited default file (a route appended to routes/web.php, a
 * rewritten welcome.blade.php) is not reported as a change.
 */
final class DefaultFiles
{
    /**
     * Paths, or glob patterns, of stock application files.
     *
     * @return string[]
     */
    public static function patterns(): array
    {
        return [
            // Files git needs that are never application code.
            '**/.gitignore',
            '**/.gitkeep',

            // app/
            'app/Console/Kernel.php',
            'app/Exceptions/Handler.php',
            'app/Http/Controllers/Controller.php',
            'app/Http/Kernel.php',
            'app/Http/Middleware/Authenticate.php',
            'app/Http/Middleware/EncryptCookies.php',
            'app/Http/Middleware/PreventRequestsDuringMaintenance.php',
            'app/Http/Middleware/RedirectIfAuthenticated.php',
            'app/Http/Middleware/TrimStrings.php',
            'app/Http/Middleware/TrustHosts.php',
            'app/Http/Middleware/TrustProxies.php',
            'app/Http/Middleware/ValidateSignature.php',
            'app/Http/Middleware/VerifyCsrfToken.php',
            'app/Models/User.php',
            'app/Providers/AppServiceProvider.php',
            'app/Providers/AuthServiceProvider.php',
            'app/Providers/BroadcastServiceProvider.php',
            'app/Providers/EventServiceProvider.php',
            'app/Providers/RouteServiceProvider.php',

            // bootstrap/
            'bootstrap/app.php',
            'bootstrap/providers.php',

            // config/
            'config/app.php',
            'config/auth.php',
            'config/broadcasting.php',
            'config/cache.php',
            'config/cors.php',
            'config/database.php',
            'config/filesystems.php',
            'config/hashing.php',
            'config/logging.php',
            'config/mail.php',
            'config/queue.php',
            'config/sanctum.php',
            'config/services.php',
            'config/session.php',
            'config/view.php',

            // database/
            'database/factories/UserFactory.php',
            'database/seeders/DatabaseSeeder.php',
            'database/migrations/*_create_users_table.php',
            'database/migrations/*_create_password_resets_table.php',
            'database/migrations/*_create_password_reset_tokens_table.php',
            'database/migrations/*_create_failed_jobs_table.php',
            'database/migrations/*_create_personal_access_tokens_table.php',
            'database/migrations/*_create_cache_table.php',
            'database/migrations/*_create_jobs_table.php',
            'database/migrations/*_create_sessions_table.php',

            // public/
            'public/index.php',
            'public/.htaccess',
            'public/robots.txt',
            'public/favicon.ico',
            'public/favicon.svg',
            'public/apple-touch-icon.png',

            // resources/
            'resources/css/app.css',
            'resources/js/app.js',
            'resources/js/bootstrap.js',
            'resources/views/welcome.blade.php',

            // routes/
            'routes/api.php',
            'routes/channels.php',
            'routes/console.php',
            'routes/web.php',

            // tests/
            'tests/CreatesApplication.php',
            'tests/Pest.php',
            'tests/TestCase.php',
            'tests/Feature/ExampleTest.php',
            'tests/Unit/ExampleTest.php',
        ];
    }

    /**
     * Stock files that developers routinely edit in place and whose content
     * this package does not compare.
     *
     * The report names the ones that are actually present instead of quietly
     * implying they are untouched. routes/web.php is deliberately absent: its
     * default content is known, so StockFileAnalyzer checks it for real.
     *
     * @return string[]
     */
    public static function commonlyEdited(): array
    {
        return [
            'routes/api.php',
            'resources/views/welcome.blade.php',
            'app/Models/User.php',
            'app/Providers/AppServiceProvider.php',
            'bootstrap/app.php',
            'database/seeders/DatabaseSeeder.php',
        ];
    }
}
