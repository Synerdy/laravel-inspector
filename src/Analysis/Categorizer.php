<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Analysis;

use Synerdy\LaravelInspector\Scanning\ProjectFile;
use Synerdy\LaravelInspector\Support\PathMatcher;

/**
 * Buckets added files into the things a Laravel developer actually creates.
 *
 * Definitions are ordered and the first match wins, so specific rules
 * (app/Http/Controllers) must come before catch-alls (app/**). Anything that
 * matches nothing lands in "other", which is why no file can go missing.
 */
final class Categorizer
{
    /**
     * @param  array<string, array{label: string, patterns: string[]}>  $definitions
     */
    public function __construct(
        private readonly array $definitions,
    ) {}

    public static function default(): self
    {
        return new self(self::defaultDefinitions());
    }

    /**
     * @param  ProjectFile[]  $files
     * @return Category[] non-empty categories, in definition order
     */
    public function categorize(array $files): array
    {
        $buckets = [];

        foreach ($files as $file) {
            $buckets[$this->keyFor($file->path)][] = $file;
        }

        $categories = [];

        foreach ($this->definitions as $key => $definition) {
            if (empty($buckets[$key])) {
                continue;
            }

            $categories[] = new Category($key, $definition['label'], $buckets[$key]);
        }

        return $categories;
    }

    private function keyFor(string $path): string
    {
        foreach ($this->definitions as $key => $definition) {
            if (PathMatcher::matchesAny($path, $definition['patterns'])) {
                return $key;
            }
        }

        return 'other';
    }

    /**
     * @return array<string, array{label: string, patterns: string[]}>
     */
    public static function defaultDefinitions(): array
    {
        return [
            'controllers' => [
                'label' => 'Controllers',
                'patterns' => ['app/Http/Controllers/**/*.php'],
            ],
            'requests' => [
                'label' => 'Form requests',
                'patterns' => ['app/Http/Requests/**/*.php'],
            ],
            'api-resources' => [
                'label' => 'API resources',
                'patterns' => ['app/Http/Resources/**/*.php'],
            ],
            'middleware' => [
                'label' => 'Middleware',
                'patterns' => ['app/Http/Middleware/**/*.php'],
            ],
            'models' => [
                'label' => 'Models',
                'patterns' => ['app/Models/**/*.php'],
            ],
            'livewire' => [
                'label' => 'Livewire components',
                'patterns' => ['app/Livewire/**/*.php', 'app/Http/Livewire/**/*.php'],
            ],
            'filament' => [
                'label' => 'Filament resources',
                'patterns' => ['app/Filament/**/*.php'],
            ],
            'commands' => [
                'label' => 'Console commands',
                'patterns' => ['app/Console/**/*.php'],
            ],
            'jobs' => [
                'label' => 'Jobs',
                'patterns' => ['app/Jobs/**/*.php'],
            ],
            'events' => [
                'label' => 'Events',
                'patterns' => ['app/Events/**/*.php', 'app/Broadcasting/**/*.php'],
            ],
            'listeners' => [
                'label' => 'Listeners',
                'patterns' => ['app/Listeners/**/*.php'],
            ],
            'mail' => [
                'label' => 'Mailables',
                'patterns' => ['app/Mail/**/*.php'],
            ],
            'notifications' => [
                'label' => 'Notifications',
                'patterns' => ['app/Notifications/**/*.php'],
            ],
            'policies' => [
                'label' => 'Policies',
                'patterns' => ['app/Policies/**/*.php'],
            ],
            'observers' => [
                'label' => 'Observers',
                'patterns' => ['app/Observers/**/*.php'],
            ],
            'rules' => [
                'label' => 'Validation rules',
                'patterns' => ['app/Rules/**/*.php'],
            ],
            'view-components' => [
                'label' => 'View components',
                'patterns' => ['app/View/**/*.php'],
            ],
            'providers' => [
                'label' => 'Service providers',
                'patterns' => ['app/Providers/**/*.php'],
            ],
            'enums' => [
                'label' => 'Enums',
                'patterns' => ['app/Enums/**/*.php'],
            ],
            'exceptions' => [
                'label' => 'Exceptions',
                'patterns' => ['app/Exceptions/**/*.php'],
            ],
            'app-classes' => [
                'label' => 'Other app classes',
                'patterns' => ['app/**/*.php', 'app/**'],
            ],
            'views' => [
                'label' => 'Views',
                'patterns' => ['resources/views/**/*.blade.php', 'resources/views/**'],
            ],
            'migrations' => [
                'label' => 'Migrations',
                'patterns' => ['database/migrations/**/*.php'],
            ],
            'seeders' => [
                'label' => 'Seeders',
                'patterns' => ['database/seeders/**/*.php'],
            ],
            'factories' => [
                'label' => 'Factories',
                'patterns' => ['database/factories/**/*.php'],
            ],
            'database-other' => [
                'label' => 'Other database files',
                'patterns' => ['database/**'],
            ],
            'routes' => [
                'label' => 'Route files',
                'patterns' => ['routes/**'],
            ],
            'config' => [
                'label' => 'Published config',
                'patterns' => ['config/**'],
            ],
            'translations' => [
                'label' => 'Translations',
                'patterns' => ['lang/**', 'resources/lang/**'],
            ],
            'tests' => [
                'label' => 'Tests',
                'patterns' => ['tests/**'],
            ],
            'frontend' => [
                'label' => 'Frontend sources',
                'patterns' => ['resources/js/**', 'resources/css/**', 'resources/sass/**', 'resources/ts/**'],
            ],
            'resources-other' => [
                'label' => 'Other resources',
                'patterns' => ['resources/**'],
            ],
            'public' => [
                'label' => 'Public files',
                'patterns' => ['public/**'],
            ],
            'bootstrap' => [
                'label' => 'Bootstrap files',
                'patterns' => ['bootstrap/**'],
            ],
            'other' => [
                'label' => 'Other',
                'patterns' => ['**'],
            ],
        ];
    }
}
