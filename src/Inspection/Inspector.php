<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Inspection;

use Synerdy\LaravelInspector\Analysis\Categorizer;
use Synerdy\LaravelInspector\Scanning\ProjectFile;
use Synerdy\LaravelInspector\Scanning\ProjectScanner;
use Synerdy\LaravelInspector\Support\DefaultFiles;
use Synerdy\LaravelInspector\Support\PathMatcher;

/**
 * Walks the application directories, drops everything that ships with a stock
 * Laravel install, and groups what is left.
 */
final class Inspector
{
    /**
     * @param  string[]  $scanDirectories
     * @param  string[]  $defaultPatterns
     */
    public function __construct(
        private readonly ProjectScanner $scanner,
        private readonly Categorizer $categorizer,
        private readonly array $scanDirectories,
        private readonly array $defaultPatterns,
    ) {}

    public function inspect(string $root, ?string $laravelVersion = null): Report
    {
        $root = rtrim(str_replace('\\', '/', $root), '/');

        ['files' => $files, 'missing' => $missing] = $this->scanner->scan($root, $this->scanDirectories);

        $added = array_values(array_filter(
            $files,
            fn (ProjectFile $file): bool => ! PathMatcher::matchesAny($file->path, $this->defaultPatterns),
        ));

        return new Report(
            root: $root,
            laravelVersion: $laravelVersion,
            scannedDirectories: array_values(array_diff($this->scanDirectories, $missing)),
            missingDirectories: $missing,
            filesScanned: count($files),
            defaultFiles: count($files) - count($added),
            added: $added,
            categories: $this->categorizer->categorize($added),
            uncheckedDefaults: $this->uncheckedDefaults($root),
        );
    }

    /**
     * Stock files that are present and whose content this package does not read.
     *
     * @return string[]
     */
    private function uncheckedDefaults(string $root): array
    {
        return array_values(array_filter(
            DefaultFiles::commonlyEdited(),
            static fn (string $path): bool => is_file($root . '/' . $path),
        ));
    }
}
