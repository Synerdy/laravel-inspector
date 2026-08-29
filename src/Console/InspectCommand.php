<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Console;

use Illuminate\Console\Command;
use Synerdy\LaravelInspector\Inspection\Inspector;

final class InspectCommand extends Command
{
    /** @var string */
    protected $signature = 'inspect
        {--json : Output the report as JSON instead of text}
        {--all : List every file instead of the first few per category}
        {--limit=10 : How many files to list per category}';

    /** @var string */
    protected $description = 'Check whether this app is still a clean Laravel install, and list what was added';

    public function handle(Inspector $inspector): int
    {
        $report = $inspector->inspect(
            $this->laravel->basePath(),
            method_exists($this->laravel, 'version') ? $this->laravel->version() : null,
        );

        if ($this->option('json')) {
            $this->output->writeln(
                (string) json_encode($report->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
            );
        } else {
            (new ReportRenderer($this->output))->render($report, $this->limit());
        }

        // 0 = clean install, 1 = something was added. Useful in scripts and CI.
        return $report->isClean() ? self::SUCCESS : self::FAILURE;
    }

    private function limit(): int
    {
        if ($this->option('all')) {
            return PHP_INT_MAX;
        }

        $limit = (int) $this->option('limit');

        return $limit > 0 ? $limit : 10;
    }
}
