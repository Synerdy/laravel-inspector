<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector;

use Illuminate\Support\ServiceProvider;
use Synerdy\LaravelInspector\Analysis\Categorizer;
use Synerdy\LaravelInspector\Analysis\StarterKitDetector;
use Synerdy\LaravelInspector\Analysis\StockFileAnalyzer;
use Synerdy\LaravelInspector\Console\InspectCommand;
use Synerdy\LaravelInspector\Inspection\Inspector;
use Synerdy\LaravelInspector\Scanning\ProjectScanner;
use Synerdy\LaravelInspector\Support\DefaultFiles;
use Synerdy\LaravelInspector\Support\IgnoreList;

final class InspectorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/inspector.php', 'inspector');

        $this->app->singleton(Inspector::class, function ($app): Inspector {
            /** @var array<string, mixed> $config */
            $config = $app['config']->get('inspector', []);

            $ignore = IgnoreList::default()->merge(
                $config['ignore']['directories'] ?? [],
                $config['ignore']['files'] ?? [],
            );

            $categories = $config['categories'] ?? null;
            $starterKits = $config['starter_kits'] ?? null;

            return new Inspector(
                new ProjectScanner($ignore),
                is_array($categories) ? new Categorizer($categories) : Categorizer::default(),
                $starterKits === false
                    ? new StarterKitDetector([])
                    : (is_array($starterKits) ? new StarterKitDetector($starterKits) : StarterKitDetector::default()),
                StockFileAnalyzer::default(),
                $config['directories'] ?? [],
                [...DefaultFiles::patterns(), ...($config['expected'] ?? [])],
            );
        });
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../config/inspector.php' => $this->app->configPath('inspector.php'),
        ], 'inspector-config');

        $this->commands([
            InspectCommand::class,
        ]);
    }
}
