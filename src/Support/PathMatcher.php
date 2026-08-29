<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Support;

/**
 * Glob matching for project-relative paths.
 *
 * Supported patterns:
 *   .DS_Store                  a basename, matched at any depth
 *   /vendor                    anchored to the project root, so resources/views/vendor is untouched
 *   public/build/              a directory together with everything inside it
 *   app/Models/*.php           a single level
 *   resources/views/[**]/*.php any depth
 *
 * A pattern containing a slash is matched against the whole relative path. A
 * pattern without one is matched against the basename, unless it is anchored.
 */
final class PathMatcher
{
    /** @var array<string, string> */
    private static array $compiled = [];

    /**
     * @param  string[]  $patterns
     */
    public static function matchesAny(string $path, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (self::matches($path, $pattern)) {
                return true;
            }
        }

        return false;
    }

    public static function matches(string $path, string $pattern): bool
    {
        // A leading slash anchors the pattern to the project root.
        $anchored = str_starts_with(str_replace('\\', '/', $pattern), '/');

        $path = self::normalize($path);
        $pattern = self::normalize($pattern);

        if ($pattern === '' || $path === '') {
            return false;
        }

        // A trailing slash means "this directory and everything below it".
        if (str_ends_with($pattern, '/')) {
            $pattern = rtrim($pattern, '/');

            return self::test($path, $pattern) || self::test($path, $pattern . '/**');
        }

        if (! $anchored && ! str_contains($pattern, '/')) {
            return self::test(basename($path), $pattern);
        }

        return self::test($path, $pattern);
    }

    private static function test(string $subject, string $pattern): bool
    {
        return (bool) preg_match(self::compile($pattern), $subject);
    }

    private static function normalize(string $path): string
    {
        $path = str_replace('\\', '/', $path);

        while (str_starts_with($path, './')) {
            $path = substr($path, 2);
        }

        return ltrim($path, '/');
    }

    private static function compile(string $pattern): string
    {
        if (isset(self::$compiled[$pattern])) {
            return self::$compiled[$pattern];
        }

        $regex = '';
        $length = strlen($pattern);

        for ($i = 0; $i < $length; $i++) {
            $char = $pattern[$i];

            if ($char === '*') {
                if (($pattern[$i + 1] ?? '') === '*') {
                    $i++;

                    if (($pattern[$i + 1] ?? '') === '/') {
                        $i++;
                        // "a/**/b" also has to match "a/b".
                        $regex .= '(?:[^/]+/)*';
                    } else {
                        $regex .= '.*';
                    }
                } else {
                    $regex .= '[^/]*';
                }

                continue;
            }

            if ($char === '?') {
                $regex .= '[^/]';

                continue;
            }

            $regex .= preg_quote($char, '#');
        }

        return self::$compiled[$pattern] = '#^' . $regex . '$#';
    }
}
