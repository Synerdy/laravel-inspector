<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Support;

/**
 * Everything that is never "code the developer wrote": dependencies, runtime
 * state and build output. Directories on this list are pruned during the walk,
 * so vendor/ and node_modules/ are never even descended into.
 */
final class IgnoreList
{
    /**
     * @param  string[]  $directories  directory patterns pruned entirely
     * @param  string[]  $files        file patterns skipped
     */
    public function __construct(
        private array $directories = [],
        private array $files = [],
    ) {}

    public static function default(): self
    {
        return new self(
            [
                // Dependencies. The leading slash anchors these to the project
                // root, so resources/views/vendor and public/vendor -- files
                // published on purpose -- are still reported.
                '/vendor',
                '**/node_modules',
                '**/bower_components',
                '**/.pnpm-store',

                // Runtime state.
                '/storage',
                'bootstrap/cache',

                // Build output.
                'public/build',
                'public/storage',
                '**/dist',
                '/.nuxt',
                '/.svelte-kit',
                '/coverage',

                // Tooling and editors.
                '/.git',
                '/.idea',
                '/.vscode',
                '/.fleet',
                '/.zed',
                '/.phpunit.cache',
                '/.phpstan.cache',
            ],
            [
                '.DS_Store',
                'Thumbs.db',
                'desktop.ini',
                '*.log',
                '*.sqlite',
                '*.sqlite3',
                '*.sqlite-journal',
                '.phpunit.result.cache',

                // Vite writes public/hot as a file, not a directory.
                'public/hot',
            ],
        );
    }

    /**
     * @param  string[]  $directories
     * @param  string[]  $files
     */
    public function merge(array $directories = [], array $files = []): self
    {
        return new self(
            array_values(array_unique([...$this->directories, ...$directories])),
            array_values(array_unique([...$this->files, ...$files])),
        );
    }

    public function skipsDirectory(string $relativePath): bool
    {
        return PathMatcher::matchesAny($relativePath, $this->directories);
    }

    public function skipsFile(string $relativePath): bool
    {
        return PathMatcher::matchesAny($relativePath, $this->files);
    }

    /** @return string[] */
    public function directories(): array
    {
        return $this->directories;
    }

    /** @return string[] */
    public function files(): array
    {
        return $this->files;
    }
}
