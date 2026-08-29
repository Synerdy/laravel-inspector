# Laravel Inspector

[English](README.md) · **Polski**

Odpowiada na jedno pytanie: **czy ta aplikacja Laravel to nadal czysta instalacja, czy już coś w niej zbudowałem?**

Stawiasz apkę w Herdzie, wracasz do niej po trzech miesiącach i nie pamiętasz, czy to była instalacja na próbę,
czy ta z panelem admina. Instalujesz pakiet, odpalasz jedną komendę i dostajesz listę wszystkich kontrolerów,
modeli, widoków, migracji, tras i testów, które istnieją ponad gołym szkieletem Laravela.

Zależności nie są skanowane w ogóle. `vendor/` i `node_modules/` są odcinane, zanim skaner do nich wejdzie,
więc komenda kończy się w kilkadziesiąt milisekund nawet na dużej aplikacji.

## Instalacja

```bash
composer require --dev synerdy/laravel-inspector
```

Service provider jest wykrywany automatycznie. Publikacja configu jest opcjonalna:

```bash
php artisan vendor:publish --tag=inspector-config
```

## Użycie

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

Na świeżej aplikacji z `laravel new`:

```
   CLEAN INSTALL  nothing beyond the Laravel skeleton.
```

### Opcje

| Opcja | Znaczenie |
| --- | --- |
| `--json` | Zwraca raport jako JSON zamiast tekstu |
| `--all` | Listuje wszystkie pliki zamiast kilku pierwszych w kategorii |
| `--limit=N` | Ile plików listować w kategorii (domyślnie `10`) |

### Kody wyjścia

| Kod | Znaczenie |
| --- | --- |
| `0` | Czysta instalacja — nic ponad szkieletem |
| `1` | Są dodane pliki |

Dzięki temu da się to oskryptować — żeby znaleźć nietknięte apki w katalogu pełnym projektów:

```bash
for app in ~/Herd/*/; do
  [ -f "$app/artisan" ] || continue
  if php "$app/artisan" inspect >/dev/null 2>&1; then
    echo "czysta:  $app"
  else
    echo "używana: $app"
  fi
done
```

## Jak to rozstrzyga

Wykrywanie działa po **nazwie pliku**, względem wbudowanej listy plików, które wchodzą w skład gołej aplikacji
`laravel/laravel`. Lista jest sumą wersji od Laravela 9 do 13, więc pakiet nigdy nie pyta, której wersji
używasz, i nigdy nie potrzebuje internetu.

Plik, którego ścieżki nie ma na tej liście, został tam przez kogoś dołożony. To cała reguła.

Skanowane katalogi:

```
app  bootstrap  config  database  lang  public  resources  routes  tests
```

Nigdy nieskanowane: `vendor`, `node_modules`, `storage`, `bootstrap/cache`, `public/build`, `public/storage`,
`public/hot`, `.git`, katalogi edytorów, pliki logów, pliki SQLite.

Opublikowane pliki paczek w `resources/views/vendor/` i `public/vendor/` **są** raportowane — opublikowałeś je
świadomie, więc należą do tego, co zrobiłeś z aplikacją.

### Czego nie robi

**Nigdy nie porównuje treści plików.** Trasa dopisana do `routes/web.php`, przerobiony
`resources/views/welcome.blade.php`, relacja dodana w `app/Models/User.php` — nic z tego nie zostanie
zgłoszone, bo nazwa pliku nadal jest domyślna. Raport wypisuje takie pliki wprost w sekcji „Not checked",
zamiast pozwalać Ci założyć, że są nietknięte.

**Starter kity wyglądają jak Twoja praca.** Aplikacja utworzona ze starter kitem (Livewire, React, Vue) ma
kilkadziesiąt widoków, akcji i testów, których nie napisałeś. Zostaną poprawnie zgłoszone jako „nie należą do
gołej instalacji Laravela" — co jest prawdą, ale zwykle nie o to Ci chodzi. Wyciszysz je przez `expected`:

```php
// config/inspector.php
'expected' => [
    'app/Livewire/Actions/Logout.php',
    'app/Actions/Fortify/**',
    'resources/views/livewire/**',
    'tests/Feature/Auth/**',
],
```

## Konfiguracja

```php
return [
    // Przeszukiwane katalogi. Reszta korzenia projektu jest poza zakresem.
    'directories' => ['app', 'bootstrap', 'config', 'database', 'lang', 'public', 'resources', 'routes', 'tests'],

    // Dokładane do wbudowanej listy pomijanych. Wiodący ukośnik kotwiczy
    // wzorzec do korzenia projektu.
    'ignore' => [
        'directories' => [],
        'files' => [],
    ],

    // Traktowane jak część bazy, ponad gołym szkieletem Laravela.
    'expected' => [],

    // Podmiana wbudowanego grupowania. Wygrywa pierwszy pasujący wzorzec.
    'categories' => null,
];
```

Wzorce przyjmują `*` (jeden poziom), `**` (dowolne zagnieżdżenie), końcowy `/` (katalog wraz z zawartością)
oraz wiodący `/` (kotwica do korzenia projektu). Wzorzec bez ukośnika dopasowuje samą nazwę pliku na dowolnym
poziomie.

## Użycie z poziomu kodu

```php
use Synerdy\LaravelInspector\Inspection\Inspector;

$report = app(Inspector::class)->inspect(base_path(), app()->version());

$report->isClean();      // bool
$report->addedCount();   // int
$report->categories;     // Category[] — key, label, files
$report->toArray();      // ładunek JSON-a
```

## Testy

```bash
composer install
vendor/bin/phpunit
```

## Licencja

MIT.
