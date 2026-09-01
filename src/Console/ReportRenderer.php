<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Console;

use Illuminate\Console\OutputStyle;
use Synerdy\LaravelInspector\Analysis\Category;
use Synerdy\LaravelInspector\Analysis\StarterKit;
use Synerdy\LaravelInspector\Analysis\StockFileStatus;
use Synerdy\LaravelInspector\Inspection\Report;
use Synerdy\LaravelInspector\Inspection\Verdict;
use Synerdy\LaravelInspector\Scanning\ProjectFile;

/**
 * All human-readable strings live here, so the report can be re-worded or
 * translated without touching the analysis code.
 */
final class ReportRenderer
{
    public function __construct(
        private readonly OutputStyle $output,
    ) {}

    public function render(Report $report, int $limit, bool $showStarterKitFiles = false): void
    {
        $this->output->writeln('');
        $this->output->writeln('  <options=bold>Laravel Inspector</>');
        $this->output->writeln('');

        $this->summary($report);
        $this->verdict($report);

        foreach ($report->categories as $category) {
            $this->category($category->label, $category->files, $limit);
        }

        $this->starterKits($report, $limit, $showStarterKitFiles);
        $this->touchedStockFiles($report);
        $this->uncheckedDefaults($report);

        $this->output->writeln('');
    }

    private function summary(Report $report): void
    {
        $scanned = $report->scannedDirectories === []
            ? '<fg=red>none found</>'
            : implode(', ', $report->scannedDirectories);

        if ($report->missingDirectories !== []) {
            $scanned .= ' <fg=gray>(absent: ' . implode(', ', $report->missingDirectories) . ')</>';
        }

        $this->row('Path', $report->root);
        $this->row('Laravel', $report->laravelVersion ?? 'unknown');
        $this->row('Starter kit', $report->starterKits === []
            ? '<fg=gray>none detected</>'
            : implode(', ', $report->starterKitNames()));
        $this->row('Scanned', $scanned);

        $files = sprintf('%d scanned, %d stock', $report->filesScanned, $report->defaultFiles);

        if ($report->starterKits !== []) {
            $files .= sprintf(', %d from starter kit', $report->starterKitFileCount());
        }

        $this->row('Files', $files . sprintf(', <options=bold>%d added</>', $report->addedCount()));
        $this->output->writeln('');
    }

    private function verdict(Report $report): void
    {
        $line = match ($report->verdict) {
            Verdict::Clean => '  <fg=black;bg=green;options=bold> CLEAN INSTALL </> nothing beyond the Laravel skeleton.',
            Verdict::CleanWithStarterKit => sprintf(
                '  <fg=black;bg=green;options=bold> CLEAN INSTALL </> %s, and nothing built on top of it.',
                implode(' + ', array_map(
                    static fn (StarterKit $kit): string => $kit->label,
                    $report->starterKits,
                )),
            ),
            Verdict::Modified => sprintf(
                '  <fg=black;bg=yellow;options=bold> NOT CLEAN </> %d file(s) added%s.',
                $report->addedCount(),
                $report->touchedStockFiles() === [] ? '' : ', stock files edited',
            ),
            Verdict::NothingToInspect => '  <fg=white;bg=red;options=bold> NOTHING TO INSPECT </> none of the scanned directories exist here.',
        };

        $this->output->writeln($line);
        $this->output->writeln('');
    }

    /**
     * @param  ProjectFile[]  $files
     */
    private function category(string $label, array $files, int $limit): void
    {
        $this->output->writeln(sprintf(
            '  <fg=cyan;options=bold>%s</> <fg=gray>(%d)</>',
            $label,
            count($files),
        ));

        foreach (array_slice($files, 0, $limit) as $file) {
            $this->output->writeln(sprintf(
                '    %s <fg=gray>%s</>',
                $file->path,
                date('Y-m-d', $file->modifiedAt),
            ));
        }

        $hidden = count($files) - $limit;

        if ($hidden > 0) {
            $this->output->writeln(sprintf('    <fg=gray>... and %d more (use --all)</>', $hidden));
        }

        $this->output->writeln('');
    }

    private function starterKits(Report $report, int $limit, bool $showFiles): void
    {
        if ($report->starterKits === []) {
            return;
        }

        foreach ($report->starterKits as $kit) {
            if ($showFiles) {
                $this->category($kit->name(), $kit->files, $limit);

                continue;
            }

            $this->output->writeln(sprintf(
                '  <fg=magenta;options=bold>%s</> <fg=gray>(%d file(s), not listed -- use --starter-kit-files)</>',
                $kit->name(),
                $kit->count(),
            ));
        }

        $this->output->writeln('');
    }

    private function touchedStockFiles(Report $report): void
    {
        $touched = $report->touchedStockFiles();

        if ($touched === []) {
            return;
        }

        $this->output->writeln('  <fg=yellow;options=bold>Edited stock files</> <fg=gray>(' . count($touched) . ')</>');

        foreach ($touched as $status) {
            $this->output->writeln('    ' . $status->path);
        }

        $this->output->writeln('    <fg=gray>Content no longer matches any Laravel or starter kit version known to</>');
        $this->output->writeln('    <fg=gray>this package, so somebody changed it.</>');
        $this->output->writeln('');
    }

    private function uncheckedDefaults(Report $report): void
    {
        $untouched = array_values(array_filter(
            $report->stockFiles,
            static fn (StockFileStatus $status): bool => $status->untouched,
        ));

        if ($report->uncheckedDefaults === [] && $untouched === []) {
            return;
        }

        $this->output->writeln('  <fg=gray;options=bold>Not checked</>');
        $this->output->writeln('  <fg=gray>Only file names are compared, not contents. Edits inside these stock</>');
        $this->output->writeln('  <fg=gray>files are invisible to this report:</>');

        foreach ($report->uncheckedDefaults as $path) {
            $this->output->writeln('    <fg=gray>' . $path . '</>');
        }

        foreach ($untouched as $status) {
            $this->output->writeln(sprintf(
                '  <fg=gray>%s was compared and matches the %s version.</>',
                $status->path,
                $status->origin ?? 'known',
            ));
        }
    }

    private function row(string $label, string $value): void
    {
        $this->output->writeln(sprintf('  <fg=gray>%s</>  %s', str_pad($label, 11), $value));
    }
}
