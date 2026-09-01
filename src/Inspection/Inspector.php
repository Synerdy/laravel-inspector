<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Inspection;

use Synerdy\LaravelInspector\Analysis\Categorizer;
use Synerdy\LaravelInspector\Analysis\StarterKit;
use Synerdy\LaravelInspector\Analysis\StarterKitDetector;
use Synerdy\LaravelInspector\Analysis\StockFileAnalyzer;
use Synerdy\LaravelInspector\Analysis\StockFileStatus;
use Synerdy\LaravelInspector\Scanning\ProjectFile;
use Synerdy\LaravelInspector\Scanning\ProjectScanner;
use Synerdy\LaravelInspector\Support\DefaultFiles;
use Synerdy\LaravelInspector\Support\PathMatcher;

/**
 * Walks the application directories, drops everything that ships with a stock
 * Laravel install, sets aside whatever a starter kit put there, and groups what
 * is genuinely left over.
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
        private readonly StarterKitDetector $starterKits,
        private readonly StockFileAnalyzer $stockFiles,
        private readonly array $scanDirectories,
        private readonly array $defaultPatterns,
    ) {}

    public function inspect(string $root, ?string $laravelVersion = null): Report
    {
        $root = rtrim(str_replace('\\', '/', $root), '/');

        ['files' => $files, 'missing' => $missing] = $this->scanner->scan($root, $this->scanDirectories);

        $nonDefault = array_values(array_filter(
            $files,
            fn (ProjectFile $file): bool => ! PathMatcher::matchesAny($file->path, $this->defaultPatterns),
        ));

        [$starterKits, $added] = $this->attributeToStarterKits($root, $nonDefault);

        $stockFiles = $this->stockFiles->analyze($root);

        $scanned = array_values(array_diff($this->scanDirectories, $missing));

        return new Report(
            root: $root,
            laravelVersion: $laravelVersion,
            verdict: $scanned === []
                ? Verdict::NothingToInspect
                : $this->verdict($added, $starterKits, $stockFiles),
            scannedDirectories: $scanned,
            missingDirectories: $missing,
            filesScanned: count($files),
            defaultFiles: count($files) - count($nonDefault),
            added: $added,
            categories: $this->categorizer->categorize($added),
            starterKits: $starterKits,
            stockFiles: $stockFiles,
            uncheckedDefaults: $this->uncheckedDefaults($root),
        );
    }

    /**
     * Split the non-default files into "a starter kit put this here" and
     * "somebody wrote this".
     *
     * @param  ProjectFile[]  $files
     * @return array{0: StarterKit[], 1: ProjectFile[]}
     */
    private function attributeToStarterKits(string $root, array $files): array
    {
        $kits = $this->starterKits->detect($root);

        if ($kits === []) {
            return [[], $files];
        }

        $claimed = [];
        $detected = [];

        foreach ($kits as $kit) {
            $own = array_values(array_filter(
                $files,
                static fn (ProjectFile $file): bool => PathMatcher::matchesAny($file->path, $kit->patterns),
            ));

            foreach ($own as $file) {
                $claimed[$file->path] = true;
            }

            $detected[] = $kit->withFiles($own);
        }

        $remaining = array_values(array_filter(
            $files,
            static fn (ProjectFile $file): bool => ! isset($claimed[$file->path]),
        ));

        return [$detected, $remaining];
    }

    /**
     * @param  ProjectFile[]  $added
     * @param  StarterKit[]  $starterKits
     * @param  StockFileStatus[]  $stockFiles
     */
    private function verdict(array $added, array $starterKits, array $stockFiles): Verdict
    {
        $touchedStockFile = array_filter($stockFiles, static fn (StockFileStatus $s): bool => ! $s->untouched);

        if ($added !== [] || $touchedStockFile !== []) {
            return Verdict::Modified;
        }

        return $starterKits === [] ? Verdict::Clean : Verdict::CleanWithStarterKit;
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
