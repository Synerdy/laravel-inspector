<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Synerdy\LaravelInspector\Analysis\Categorizer;
use Synerdy\LaravelInspector\Inspection\Inspector;
use Synerdy\LaravelInspector\Inspection\Report;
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

        $this->assertContains('routes/web.php', $report->uncheckedDefaults);
        $this->assertContains('resources/views/welcome.blade.php', $report->uncheckedDefaults);
        $this->assertNotContains('routes/api.php', $report->uncheckedDefaults);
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
    private function inspect(array $expected = []): Report
    {
        $inspector = new Inspector(
            new ProjectScanner(IgnoreList::default()),
            Categorizer::default(),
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
