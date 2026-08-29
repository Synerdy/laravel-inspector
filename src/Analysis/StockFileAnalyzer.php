<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Analysis;

/**
 * Compares the few stock files whose default content is genuinely known.
 *
 * routes/web.php is the interesting one: it is where the first route of a new
 * project lands, so an untouched copy is strong evidence that nothing was
 * built yet. Comparison is structural rather than byte-for-byte -- the file is
 * run through PHP's tokenizer and stripped of whitespace, comments and imports
 * -- so reformatting, CRLF line endings and a different Laravel version do not
 * register as changes, while a single added route does.
 */
final class StockFileAnalyzer
{
    /**
     * @param  array<string, array<int, array{label: string, source: string}>>  $definitions
     */
    public function __construct(
        private readonly array $definitions,
    ) {}

    public static function default(): self
    {
        return new self(self::defaultDefinitions());
    }

    /**
     * @return StockFileStatus[] one entry per known file that exists
     */
    public function analyze(string $root): array
    {
        $root = rtrim(str_replace('\\', '/', $root), '/');
        $statuses = [];

        foreach ($this->definitions as $path => $forms) {
            $absolute = $root . '/' . $path;

            if (! is_file($absolute) || ! is_readable($absolute)) {
                continue;
            }

            $actual = self::normalize((string) file_get_contents($absolute));
            $origin = null;

            foreach ($forms as $form) {
                if (self::normalize($form['source']) === $actual) {
                    $origin = $form['label'];

                    break;
                }
            }

            $statuses[] = new StockFileStatus($path, $origin !== null, $origin);
        }

        return $statuses;
    }

    /**
     * Reduce PHP source to its meaningful tokens: no whitespace, no comments,
     * no imports, no declare block.
     */
    public static function normalize(string $code): string
    {
        if (! function_exists('token_get_all')) {
            return preg_replace('/\s+/', '', $code) ?? $code;
        }

        $tokens = @token_get_all($code);
        $normalized = '';
        $depth = 0;
        $skippingStatement = false;

        foreach ($tokens as $token) {
            if (is_string($token)) {
                if (str_contains('([{', $token)) {
                    $depth++;
                } elseif (str_contains(')]}', $token)) {
                    $depth--;
                }

                if ($skippingStatement) {
                    if ($token === ';') {
                        $skippingStatement = false;
                    }

                    continue;
                }

                $normalized .= $token;

                continue;
            }

            [$id, $text] = $token;

            if (in_array($id, [T_OPEN_TAG, T_CLOSE_TAG, T_INLINE_HTML, T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            // Only a top level "use" is an import; inside parentheses it
            // belongs to a closure and has to be kept.
            if ($depth === 0 && ($id === T_USE || $id === T_DECLARE || $id === T_NAMESPACE)) {
                $skippingStatement = true;

                continue;
            }

            if ($skippingStatement) {
                continue;
            }

            $normalized .= $text;
        }

        return $normalized;
    }

    /**
     * Known content for stock files, kept as readable PHP rather than hashes so
     * that a new variant can be added by pasting the file in.
     *
     * @return array<string, array<int, array{label: string, source: string}>>
     */
    public static function defaultDefinitions(): array
    {
        return [
            'routes/web.php' => [
                [
                    'label' => 'Laravel skeleton',
                    'source' => <<<'PHP'
                        <?php

                        use Illuminate\Support\Facades\Route;

                        Route::get('/', function () {
                            return view('welcome');
                        });
                        PHP,
                ],
                [
                    'label' => 'Laravel skeleton',
                    'source' => <<<'PHP'
                        <?php

                        use Illuminate\Support\Facades\Route;

                        Route::view('/', 'welcome');
                        PHP,
                ],
                [
                    'label' => 'starter kit',
                    'source' => <<<'PHP'
                        <?php

                        use Illuminate\Support\Facades\Route;

                        Route::view('/', 'welcome')->name('home');

                        Route::middleware(['auth', 'verified'])->group(function () {
                            Route::view('dashboard', 'dashboard')->name('dashboard');
                        });

                        require __DIR__.'/settings.php';
                        PHP,
                ],
                [
                    'label' => 'starter kit',
                    'source' => <<<'PHP'
                        <?php

                        use Illuminate\Support\Facades\Route;

                        Route::view('/', 'welcome')->name('home');

                        Route::middleware(['auth', 'verified'])->group(function () {
                            Route::view('dashboard', 'dashboard')->name('dashboard');
                        });

                        require __DIR__.'/settings.php';
                        require __DIR__.'/auth.php';
                        PHP,
                ],
                [
                    'label' => 'starter kit',
                    'source' => <<<'PHP'
                        <?php

                        use Illuminate\Support\Facades\Route;

                        Route::view('/', 'welcome')->name('home');

                        Route::view('dashboard', 'dashboard')
                            ->middleware(['auth', 'verified'])
                            ->name('dashboard');

                        require __DIR__.'/settings.php';
                        require __DIR__.'/auth.php';
                        PHP,
                ],
                [
                    'label' => 'Breeze',
                    'source' => <<<'PHP'
                        <?php

                        use App\Http\Controllers\ProfileController;
                        use Illuminate\Support\Facades\Route;

                        Route::get('/', function () {
                            return view('welcome');
                        });

                        Route::get('/dashboard', function () {
                            return view('dashboard');
                        })->middleware(['auth', 'verified'])->name('dashboard');

                        Route::middleware('auth')->group(function () {
                            Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
                            Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
                            Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
                        });

                        require __DIR__.'/auth.php';
                        PHP,
                ],
            ],
        ];
    }
}
