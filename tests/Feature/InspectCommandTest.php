<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Orchestra\Testbench\TestCase;
use Synerdy\LaravelInspector\InspectorServiceProvider;
use Synerdy\LaravelInspector\Tests\Support\SkeletonFixture;

final class InspectCommandTest extends TestCase
{
    private SkeletonFixture $fixture;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixture = new SkeletonFixture;

        // Point the application at the throwaway skeleton so the command
        // inspects it instead of Testbench's own scaffolding.
        $this->app->setBasePath($this->fixture->root());
    }

    protected function tearDown(): void
    {
        $this->fixture->destroy();

        parent::tearDown();
    }

    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [InspectorServiceProvider::class];
    }

    public function test_it_exits_zero_and_says_so_for_a_clean_install(): void
    {
        $exitCode = Artisan::call('inspect');

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('CLEAN INSTALL', Artisan::output());
    }

    public function test_it_exits_one_and_lists_what_was_added(): void
    {
        $this->fixture->write('app/Http/Controllers/PostController.php');
        $this->fixture->write('resources/views/posts/index.blade.php');

        $exitCode = Artisan::call('inspect');
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('NOT CLEAN', $output);
        $this->assertStringContainsString('2 file(s) added', $output);
        $this->assertStringContainsString('Controllers (1)', $output);
        $this->assertStringContainsString('app/Http/Controllers/PostController.php', $output);
        $this->assertStringContainsString('Views (1)', $output);
        $this->assertStringContainsString('resources/views/posts/index.blade.php', $output);
    }

    public function test_it_warns_that_stock_file_contents_are_not_compared(): void
    {
        Artisan::call('inspect');
        $output = Artisan::output();

        $this->assertStringContainsString('Not checked', $output);
        $this->assertStringContainsString('routes/web.php', $output);
        $this->assertStringContainsString('resources/views/welcome.blade.php', $output);
    }

    public function test_the_json_output_is_machine_readable(): void
    {
        $this->fixture->write('app/Models/Post.php');

        $exitCode = Artisan::call('inspect', ['--json' => true]);
        $payload = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(1, $exitCode);
        $this->assertFalse($payload['clean']);
        $this->assertSame(1, $payload['added_files']);
        $this->assertSame('models', $payload['categories'][0]['key']);
        $this->assertSame('app/Models/Post.php', $payload['categories'][0]['files'][0]['path']);
        $this->assertContains('routes/web.php', $payload['unchecked_defaults']);
    }

    public function test_long_category_listings_are_truncated_unless_all_is_passed(): void
    {
        foreach (range(1, 12) as $index) {
            $this->fixture->write("app/Http/Controllers/Post{$index}Controller.php");
        }

        Artisan::call('inspect', ['--limit' => 3]);
        $this->assertStringContainsString('and 9 more', Artisan::output());

        Artisan::call('inspect', ['--all' => true]);
        $output = Artisan::output();

        $this->assertStringNotContainsString('more (use --all)', $output);
        $this->assertStringContainsString('app/Http/Controllers/Post12Controller.php', $output);
    }
}
