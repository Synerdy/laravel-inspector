<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Synerdy\LaravelInspector\Analysis\Categorizer;
use Synerdy\LaravelInspector\Analysis\StarterKitDetector;
use Synerdy\LaravelInspector\Analysis\StockFileAnalyzer;
use Synerdy\LaravelInspector\Inspection\Inspector;
use Synerdy\LaravelInspector\Inspection\Report;
use Synerdy\LaravelInspector\Inspection\Verdict;
use Synerdy\LaravelInspector\Scanning\ProjectScanner;
use Synerdy\LaravelInspector\Support\DefaultFiles;
use Synerdy\LaravelInspector\Support\IgnoreList;
use Synerdy\LaravelInspector\Tests\Support\SkeletonFixture;

final class InspectorTest extends TestCase
{
    private SkeletonFixture $app;

    protected function setUp(): void
    {
        $this->app = new SkeletonFixture;
    }

    protected function tearDown(): void
    {
        $this->app->destroy();
    }

    public function test_a_stock_skeleton_is_reported_as_clean(): void
    {
        $report = $this->inspect();

        $this->assertTrue($report->isClean(), 'Added: ' . implode(', ', array_map(
            static fn ($file) => $file->path,
            $report->added,
        )));
        $this->assertSame(0, $report->addedCount());
        $this->assertGreaterThan(0, $report->filesScanned);
    }

    public function test_it_never_descends_into_vendor_or_node_modules(): void
    {
        $this->app->write('vendor/acme/pkg/src/Thing.php');
        $this->app->write('resources/js/node_modules/left-pad/index.js');

        $report = $this->inspect();

        $this->assertTrue($report->isClean(), 'Added: ' . implode(', ', $this->addedPaths($report)));
    }

    public function test_published_vendor_assets_are_still_reported(): void
    {
        $this->app->write('resources/views/vendor/pagination/tailwind.blade.php');

        $this->assertSame(
            ['resources/views/vendor/pagination/tailwind.blade.php'],
            $this->addedPaths($this->inspect()),
        );
    }

    public function test_runtime_state_is_not_reported(): void
    {
        $this->app->write('storage/app/public/upload.txt', 'x');
        $this->app->write('storage/logs/laravel.log', 'x');
        $this->app->write('bootstrap/cache/packages.php');
        $this->app->write('public/build/assets/app-abc123.js', 'x');
        $this->app->write('public/hot', 'http://localhost:5173');
        $this->app->write('database/database.sqlite', 'x');

        $this->assertTrue($this->inspect()->isClean());
    }

    public function test_it_groups_added_files_into_categories(): void
    {
        $this->app->write('app/Http/Controllers/PostController.php');
        $this->app->write('app/Http/Controllers/Admin/UserController.php');
        $this->app->write('app/Models/Post.php');
        $this->app->write('resources/views/posts/index.blade.php');
        $this->app->write('database/migrations/2026_01_01_000000_create_posts_table.php');
        $this->app->write('routes/admin.php');
        $this->app->write('lang/pl/validation.php');

        $report = $this->inspect();

        $this->assertFalse($report->isClean());
        $this->assertSame(7, $report->addedCount());

        $counts = [];

        foreach ($report->categories as $category) {
            $counts[$category->key] = $category->count();
        }

        $this->assertSame([
            'controllers' => 2,
            'models' => 1,
            'views' => 1,
            'migrations' => 1,
            'routes' => 1,
            'translations' => 1,
        ], $counts);
    }

    public function test_no_added_file_is_lost_during_categorisation(): void
    {
        $this->app->write('public/sitemap.xml', '<urlset/>');
        $this->app->write('app/Weird/Thing.txt', 'hello');
        $this->app->write('resources/images/logo.svg', '<svg/>');
        $this->app->write('app/Http/Controllers/PostController.php');

        $report = $this->inspect();

        $categorised = array_sum(array_map(
            static fn ($category) => $category->count(),
            $report->categories,
        ));

        $this->assertSame(4, $report->addedCount());
        $this->assertSame($report->addedCount(), $categorised);
    }

    public function test_extra_expected_patterns_silence_files(): void
    {
        $this->app->write('app/Livewire/Actions/Logout.php');
        $this->app->write('app/Http/Controllers/PostController.php');

        $report = $this->inspect(['app/Livewire/**']);

        $this->assertSame(['app/Http/Controllers/PostController.php'], $this->addedPaths($report));
    }

    public function test_it_reports_stock_files_whose_content_is_never_compared(): void
    {
        $report = $this->inspect();

        $this->assertContains('resources/views/welcome.blade.php', $report->uncheckedDefaults);
        $this->assertContains('app/Models/User.php', $report->uncheckedDefaults);

        // routes/web.php has known content, so it is compared for real rather
        // than listed as unchecked.
        $this->assertNotContains('routes/web.php', $report->uncheckedDefaults);
    }

    public function test_an_untouched_routes_file_is_recognised(): void
    {
        $report = $this->inspect();

        $this->assertCount(1, $report->stockFiles);
        $this->assertSame('routes/web.php', $report->stockFiles[0]->path);
        $this->assertTrue($report->stockFiles[0]->untouched);
        $this->assertSame('Laravel skeleton', $report->stockFiles[0]->origin);
        $this->assertSame(Verdict::Clean, $report->verdict);
    }

    public function test_a_single_added_route_makes_the_app_modified(): void
    {
        $this->app->write('routes/web.php', <<<'PHP'
            <?php

            use Illuminate\Support\Facades\Route;

            Route::get('/', function () {
                return view('welcome');
            });

            Route::get('/about', function () {
                return view('about');
            });
            PHP);

        $report = $this->inspect();

        $this->assertSame(Verdict::Modified, $report->verdict);
        $this->assertFalse($report->isClean());
        $this->assertSame(0, $report->addedCount());
        $this->assertSame(['routes/web.php'], array_map(
            static fn ($status) => $status->path,
            $report->touchedStockFiles(),
        ));
    }

    public function test_reformatting_and_comments_do_not_count_as_an_edit(): void
    {
        // Same routes, different formatting, CRLF line endings, extra comment
        // and an unused import.
        $this->app->write('routes/web.php', str_replace("\n", "\r\n", <<<'PHP'
            <?php

            declare(strict_types=1);

            use Illuminate\Support\Facades\Route;
            use Illuminate\Support\Str;

            // The home page. See https://example.com/docs for details.
            Route::get('/', function () { return view('welcome'); });
            PHP));

        $this->assertSame(Verdict::Clean, $this->inspect()->verdict);
    }

    public function test_a_starter_kit_is_named_and_its_files_are_kept_out_of_the_listing(): void
    {
        $this->app->write('composer.json', json_encode([
            'require' => ['laravel/framework' => '^13.0', 'livewire/flux' => '^2.4'],
        ]));

        foreach ([
            'app/Livewire/Actions/Logout.php',
            'app/Actions/Fortify/CreateNewUser.php',
            'config/fortify.php',
            'resources/views/dashboard.blade.php',
            'resources/views/partials/head.blade.php',
            'tests/Feature/Auth/AuthenticationTest.php',
        ] as $path) {
            $this->app->write($path);
        }

        $report = $this->inspect();

        $this->assertSame(Verdict::CleanWithStarterKit, $report->verdict);
        $this->assertTrue($report->isClean());
        $this->assertSame(0, $report->addedCount());
        $this->assertSame([], $report->categories);
        $this->assertSame(6, $report->starterKitFileCount());
        $this->assertSame(['Livewire starter kit (livewire/flux ^2.4)'], $report->starterKitNames());
    }

    public function test_your_own_files_are_still_reported_next_to_a_starter_kit(): void
    {
        $this->app->write('composer.json', json_encode([
            'require' => ['livewire/flux' => '^2.4'],
        ]));
        $this->app->write('app/Livewire/Actions/Logout.php');
        $this->app->write('tests/Feature/Auth/AuthenticationTest.php');
        $this->app->write('app/Http/Controllers/PostController.php');

        $report = $this->inspect();

        $this->assertSame(Verdict::Modified, $report->verdict);
        $this->assertSame(['app/Http/Controllers/PostController.php'], $this->addedPaths($report));
        $this->assertSame(2, $report->starterKitFileCount());
    }

    public function test_a_starter_kit_variant_of_the_routes_file_is_not_an_edit(): void
    {
        $this->app->write('composer.json', json_encode(['require' => ['livewire/flux' => '^2.4']]));
        $this->app->write('app/Livewire/Actions/Logout.php');
        $this->app->write('routes/web.php', <<<'PHP'
            <?php

            use Illuminate\Support\Facades\Route;

            Route::view('/', 'welcome')->name('home');

            Route::middleware(['auth', 'verified'])->group(function () {
                Route::view('dashboard', 'dashboard')->name('dashboard');
            });

            require __DIR__.'/settings.php';
            PHP);

        $report = $this->inspect();

        $this->assertSame([], $report->touchedStockFiles());
        $this->assertSame('starter kit', $report->stockFiles[0]->origin);
        $this->assertSame(Verdict::CleanWithStarterKit, $report->verdict);
    }

    public function test_a_starter_kit_does_not_swallow_your_own_layouts_partials_or_livewire_views(): void
    {
        $this->app->write('composer.json', json_encode(['require' => ['livewire/flux' => '^2.4']]));

        // What the kit ships.
        foreach ([
            'resources/views/layouts/app.blade.php',
            'resources/views/layouts/app/sidebar.blade.php',
            'resources/views/layouts/auth.blade.php',
            'resources/views/layouts/auth/split.blade.php',
            'resources/views/partials/head.blade.php',
            'resources/views/livewire/auth/login.blade.php',
            'app/Livewire/Actions/Logout.php',
        ] as $path) {
            $this->app->write($path);
        }

        // What you wrote, in the very same directories.
        foreach ($mine = [
            'app/Livewire/Actions/PublishPost.php',
            'resources/views/layouts/modsx-blog/index.blade.php',
            'resources/views/livewire/posts/index.blade.php',
            'resources/views/partials/footer.blade.php',
        ] as $path) {
            $this->app->write($path);
        }

        $report = $this->inspect();

        sort($mine);
        $this->assertSame($mine, $this->addedPaths($report));
        $this->assertSame(7, $report->starterKitFileCount());
    }

    public function test_starter_kit_detection_can_be_switched_off(): void
    {
        $this->app->write('composer.json', json_encode(['require' => ['livewire/flux' => '^2.4']]));
        $this->app->write('app/Livewire/Actions/Logout.php');

        $report = $this->inspect(detectStarterKits: false);

        $this->assertSame(Verdict::Modified, $report->verdict);
        $this->assertSame(['app/Livewire/Actions/Logout.php'], $this->addedPaths($report));
    }

    public function test_a_closure_use_clause_survives_normalisation(): void
    {
        $code = <<<'PHP'
            <?php

            use Illuminate\Support\Facades\Route;

            $slug = 'x';

            Route::get('/', function () use ($slug) {
                return view($slug);
            });
            PHP;

        $normalized = StockFileAnalyzer::normalize($code);

        $this->assertStringContainsString('use($slug)', $normalized);
        $this->assertStringNotContainsString('Illuminate', $normalized);
    }

    public function test_an_empty_directory_is_never_called_clean(): void
    {
        $empty = rtrim(sys_get_temp_dir(), '/\\') . '/laravel-inspector-empty-' . bin2hex(random_bytes(4));
        mkdir($empty);

        try {
            $report = (new Inspector(
                new ProjectScanner(IgnoreList::default()),
                Categorizer::default(),
                StarterKitDetector::default(),
                StockFileAnalyzer::default(),
                ['app', 'config', 'resources', 'routes'],
                DefaultFiles::patterns(),
            ))->inspect($empty);

            $this->assertSame(Verdict::NothingToInspect, $report->verdict);
            $this->assertFalse($report->isClean());
        } finally {
            rmdir($empty);
        }
    }

    public function test_directories_that_do_not_exist_are_listed_as_absent(): void
    {
        $report = $this->inspect();

        $this->assertContains('lang', $report->missingDirectories);
        $this->assertNotContains('lang', $report->scannedDirectories);
        $this->assertContains('app', $report->scannedDirectories);
    }

    /**
     * @param  string[]  $expected
     */
    private function inspect(array $expected = [], bool $detectStarterKits = true): Report
    {
        $inspector = new Inspector(
            new ProjectScanner(IgnoreList::default()),
            Categorizer::default(),
            $detectStarterKits ? StarterKitDetector::default() : new StarterKitDetector([]),
            StockFileAnalyzer::default(),
            ['app', 'bootstrap', 'config', 'database', 'lang', 'public', 'resources', 'routes', 'tests'],
            [...DefaultFiles::patterns(), ...$expected],
        );

        return $inspector->inspect($this->app->root(), '12.0.0');
    }

    /**
     * @return string[]
     */
    private function addedPaths(Report $report): array
    {
        return array_map(static fn ($file) => $file->path, $report->added);
    }
}
