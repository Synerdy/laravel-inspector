<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Directories to scan
    |--------------------------------------------------------------------------
    |
    | Only these directories are walked. Everything else in the project root
    | (vendor, node_modules, storage, the root files) is out of scope by
    | design: dependencies are not your code, and runtime state is noise.
    |
    */

    'directories' => [
        'app',
        'bootstrap',
        'config',
        'database',
        'lang',
        'public',
        'resources',
        'routes',
        'tests',
    ],

    /*
    |--------------------------------------------------------------------------
    | Extra ignores
    |--------------------------------------------------------------------------
    |
    | Merged on top of the built-in list (vendor, node_modules, storage,
    | bootstrap/cache, public/build, .git, editor folders, logs, sqlite files).
    | Directories listed here are pruned and never descended into.
    |
    */

    'ignore' => [
        'directories' => [],
        'files' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Additional expected files
    |--------------------------------------------------------------------------
    |
    | Paths or glob patterns treated as part of the baseline, on top of the
    | stock Laravel skeleton. Use this to silence files you did not write
    | yourself — a starter kit, a published vendor asset, generated output.
    |
    |   'expected' => ['public/vendor/**', 'app/Livewire/Actions/Logout.php'],
    |
    */

    'expected' => [],

    /*
    |--------------------------------------------------------------------------
    | Starter kits
    |--------------------------------------------------------------------------
    |
    | An app created with a starter kit ships dozens of files you did not type.
    | They are detected (from composer.json, package.json and marker paths),
    | counted, and reported as one line naming the kit instead of flooding the
    | listing. An app with a kit and nothing else still counts as clean.
    |
    | Set to false to switch this off and have those files listed as yours, or
    | to an array to replace the built-in definitions.
    |
    */

    'starter_kits' => true,

    /*
    |--------------------------------------------------------------------------
    | Categories
    |--------------------------------------------------------------------------
    |
    | Set to an array to replace the built-in grouping. Definitions are ordered
    | and the first matching pattern wins, so put specific rules first. Files
    | matching nothing fall into the "other" bucket, which is always present.
    |
    |   'categories' => [
    |       'domain' => ['label' => 'Domain', 'patterns' => ['app/Domain/**']],
    |   ] + \Synerdy\LaravelInspector\Analysis\Categorizer::defaultDefinitions(),
    |
    */

    'categories' => null,

];
