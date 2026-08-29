<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Inspection;

enum Verdict: string
{
    /** Nothing beyond the stock Laravel skeleton. */
    case Clean = 'clean';

    /** A starter kit was installed, but nothing was built on top of it. */
    case CleanWithStarterKit = 'clean_with_starter_kit';

    /** Somebody has been working in here. */
    case Modified = 'modified';

    /**
     * Whether the application still counts as untouched by the developer.
     * Drives the command's exit code.
     */
    public function isClean(): bool
    {
        return $this !== self::Modified;
    }
}
