# Laravel Inspector

**English** · [Polski](README.pl.md)

Answers one question: **is this Laravel app still a clean install, or did I already build something in it?**

You spin up an app in Herd, come back three months later, and cannot remember whether it was a scratch install
or the one with the admin panel. Install this package, run one command, and get a list of every controller,
model, view, migration, route and test that exists on top of the stock Laravel skeleton.

Dependencies are never scanned. `vendor/` and `node_modules/` are pruned before they are descended into, so the
command finishes in milliseconds even on a large app.

## Installation

```bash
composer require --dev synerdy/laravel-inspector
```

The service provider is auto-discovered. Publishing the config is optional:

```bash
php artisan vendor:publish --tag=inspector-config
```

## Usage

```bash
php artisan inspect
```

```
  Laravel Inspector

  Path       C:/Users/marcin/Herd/synertest
  Laravel    13.0.0
  Scanned    app, bootstrap, config, database, public, resources, routes, tests (absent: lang)
  Files      110 scanned, 40 stock, 70 added

   NOT CLEAN  70 file(s) added on top of the Laravel skeleton.

  Controllers (2)
    app/Http/Controllers/Marcin.php 2026-01-21
    app/Http/Controllers/ModxAdmin/cos.php 2026-01-21

  Models (2)
    app/Models/Admin/Test.php 2025-12-27
    app/Models/ModxAdm/Test.php 2025-12-27

  Console commands (7)
    app/Console/Commands/Modules/ModulesBackup.php 2026-01-02
    ... and 1 more (use --all)

  Not checked
  File contents are never compared, only file names. Edits made inside these
  stock files are therefore invisible to this report:
    routes/web.php
    resources/views/welcome.blade.php
    app/Models/User.php
```

On a fresh `laravel new` app:

```
   CLEAN INSTALL  nothing beyond the Laravel skeleton.
```

### Options

| Option | Meaning |
| --- | --- |
| `--json` | Emit the report as JSON instead of text |
| `--all` | List every file instead of the first few per category |
| `--limit=N` | Files listed per category (default `10`) |

### Exit codes

| Code | Meaning |
| --- | --- |
| `0` | Clean install — nothing beyond the skeleton |
| `1` | Files were added |

Which makes it scriptable — to find the untouched apps in a folder full of them:

```bash
for app in ~/Herd/*/; do
  [ -f "$app/artisan" ] || continue
  if php "$app/artisan" inspect >/dev/null 2>&1; then
    echo "clean:  $app"
  else
    echo "in use: $app"
  fi
done
```

## How it decides

Detection is by **file name**, against a built-in list of the files that ship with a stock `laravel/laravel`
application. That list is a union across Laravel 9 through 13, so the package never asks which version you are
running and never needs the network.

A file whose path is not on that list was put there by somebody. That is the entire rule.

Scanned directories:

```
app  bootstrap  config  database  lang  public  resources  routes  tests
```

Never scanned: `vendor`, `node_modules`, `storage`, `bootstrap/cache`, `public/build`, `public/storage`,
`public/hot`, `.git`, editor folders, log files, SQLite files.

Published package files under `resources/views/vendor/` and `public/vendor/` **are** reported — you published
them on purpose, so they are part of what you did to the app.

### What it does not do

**File contents are never compared.** A route appended to `routes/web.php`, a rewritten
`resources/views/welcome.blade.php`, a relationship added to `app/Models/User.php` — none of these are
reported, because the file name is still a stock one. The report names these files explicitly under
"Not checked" rather than letting you assume they are untouched.

**Starter kits look like your work.** An app created with the Livewire, React or Vue starter kit ships dozens of
views, actions and tests that you did not type. They are correctly reported as "not part of a stock Laravel
install", which is true, but it is probably not what you wanted to see. Silence them with `expected`:

```php
// config/inspector.php
'expected' => [
    'app/Livewire/Actions/Logout.php',
    'app/Actions/Fortify/**',
    'resources/views/livewire/**',
    'tests/Feature/Auth/**',
],
```

## Configuration

```php
return [
    // Directories walked. Everything else in the project root is out of scope.
    'directories' => ['app', 'bootstrap', 'config', 'database', 'lang', 'public', 'resources', 'routes', 'tests'],

    // Merged on top of the built-in ignore list. A leading slash anchors a
    // pattern to the project root.
    'ignore' => [
        'directories' => [],
        'files' => [],
    ],

    // Treated as part of the baseline, on top of the stock Laravel skeleton.
    'expected' => [],

    // Replace the built-in grouping. First matching pattern wins.
    'categories' => null,
];
```

Patterns accept `*` (one level), `**` (any depth), a trailing `/` (directory and its contents), and a leading
`/` (anchored to the project root). A pattern with no slash matches a basename at any depth.

## Programmatic use

```php
use Synerdy\LaravelInspector\Inspection\Inspector;

$report = app(Inspector::class)->inspect(base_path(), app()->version());

$report->isClean();      // bool
$report->addedCount();   // int
$report->categories;     // Category[] — key, label, files
$report->toArray();      // the JSON payload
```

## Testing

```bash
composer install
vendor/bin/phpunit
```

## License

MIT.
