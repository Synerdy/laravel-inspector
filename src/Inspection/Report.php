<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Inspection;

use Synerdy\LaravelInspector\Analysis\Category;
use Synerdy\LaravelInspector\Analysis\StarterKit;
use Synerdy\LaravelInspector\Analysis\StockFileStatus;
use Synerdy\LaravelInspector\Scanning\ProjectFile;

final class Report
{
    /**
     * @param  string[]  $scannedDirectories
     * @param  string[]  $missingDirectories  directories from the scan list that do not exist
     * @param  ProjectFile[]  $added  files attributed to the developer
     * @param  Category[]  $categories
     * @param  StarterKit[]  $starterKits
     * @param  StockFileStatus[]  $stockFiles  stock files whose content was compared
     * @param  string[]  $uncheckedDefaults  stock files present whose content is not compared
     */
    public function __construct(
        public readonly string $root,
        public readonly ?string $laravelVersion,
        public readonly Verdict $verdict,
        public readonly array $scannedDirectories,
        public readonly array $missingDirectories,
        public readonly int $filesScanned,
        public readonly int $defaultFiles,
        public readonly array $added,
        public readonly array $categories,
        public readonly array $starterKits,
        public readonly array $stockFiles,
        public readonly array $uncheckedDefaults,
    ) {}

    public function isClean(): bool
    {
        return $this->verdict->isClean();
    }

    public function addedCount(): int
    {
        return count($this->added);
    }

    public function starterKitFileCount(): int
    {
        return array_sum(array_map(static fn (StarterKit $kit): int => $kit->count(), $this->starterKits));
    }

    /**
     * Names of the detected kits, for one-line display.
     *
     * @return string[]
     */
    public function starterKitNames(): array
    {
        return array_map(static fn (StarterKit $kit): string => $kit->name(), $this->starterKits);
    }

    /**
     * Stock files whose content no longer matches any known version.
     *
     * @return StockFileStatus[]
     */
    public function touchedStockFiles(): array
    {
        return array_values(array_filter(
            $this->stockFiles,
            static fn (StockFileStatus $status): bool => ! $status->untouched,
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'clean' => $this->isClean(),
            'verdict' => $this->verdict->value,
            'root' => $this->root,
            'laravel_version' => $this->laravelVersion,
            'scanned_directories' => $this->scannedDirectories,
            'missing_directories' => $this->missingDirectories,
            'files_scanned' => $this->filesScanned,
            'default_files' => $this->defaultFiles,
            'added_files' => $this->addedCount(),
            'starter_kit_files' => $this->starterKitFileCount(),
            'starter_kits' => array_map(
                static fn (StarterKit $kit): array => $kit->toArray(),
                $this->starterKits,
            ),
            'stock_files' => array_map(
                static fn (StockFileStatus $status): array => $status->toArray(),
                $this->stockFiles,
            ),
            'unchecked_defaults' => $this->uncheckedDefaults,
            'categories' => array_map(
                static fn (Category $category): array => $category->toArray(),
                $this->categories,
            ),
        ];
    }
}
