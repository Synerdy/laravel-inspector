<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Scanning;

use FilesystemIterator;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Synerdy\LaravelInspector\Support\IgnoreList;

/**
 * Walks a fixed set of application directories and returns every file that is
 * not on the ignore list. Ignored directories are pruned before they are
 * descended into, so vendor/ and node_modules/ cost nothing.
 */
final class ProjectScanner
{
    public function __construct(
        private readonly IgnoreList $ignore,
    ) {}

    /**
     * @param  string[]  $directories  project-relative directories to walk
     * @return array{files: ProjectFile[], missing: string[]}
     */
    public function scan(string $root, array $directories): array
    {
        $root = self::normalize($root);
        $files = [];
        $missing = [];

        foreach ($directories as $directory) {
            $directory = trim(str_replace('\\', '/', $directory), '/');
            $absolute = $root . '/' . $directory;

            if (! is_dir($absolute)) {
                $missing[] = $directory;

                continue;
            }

            foreach ($this->walk($root, $absolute) as $file) {
                $files[$file->path] = $file;
            }
        }

        ksort($files, SORT_NATURAL);

        return ['files' => array_values($files), 'missing' => $missing];
    }

    /**
     * @return iterable<ProjectFile>
     */
    private function walk(string $root, string $absolute): iterable
    {
        $prefix = strlen($root) + 1;

        $directories = new RecursiveDirectoryIterator(
            $absolute,
            FilesystemIterator::SKIP_DOTS | FilesystemIterator::UNIX_PATHS,
        );

        $filtered = new RecursiveCallbackFilterIterator(
            $directories,
            function (SplFileInfo $current) use ($prefix): bool {
                // Symlinks are never followed: they lead out of the project and
                // can loop back into it.
                if ($current->isLink()) {
                    return false;
                }

                $relative = substr(self::normalize($current->getPathname()), $prefix);

                return $current->isDir()
                    ? ! $this->ignore->skipsDirectory($relative)
                    : ! $this->ignore->skipsFile($relative);
            },
        );

        foreach (new RecursiveIteratorIterator($filtered) as $file) {
            /** @var SplFileInfo $file */
            if (! $file->isFile()) {
                continue;
            }

            $relative = substr(self::normalize($file->getPathname()), $prefix);

            yield new ProjectFile(
                $relative,
                (int) $file->getSize(),
                (int) $file->getMTime(),
            );
        }
    }

    private static function normalize(string $path): string
    {
        return rtrim(str_replace('\\', '/', $path), '/');
    }
}
