<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Analysis;

use Synerdy\LaravelInspector\Scanning\ProjectFile;

final class Category
{
    /**
     * @param  ProjectFile[]  $files
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly array $files,
    ) {}

    public function count(): int
    {
        return count($this->files);
    }

    /**
     * @return string[]
     */
    public function paths(): array
    {
        return array_map(static fn (ProjectFile $file): string => $file->path, $this->files);
    }

    /**
     * @return array{key: string, label: string, count: int, files: array<int, array{path: string, size: int, modified_at: string}>}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'count' => $this->count(),
            'files' => array_map(static fn (ProjectFile $file): array => $file->toArray(), $this->files),
        ];
    }
}
