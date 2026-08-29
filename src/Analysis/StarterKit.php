<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Analysis;

use Synerdy\LaravelInspector\Scanning\ProjectFile;

/**
 * A starter kit that was detected in the application, together with the files
 * attributed to it.
 */
final class StarterKit
{
    /**
     * @param  string[]  $patterns  paths owned by this kit
     * @param  ProjectFile[]  $files  files actually found for it
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly ?string $package,
        public readonly ?string $version,
        public readonly array $patterns,
        public readonly array $files = [],
    ) {}

    /**
     * @param  ProjectFile[]  $files
     */
    public function withFiles(array $files): self
    {
        return new self($this->key, $this->label, $this->package, $this->version, $this->patterns, $files);
    }

    public function count(): int
    {
        return count($this->files);
    }

    /**
     * "Livewire starter kit (livewire/flux ^2.4)"
     */
    public function name(): string
    {
        if ($this->package === null) {
            return $this->label;
        }

        return $this->label . ' (' . $this->package . ($this->version !== null ? ' ' . $this->version : '') . ')';
    }

    /**
     * @return array{key: string, label: string, package: string|null, version: string|null, files: int, paths: string[]}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'package' => $this->package,
            'version' => $this->version,
            'files' => $this->count(),
            'paths' => array_map(static fn (ProjectFile $file): string => $file->path, $this->files),
        ];
    }
}
