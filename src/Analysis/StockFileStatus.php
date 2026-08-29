<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Analysis;

/**
 * The verdict on one stock file whose content this package does know.
 */
final class StockFileStatus
{
    public function __construct(
        public readonly string $path,
        public readonly bool $untouched,
        /** Where the recognised content came from, e.g. "Laravel skeleton". */
        public readonly ?string $origin,
    ) {}

    /**
     * @return array{path: string, untouched: bool, origin: string|null}
     */
    public function toArray(): array
    {
        return ['path' => $this->path, 'untouched' => $this->untouched, 'origin' => $this->origin];
    }
}
