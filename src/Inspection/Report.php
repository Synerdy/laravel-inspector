<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Inspection;

use Synerdy\LaravelInspector\Analysis\Category;
use Synerdy\LaravelInspector\Scanning\ProjectFile;

final class Report
{
    /**
     * @param  string[]  $scannedDirectories
     * @param  string[]  $missingDirectories  directories from the scan list that do not exist
     * @param  ProjectFile[]  $added
     * @param  Category[]  $categories
     * @param  string[]  $uncheckedDefaults  stock files present in the app whose content is not compared
     */
    public function __construct(
        public readonly string $root,
        public readonly ?string $laravelVersion,
        public readonly array $scannedDirectories,
        public readonly array $missingDirectories,
        public readonly int $filesScanned,
        public readonly int $defaultFiles,
        public readonly array $added,
        public readonly array $categories,
        public readonly array $uncheckedDefaults,
    ) {}

    public function isClean(): bool
    {
        return $this->added === [];
    }

    public function addedCount(): int
    {
        return count($this->added);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'clean' => $this->isClean(),
            'root' => $this->root,
            'laravel_version' => $this->laravelVersion,
            'scanned_directories' => $this->scannedDirectories,
            'missing_directories' => $this->missingDirectories,
            'files_scanned' => $this->filesScanned,
            'default_files' => $this->defaultFiles,
            'added_files' => $this->addedCount(),
            'unchecked_defaults' => $this->uncheckedDefaults,
            'categories' => array_map(
                static fn (Category $category): array => $category->toArray(),
                $this->categories,
            ),
        ];
    }
}
