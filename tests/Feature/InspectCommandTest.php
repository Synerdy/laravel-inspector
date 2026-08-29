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
        $this->assertStringContainsString('resources/views/welcome.blade.php', $output);
        $this->assertStringContainsString('routes/web.php was compared', $output);
    }

    public function test_it_reports_an_edited_routes_file(): void
    {
        $this->fixture->write('routes/web.php', <<<'PHP'
            <?php

            use Illuminate\Support\Facades\Route;

            Route::get('/', fn () => view('welcome'));
            Route::get('/about', fn () => view('about'));
            PHP);

        $exitCode = Artisan::call('inspect');
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('stock files edited', $output);
        $this->assertStringContainsString('Edited stock files', $output);
    }

    public function test_a_starter_kit_is_named_and_collapsed_to_one_line(): void
    {
        $this->fixture->write('composer.json', json_encode(['require' => ['livewire/flux' => '^2.4']]));
        $this->fixture->write('app/Livewire/Actions/Logout.php');
        $this->fixture->write('resources/views/partials/head.blade.php');

        $exitCode = Artisan::call('inspect');
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('CLEAN INSTALL', $output);
        $this->assertStringContainsString('Livewire starter kit', $output);
        $this->assertStringContainsString('2 file(s), not listed', $output);
        $this->assertStringNotContainsString('app/Livewire/Actions/Logout.php', $output);
    }

    public function test_starter_kit_files_can_be_listed_on_demand(): void
    {
        $this->fixture->write('composer.json', json_encode(['require' => ['livewire/flux' => '^2.4']]));
        $this->fixture->write('app/Livewire/Actions/Logout.php');

        Artisan::call('inspect', ['--starter-kit-files' => true]);

        $this->assertStringContainsString('app/Livewire/Actions/Logout.php', Artisan::output());
    }

    public function test_the_json_output_is_machine_readable(): void
    {
        $this->fixture->write('app/Models/Post.php');

        $exitCode = Artisan::call('inspect', ['--json' => true]);
        $payload = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(1, $exitCode);
        $this->assertFalse($payload['clean']);
        $this->assertSame('modified', $payload['verdict']);
        $this->assertSame(1, $payload['added_files']);
        $this->assertSame(0, $payload['starter_kit_files']);
        $this->assertSame('models', $payload['categories'][0]['key']);
        $this->assertSame('app/Models/Post.php', $payload['categories'][0]['files'][0]['path']);
        $this->assertContains('resources/views/welcome.blade.php', $payload['unchecked_defaults']);
        $this->assertSame(
            [['path' => 'routes/web.php', 'untouched' => true, 'origin' => 'Laravel skeleton']],
            $payload['stock_files'],
        );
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
