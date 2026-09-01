# Laravel Inspector

[English](README.md) · **Polski**

[![tests](https://github.com/Synerdy/laravel-inspector/actions/workflows/tests.yml/badge.svg)](https://github.com/Synerdy/laravel-inspector/actions/workflows/tests.yml)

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

  Path         C:/Users/marcin/Herd/modsxtest1
  Laravel      13.0.0
  Starter kit  Livewire starter kit (livewire/flux ^2.13.1)
  Scanned      app, bootstrap, config, database, public, resources, routes, tests (absent: lang)
  Files        95 scanned, 36 stock, 54 from starter kit, 5 added

   NOT CLEAN  5 file(s) added.

  Views (2)
    resources/views/components/passkey-registration.blade.php 2026-08-24
    resources/views/components/passkey-verify.blade.php 2026-08-24

  Migrations (1)
    database/migrations/2024_01_01_000000_create_passkeys_table.php 2026-08-24

  Published config (1)
    config/modsx.php 2026-08-27

  Frontend sources (1)
    resources/js/passkeys.js 2026-08-24

  Livewire starter kit (livewire/flux ^2.13.1) (54 file(s), not listed -- use --starter-kit-files)

  Not checked
  Only file names are compared, not contents. Edits inside these stock
  files are invisible to this report:
    resources/views/welcome.blade.php
    app/Models/User.php
    app/Providers/AppServiceProvider.php
    bootstrap/app.php
    database/seeders/DatabaseSeeder.php
  routes/web.php was compared and matches the starter kit version.
```

### Trzy werdykty

| Werdykt | Kod wyjścia | Znaczenie |
| --- | --- | --- |
| `CLEAN INSTALL` | `0` | Gołe `laravel new`. Nic ponad szkieletem. |
| `CLEAN INSTALL` + nazwa kitu | `0` | Utworzona ze starter kitem, nic na nim nie zbudowane. |
| `NOT CLEAN` | `1` | Są dodane pliki albo zmieniony plik domyślny. |
| `NOTHING TO INSPECT` | `1` | Żaden ze skanowanych katalogów nie istnieje. Nigdy nie jest raportowane jako czyste — pusty katalog to nie pusty projekt. |

Środkowy przypadek to ten, którego wcześniej nie dało się odróżnić: apka z `laravel new --livewire` ma około
60 plików, których nigdy nie napisałeś, i nadal jest pustym projektem.

### Opcje

| Opcja | Znaczenie |
| --- | --- |
| `--json` | Zwraca raport jako JSON zamiast tekstu |
| `--all` | Listuje wszystkie pliki zamiast kilku pierwszych w kategorii |
| `--limit=N` | Ile plików listować w kategorii (domyślnie `10`) |
| `--starter-kit-files` | Wypisuje pliki starter kitu zamiast tylko je zliczać |

Kod wyjścia niesie informację, więc da się to oskryptować — żeby znaleźć nietknięte apki w katalogu pełnym
projektów:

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

### Pliki — po nazwie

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

### Starter kity — nazwane, policzone, zwinięte

Aplikacja utworzona z Breeze, Jetstream albo jednym ze starter kitów z Laravela 12+ ma kilkadziesiąt plików,
których nie napisałeś. Kit jest rozpoznawany z `composer.json`, `package.json` i charakterystycznych ścieżek —
te dwa manifesty są czytane wyłącznie po to, żeby nazwać kit, i nigdy nie trafiają do raportu jako pliki
aplikacji — a jego pliki są odkładane na bok, zliczane i pokazywane jako jedna linia, zamiast zalewać listę.

Przypisywanie plików do kitu jest celowo zachowawcze. Wzorce obejmują podkatalogi, które kit ewidentnie posiada
(swoje strony logowania, swoje layouty, swoje testy) i zostawiają w spokoju miejsca niejednoznaczne. Pokazanie
pliku kitu jako Twojego to drobna niedogodność; ukrycie pliku, który napisałeś, byłoby błędną odpowiedzią —
więc pakiet woli pokazać za dużo.

### routes/web.php — po treści

`routes/web.php` to miejsce, gdzie ląduje pierwsza trasa nowego projektu, więc jego treść **jest** porównywana —
to jedyny domyślny plik, którego zawartość jest znana na tyle dobrze, żeby ją sprawdzać.

Porównanie jest strukturalne, nie bajt po bajcie: plik przechodzi przez tokenizer PHP i jest oczyszczany
z białych znaków, komentarzy i importów. Przeformatowanie, końce linii CRLF, dopisany `declare(strict_types=1)`
i inna wersja Laravela przechodzą jako nietknięte, a jedna dodana trasa już nie. Znane domyślne formy z Laravela
9–13 oraz ze starter kitów są rozpoznawane z nazwy, więc `web.php` napisany przez kit nie jest brany za Twoją
zmianę.

### Czego nie robi

**Każdy inny domyślny plik jest porównywany wyłącznie po nazwie.** Przerobiony
`resources/views/welcome.blade.php`, relacja dodana w `app/Models/User.php`, middleware zarejestrowany
w `bootstrap/app.php` — nic z tego nie zostanie zgłoszone. Raport wypisuje takie pliki wprost w sekcji
„Not checked", zamiast pozwalać Ci założyć, że są nietknięte.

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
    // Użyj tego na wszystko inne, czego nie napisałeś sam.
    'expected' => [],

    // true — wykrywaj i zwijaj starter kity, false — listuj ich pliki jako
    // Twoje, tablica — podmień wbudowane definicje.
    'starter_kits' => true,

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
use Synerdy\LaravelInspector\Inspection\Verdict;

$report = app(Inspector::class)->inspect(base_path(), app()->version());

$report->verdict;              // Verdict::Clean | CleanWithStarterKit | Modified
$report->isClean();            // bool — false tylko dla Verdict::Modified
$report->addedCount();         // int
$report->categories;           // Category[] — key, label, files
$report->starterKits;          // StarterKit[] — label, package, version, files
$report->starterKitNames();    // string[]
$report->touchedStockFiles();  // StockFileStatus[] — zmienione pliki domyślne
$report->toArray();            // ładunek JSON-a
```

## Testy

```bash
composer install
vendor/bin/phpunit
```

## Licencja

MIT.
