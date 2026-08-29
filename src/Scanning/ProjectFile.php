<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Scanning;

final class ProjectFile
{
    public function __construct(
        public readonly string $path,
        public readonly int $size,
        public readonly int $modifiedAt,
    ) {}

    public function directory(): string
    {
        $directory = dirname($this->path);

        return $directory === '.' ? '' : $directory;
    }

    /**
     * @return array{path: string, size: int, modified_at: string}
     */
    public function toArray(): array
    {
        return [
            'path' => $this->path,
            'size' => $this->size,
            'modified_at' => date(DATE_ATOM, $this->modifiedAt),
        ];
    }
}
