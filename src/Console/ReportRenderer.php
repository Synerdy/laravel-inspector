<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Console;

use Illuminate\Console\OutputStyle;
use Synerdy\LaravelInspector\Analysis\Category;
use Synerdy\LaravelInspector\Inspection\Report;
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

    public function render(Report $report, int $limit): void
    {
        $this->output->writeln('');
        $this->output->writeln('  <options=bold>Laravel Inspector</>');
        $this->output->writeln('');

        $this->summary($report);
        $this->verdict($report);

        foreach ($report->categories as $category) {
            $this->category($category, $limit);
        }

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
        $this->row('Scanned', $scanned);
        $this->row('Files', sprintf(
            '%d scanned, %d stock, <options=bold>%d added</>',
            $report->filesScanned,
            $report->defaultFiles,
            $report->addedCount(),
        ));
        $this->output->writeln('');
    }

    private function verdict(Report $report): void
    {
        if ($report->isClean()) {
            $this->output->writeln('  <fg=black;bg=green;options=bold> CLEAN INSTALL </> nothing beyond the Laravel skeleton.');
            $this->output->writeln('');

            return;
        }

        $this->output->writeln(sprintf(
            '  <fg=black;bg=yellow;options=bold> NOT CLEAN </> %d file(s) added on top of the Laravel skeleton.',
            $report->addedCount(),
        ));
        $this->output->writeln('');
    }

    private function category(Category $category, int $limit): void
    {
        $this->output->writeln(sprintf(
            '  <fg=cyan;options=bold>%s</> <fg=gray>(%d)</>',
            $category->label,
            $category->count(),
        ));

        foreach (array_slice($category->files, 0, $limit) as $file) {
            /** @var ProjectFile $file */
            $this->output->writeln(sprintf(
                '    %s <fg=gray>%s</>',
                $file->path,
                date('Y-m-d', $file->modifiedAt),
            ));
        }

        $hidden = $category->count() - $limit;

        if ($hidden > 0) {
            $this->output->writeln(sprintf('    <fg=gray>... and %d more (use --all)</>', $hidden));
        }

        $this->output->writeln('');
    }

    private function uncheckedDefaults(Report $report): void
    {
        if ($report->uncheckedDefaults === []) {
            return;
        }

        $this->output->writeln('  <fg=gray;options=bold>Not checked</>');
        $this->output->writeln('  <fg=gray>File contents are never compared, only file names. Edits made inside these</>');
        $this->output->writeln('  <fg=gray>stock files are therefore invisible to this report:</>');

        foreach ($report->uncheckedDefaults as $path) {
            $this->output->writeln('    <fg=gray>' . $path . '</>');
        }
    }

    private function row(string $label, string $value): void
    {
        $this->output->writeln(sprintf('  <fg=gray>%s</>  %s', str_pad($label, 9), $value));
    }
}
